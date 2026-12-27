<?php

declare(strict_types=1);

use CeliaCity\Catalog\Application\ChangePlaceStatus;
use CeliaCity\Catalog\Application\CreatePlace;
use CeliaCity\Catalog\Application\GetPlaceBySlug;
use CeliaCity\Catalog\Application\PlaceInput;
use CeliaCity\Catalog\Domain\Category;
use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Catalog\Domain\Exception\CategoryNotFoundException;
use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Catalog\Infrastructure\Persistence\Eloquent\CategoryModel;
use CeliaCity\Catalog\Infrastructure\Persistence\Eloquent\PlaceModel;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\TenantScope;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

function createCatalogTestTenant(string $id, string $slug): Tenant
{
    $tenant = new Tenant(
        id: TenantId::fromString($id),
        slug: Slug::fromString($slug),
        customDomain: null,
        name: ucfirst($slug),
        tagline: 'Portal de '.ucfirst($slug),
        status: TenantStatus::Active,
        theme: ThemeKey::Editorial,
        settings: new TenantSettings(
            shortDescription: 'Descripción breve',
            longDescription: 'Descripción larga',
            history: 'Historia municipal',
            contactEmail: EmailAddress::fromString('info@'.$slug.'.example'),
            mapCenterLat: 37.3478,
            mapCenterLng: -3.1825,
            mapZoom: 15,
            commentModeration: true,
        ),
    );

    app(TenantRepository::class)->save($tenant);

    return $tenant;
}

afterEach(function (): void {
    app(TenantContext::class)->clear();
});

describe('Catalog Eloquent persistence and tenant isolation', function (): void {
    it('round-trips categories and places including category_place pivot sync and ordering', function (): void {
        $categories = app(CategoryRepository::class);
        $places = app(PlaceRepository::class);
        $purullena = createCatalogTestTenant('01950f4c-8d12-7b22-a3e1-2d09f34a0101', 'purullena');

        $gastro = new Category(
            id: CategoryId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34b0102'),
            tenantId: $purullena->id,
            slug: Slug::fromString('gastronomia'),
            name: 'Gastronomía',
            icon: 'utensils',
            sortOrder: 20,
        );
        $patrimonio = new Category(
            id: CategoryId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34b0101'),
            tenantId: $purullena->id,
            slug: Slug::fromString('patrimonio'),
            name: 'Patrimonio',
            icon: 'landmark',
            sortOrder: 10,
        );

        $categories->save($gastro);
        $categories->save($patrimonio);

        $listedCategories = $categories->listForTenant($purullena->id);
        expect(array_map(fn (Category $c): string => $c->slug->value(), $listedCategories))
            ->toBe(['patrimonio', 'gastronomia']);

        $updatedGastro = new Category(
            id: $gastro->id,
            tenantId: $purullena->id,
            slug: $gastro->slug,
            name: 'Gastronomía Tradicional',
            icon: 'chef-hat',
            sortOrder: 5,
        );
        $categories->save($updatedGastro);

        expect($categories->findBySlug($purullena->id, Slug::fromString('gastronomia'))?->name)
            ->toBe('Gastronomía Tradicional')
            ->and(array_map(fn (Category $c): string => $c->slug->value(), $categories->listForTenant($purullena->id)))
            ->toBe(['gastronomia', 'patrimonio']);

        $place = new Place(
            id: PlaceId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34c0101'),
            tenantId: $purullena->id,
            slug: Slug::fromString('cueva-museo'),
            name: 'Cueva Museo',
            summary: 'Recorrido histórico por la vida troglodita.',
            descriptionHtml: '<p>Una visita imprescindible.</p>',
            coordinates: new Coordinates(37.3481, -3.1829),
            phone: '+34 958 690 001',
            address: 'Calle Cueva 12',
            website: 'https://purullena.example/cueva-museo',
            isFeatured: true,
            status: PlaceStatus::Published,
            sortOrder: 1,
            categoryIds: [$patrimonio->id, $gastro->id],
        );

        $places->save($place);

        $reloaded = $places->findById($purullena->id, $place->id);
        expect($reloaded)->not->toBeNull()
            ->and($reloaded?->name)->toBe('Cueva Museo')
            ->and($reloaded?->summary)->toBe('Recorrido histórico por la vida troglodita.')
            ->and($reloaded?->descriptionHtml)->toBe('<p>Una visita imprescindible.</p>')
            ->and($reloaded?->coordinates->latitude())->toBe(37.3481)
            ->and($reloaded?->coordinates->longitude())->toBe(-3.1829)
            ->and($reloaded?->phone)->toBe('+34 958 690 001')
            ->and($reloaded?->address)->toBe('Calle Cueva 12')
            ->and($reloaded?->website)->toBe('https://purullena.example/cueva-museo')
            ->and($reloaded?->isFeatured)->toBeTrue()
            ->and($reloaded?->status)->toBe(PlaceStatus::Published)
            ->and($reloaded?->sortOrder)->toBe(1)
            ->and(array_map(fn (CategoryId $id): string => $id->value(), $reloaded?->categoryIds ?? []))
            ->toBe([$gastro->id->value(), $patrimonio->id->value()]);

        // Updating pivot sync removes detached categories.
        $resynced = new Place(
            id: $place->id,
            tenantId: $purullena->id,
            slug: $place->slug,
            name: 'Cueva Museo Inmaculada',
            summary: $place->summary,
            descriptionHtml: $place->descriptionHtml,
            coordinates: $place->coordinates,
            isFeatured: false,
            status: PlaceStatus::Published,
            sortOrder: 2,
            categoryIds: [$patrimonio->id],
        );
        $places->save($resynced);

        $afterUpdate = $places->findBySlug($purullena->id, $place->slug);
        expect($afterUpdate?->name)->toBe('Cueva Museo Inmaculada')
            ->and($afterUpdate?->isFeatured)->toBeFalse()
            ->and($afterUpdate?->categoryIds)->toHaveCount(1)
            ->and($afterUpdate?->categoryIds[0]->equals($patrimonio->id))->toBeTrue();

        $places->delete($purullena->id, $place->id);
        expect($places->findById($purullena->id, $place->id))->toBeNull()
            ->and(DB::table('category_place')->where('place_id', $place->id->value())->count())->toBe(0);

        $categories->delete($purullena->id, $patrimonio->id);
        expect($categories->findById($purullena->id, $patrimonio->id))->toBeNull();
    });

    it('allows identical category and place slugs across different tenants', function (): void {
        $categories = app(CategoryRepository::class);
        $places = app(PlaceRepository::class);

        $purullena = createCatalogTestTenant('01950f4c-8d12-7b22-a3e1-2d09f34a0201', 'purullena');
        $macael = createCatalogTestTenant('01950f4c-8d12-7b22-a3e1-2d09f34a0202', 'macael');

        $sharedSlug = Slug::fromString('iglesia-parroquial');

        $categories->save(new Category(
            id: CategoryId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34b0201'),
            tenantId: $purullena->id,
            slug: $sharedSlug,
            name: 'Iglesias de Purullena',
        ));
        $categories->save(new Category(
            id: CategoryId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34b0202'),
            tenantId: $macael->id,
            slug: $sharedSlug,
            name: 'Iglesias de Macael',
        ));

        $places->save(new Place(
            id: PlaceId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34c0201'),
            tenantId: $purullena->id,
            slug: $sharedSlug,
            name: 'Iglesia Parroquial de Purullena',
            summary: 'Templo histórico de Purullena.',
            descriptionHtml: '<p>Purullena</p>',
            coordinates: new Coordinates(37.3478, -3.1825),
            status: PlaceStatus::Published,
        ));
        $places->save(new Place(
            id: PlaceId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34c0202'),
            tenantId: $macael->id,
            slug: $sharedSlug,
            name: 'Iglesia Parroquial de Macael',
            summary: 'Templo histórico de Macael.',
            descriptionHtml: '<p>Macael</p>',
            coordinates: new Coordinates(37.3327, -2.3047),
            status: PlaceStatus::Published,
        ));

        expect($categories->findBySlug($purullena->id, $sharedSlug)?->name)->toBe('Iglesias de Purullena')
            ->and($categories->findBySlug($macael->id, $sharedSlug)?->name)->toBe('Iglesias de Macael')
            ->and($places->findPublishedBySlug($purullena->id, $sharedSlug)?->name)->toBe('Iglesia Parroquial de Purullena')
            ->and($places->findPublishedBySlug($macael->id, $sharedSlug)?->name)->toBe('Iglesia Parroquial de Macael');
    });

    it('isolates cross-tenant queries, updates, and deletes in explicit repositories', function (): void {
        $categories = app(CategoryRepository::class);
        $places = app(PlaceRepository::class);

        $purullena = createCatalogTestTenant('01950f4c-8d12-7b22-a3e1-2d09f34a0301', 'purullena');
        $macael = createCatalogTestTenant('01950f4c-8d12-7b22-a3e1-2d09f34a0302', 'macael');

        $macaelCategory = new Category(
            id: CategoryId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34b0301'),
            tenantId: $macael->id,
            slug: Slug::fromString('canteras'),
            name: 'Canteras de Mármol',
        );
        $categories->save($macaelCategory);

        $macaelPlace = new Place(
            id: PlaceId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34c0301'),
            tenantId: $macael->id,
            slug: Slug::fromString('mirador-canteras'),
            name: 'Mirador de las Canteras',
            summary: 'Vistas panorámicas del mármol blanco.',
            descriptionHtml: '<p>Macael</p>',
            coordinates: new Coordinates(37.3327, -2.3047),
            status: PlaceStatus::Published,
            categoryIds: [$macaelCategory->id],
        );
        $places->save($macaelPlace);

        expect($categories->findById($purullena->id, $macaelCategory->id))->toBeNull()
            ->and($categories->findBySlug($purullena->id, $macaelCategory->slug))->toBeNull()
            ->and($categories->listForTenant($purullena->id))->toBe([])
            ->and($places->findById($purullena->id, $macaelPlace->id))->toBeNull()
            ->and($places->findBySlug($purullena->id, $macaelPlace->slug))->toBeNull()
            ->and($places->findPublishedBySlug($purullena->id, $macaelPlace->slug))->toBeNull()
            ->and($places->listForTenant($purullena->id))->toBe([]);

        // Cross-tenant delete must be a no-op.
        $places->delete($purullena->id, $macaelPlace->id);
        $categories->delete($purullena->id, $macaelCategory->id);

        expect($places->findById($macael->id, $macaelPlace->id)?->name)->toBe('Mirador de las Canteras')
            ->and($categories->findById($macael->id, $macaelCategory->id)?->name)->toBe('Canteras de Mármol');

        // Saving with a colliding primary key under another tenant must never overwrite Macael's row.
        $forgedPlace = new Place(
            id: $macaelPlace->id,
            tenantId: $purullena->id,
            slug: Slug::fromString('hijacked-place'),
            name: 'Hijacked',
            summary: 'Attempted overwrite.',
            descriptionHtml: '<p>Bad</p>',
            coordinates: new Coordinates(37.3478, -3.1825),
        );

        expect(fn () => $places->save($forgedPlace))->toThrow(QueryException::class);

        $forgedCategory = new Category(
            id: $macaelCategory->id,
            tenantId: $purullena->id,
            slug: Slug::fromString('hijacked-category'),
            name: 'Hijacked Category',
        );

        expect(fn () => $categories->save($forgedCategory))->toThrow(QueryException::class);

        expect($places->findById($macael->id, $macaelPlace->id)?->name)->toBe('Mirador de las Canteras')
            ->and($categories->findById($macael->id, $macaelCategory->id)?->name)->toBe('Canteras de Mármol');
    });

    it('rejects cross-tenant category attachment when saving a place', function (): void {
        $categories = app(CategoryRepository::class);
        $places = app(PlaceRepository::class);

        $purullena = createCatalogTestTenant('01950f4c-8d12-7b22-a3e1-2d09f34a0401', 'purullena');
        $macael = createCatalogTestTenant('01950f4c-8d12-7b22-a3e1-2d09f34a0402', 'macael');

        $macaelCategory = new Category(
            id: CategoryId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34b0401'),
            tenantId: $macael->id,
            slug: Slug::fromString('marmol'),
            name: 'Mármol',
        );
        $categories->save($macaelCategory);

        $purullenaPlace = new Place(
            id: PlaceId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34c0401'),
            tenantId: $purullena->id,
            slug: Slug::fromString('plaza-mayor'),
            name: 'Plaza Mayor',
            summary: 'Centro del municipio.',
            descriptionHtml: '<p>Plaza</p>',
            coordinates: new Coordinates(37.3478, -3.1825),
            categoryIds: [$macaelCategory->id],
        );

        expect(fn () => $places->save($purullenaPlace))
            ->toThrow(CategoryNotFoundException::class);

        expect(PlaceModel::query()->withoutGlobalScope(TenantScope::class)->where('id', $purullenaPlace->id->value())->exists())
            ->toBeFalse()
            ->and(DB::table('category_place')->where('place_id', $purullenaPlace->id->value())->count())
            ->toBe(0);
    });

    it('applies BelongsToTenant scope and auto-fills tenant_id from TenantContext', function (): void {
        $purullena = createCatalogTestTenant('01950f4c-8d12-7b22-a3e1-2d09f34a0501', 'purullena');
        $macael = createCatalogTestTenant('01950f4c-8d12-7b22-a3e1-2d09f34a0502', 'macael');

        $context = app(TenantContext::class);

        $context->set($purullena);
        $purullenaCategory = CategoryModel::query()->create([
            'id' => '01950f4c-8d12-7b22-a3e1-2d09f34b0501',
            'slug' => 'naturaleza',
            'name' => 'Naturaleza',
            'sort_order' => 1,
        ]);
        $purullenaPlace = PlaceModel::query()->create([
            'id' => '01950f4c-8d12-7b22-a3e1-2d09f34c0501',
            'slug' => 'mirador-purullena',
            'name' => 'Mirador de Purullena',
            'summary' => 'Vistas al Geoparque.',
            'description_html' => '<p>Geoparque</p>',
            'latitude' => 37.3478,
            'longitude' => -3.1825,
            'is_featured' => false,
            'status' => PlaceStatus::Draft->value,
            'sort_order' => 1,
        ]);

        $context->set($macael);
        CategoryModel::query()->create([
            'id' => '01950f4c-8d12-7b22-a3e1-2d09f34b0502',
            'slug' => 'historia',
            'name' => 'Historia',
            'sort_order' => 1,
        ]);
        PlaceModel::query()->create([
            'id' => '01950f4c-8d12-7b22-a3e1-2d09f34c0502',
            'slug' => 'mortero-gigante',
            'name' => 'Mortero Gigante',
            'summary' => 'Escultura emblemática de mármol.',
            'description_html' => '<p>Mortero</p>',
            'latitude' => 37.3327,
            'longitude' => -2.3047,
            'is_featured' => true,
            'status' => PlaceStatus::Published->value,
            'sort_order' => 1,
        ]);

        $context->set($purullena);
        $scopedCategories = CategoryModel::query()->get();
        $scopedPlaces = PlaceModel::query()->get();

        expect($purullenaCategory->tenant_id)->toBe($purullena->id->value())
            ->and($purullenaPlace->tenant_id)->toBe($purullena->id->value())
            ->and($scopedCategories)->toHaveCount(1)
            ->and($scopedCategories[0]->slug)->toBe('naturaleza')
            ->and($scopedPlaces)->toHaveCount(1)
            ->and($scopedPlaces[0]->slug)->toBe('mirador-purullena');
    });

    it('filters listForTenant by status, categoryId, and featuredOnly', function (): void {
        $categories = app(CategoryRepository::class);
        $places = app(PlaceRepository::class);
        $purullena = createCatalogTestTenant('01950f4c-8d12-7b22-a3e1-2d09f34a0601', 'purullena');

        $heritage = new Category(
            id: CategoryId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34b0601'),
            tenantId: $purullena->id,
            slug: Slug::fromString('patrimonio'),
            name: 'Patrimonio',
        );
        $nature = new Category(
            id: CategoryId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34b0602'),
            tenantId: $purullena->id,
            slug: Slug::fromString('naturaleza'),
            name: 'Naturaleza',
        );
        $categories->save($heritage);
        $categories->save($nature);

        $places->save(new Place(
            id: PlaceId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34c0601'),
            tenantId: $purullena->id,
            slug: Slug::fromString('published-featured-heritage'),
            name: 'Published Featured Heritage',
            summary: 'Summary',
            descriptionHtml: '<p>Text</p>',
            coordinates: new Coordinates(37.34, -3.18),
            isFeatured: true,
            status: PlaceStatus::Published,
            sortOrder: 1,
            categoryIds: [$heritage->id],
        ));
        $places->save(new Place(
            id: PlaceId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34c0602'),
            tenantId: $purullena->id,
            slug: Slug::fromString('published-nature'),
            name: 'Published Nature',
            summary: 'Summary',
            descriptionHtml: '<p>Text</p>',
            coordinates: new Coordinates(37.34, -3.18),
            isFeatured: false,
            status: PlaceStatus::Published,
            sortOrder: 2,
            categoryIds: [$nature->id],
        ));
        $places->save(new Place(
            id: PlaceId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34c0603'),
            tenantId: $purullena->id,
            slug: Slug::fromString('draft-featured-heritage'),
            name: 'Draft Featured Heritage',
            summary: 'Summary',
            descriptionHtml: '<p>Text</p>',
            coordinates: new Coordinates(37.34, -3.18),
            isFeatured: true,
            status: PlaceStatus::Draft,
            sortOrder: 3,
            categoryIds: [$heritage->id],
        ));

        expect(array_map(fn (Place $p): string => $p->slug->value(), $places->listForTenant($purullena->id, status: PlaceStatus::Published)))
            ->toBe(['published-featured-heritage', 'published-nature'])
            ->and(array_map(fn (Place $p): string => $p->slug->value(), $places->listForTenant($purullena->id, categoryId: $heritage->id)))
            ->toBe(['published-featured-heritage', 'draft-featured-heritage'])
            ->and(array_map(fn (Place $p): string => $p->slug->value(), $places->listForTenant($purullena->id, featuredOnly: true)))
            ->toBe(['published-featured-heritage', 'draft-featured-heritage'])
            ->and(array_map(fn (Place $p): string => $p->slug->value(), $places->listForTenant($purullena->id, featuredOnly: false)))
            ->toBe(['published-nature'])
            ->and(array_map(
                fn (Place $p): string => $p->slug->value(),
                $places->listForTenant($purullena->id, status: PlaceStatus::Published, categoryId: $heritage->id, featuredOnly: true),
            ))->toBe(['published-featured-heritage']);
    });

    it('runs CreatePlace, ChangePlaceStatus, and GetPlaceBySlug end-to-end with HTML sanitization', function (): void {
        $purullena = createCatalogTestTenant('01950f4c-8d12-7b22-a3e1-2d09f34a0701', 'purullena');
        $categories = app(CategoryRepository::class);
        $category = new Category(
            id: CategoryId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34b0701'),
            tenantId: $purullena->id,
            slug: Slug::fromString('artesania'),
            name: 'Artesanía',
        );
        $categories->save($category);

        $createPlace = app(CreatePlace::class);
        $changeStatus = app(ChangePlaceStatus::class);
        $getBySlug = app(GetPlaceBySlug::class);

        $created = $createPlace->execute($purullena->id, new PlaceInput(
            name: 'Taller de Cerámica',
            slug: null,
            summary: 'Cerámica tradicional de Purullena.',
            descriptionHtml: '<p>Alfarería artesanal.</p><script>alert(1)</script>',
            latitude: 37.3479,
            longitude: -3.1821,
            isFeatured: true,
            categoryIds: [$category->id->value()],
        ));

        expect($created->status)->toBe(PlaceStatus::Draft)
            ->and($created->slug->value())->toBe('taller-de-ceramica')
            ->and($created->descriptionHtml)->toContain('Alfarería artesanal.')
            ->and($created->descriptionHtml)->not->toContain('<script')
            ->and($created->descriptionHtml)->not->toContain('alert(1)');

        expect(fn () => $getBySlug->execute($purullena->id, $created->slug, publishedOnly: true))
            ->toThrow(PlaceNotFoundException::class);

        expect($getBySlug->execute($purullena->id, $created->slug, publishedOnly: false)->id->equals($created->id))
            ->toBeTrue();

        $published = $changeStatus->execute($purullena->id, $created->id, PlaceStatus::Published);

        expect($published->status)->toBe(PlaceStatus::Published);

        $found = $getBySlug->execute($purullena->id, $created->slug, publishedOnly: true);
        expect($found->id->equals($created->id))->toBeTrue()
            ->and($found->descriptionHtml)->not->toContain('<script')
            ->and($found->categoryIds)->toHaveCount(1)
            ->and($found->categoryIds[0]->equals($category->id))->toBeTrue();
    });
});
