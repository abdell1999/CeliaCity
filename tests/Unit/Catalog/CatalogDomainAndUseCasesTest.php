<?php

declare(strict_types=1);

use CeliaCity\Catalog\Application\CategoryInput;
use CeliaCity\Catalog\Application\ChangePlaceStatus;
use CeliaCity\Catalog\Application\CreateCategory;
use CeliaCity\Catalog\Application\CreatePlace;
use CeliaCity\Catalog\Application\DeleteCategory;
use CeliaCity\Catalog\Application\DeletePlace;
use CeliaCity\Catalog\Application\GetPlaceBySlug;
use CeliaCity\Catalog\Application\ListCategories;
use CeliaCity\Catalog\Application\ListPlaces;
use CeliaCity\Catalog\Application\PlaceInput;
use CeliaCity\Catalog\Application\UpdateCategory;
use CeliaCity\Catalog\Application\UpdatePlace;
use CeliaCity\Catalog\Domain\Category;
use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Catalog\Domain\Exception\CategoryNotFoundException;
use CeliaCity\Catalog\Domain\Exception\DuplicateSlugException;
use CeliaCity\Catalog\Domain\Exception\InvalidPlaceTransitionException;
use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Shared\Application\HtmlSanitizer;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

function makePlace(
    PlaceStatus $status = PlaceStatus::Draft,
    ?PlaceId $id = null,
    ?TenantId $tenantId = null,
    ?Slug $slug = null,
    string $name = 'Mirador de la Cantera',
    string $summary = 'Vista panorámica del valle del mármol.',
    string $descriptionHtml = '<p>Descripción</p>',
    ?string $website = 'https://example.com',
    array $categoryIds = [],
): Place {
    return new Place(
        id: $id ?? PlaceId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a1001'),
        tenantId: $tenantId ?? TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001'),
        slug: $slug ?? Slug::fromString('mirador-de-la-cantera'),
        name: $name,
        summary: $summary,
        descriptionHtml: $descriptionHtml,
        coordinates: new Coordinates(37.3342, -2.3046),
        website: $website,
        status: $status,
        categoryIds: $categoryIds,
    );
}

describe('PlaceStatus transitions', function (): void {
    it('enforces the complete transition matrix', function (
        PlaceStatus $from,
        PlaceStatus $to,
        bool $allowed,
    ): void {
        expect($from->canTransitionTo($to))->toBe($allowed);
    })->with([
        'draft -> draft' => [PlaceStatus::Draft, PlaceStatus::Draft, true],
        'draft -> published' => [PlaceStatus::Draft, PlaceStatus::Published, true],
        'draft -> archived' => [PlaceStatus::Draft, PlaceStatus::Archived, true],
        'published -> draft' => [PlaceStatus::Published, PlaceStatus::Draft, true],
        'published -> published' => [PlaceStatus::Published, PlaceStatus::Published, true],
        'published -> archived' => [PlaceStatus::Published, PlaceStatus::Archived, true],
        'archived -> draft' => [PlaceStatus::Archived, PlaceStatus::Draft, true],
        'archived -> published' => [PlaceStatus::Archived, PlaceStatus::Published, false],
        'archived -> archived' => [PlaceStatus::Archived, PlaceStatus::Archived, true],
    ]);

    it('throws InvalidPlaceTransitionException for Archived -> Published', function (): void {
        $place = makePlace(status: PlaceStatus::Archived);

        expect(fn () => $place->changeStatus(PlaceStatus::Published))
            ->toThrow(InvalidPlaceTransitionException::class);
    });

    it('returns the same instance for a same-status no-op and a new instance for valid changes', function (): void {
        $draft = makePlace(status: PlaceStatus::Draft);

        expect($draft->changeStatus(PlaceStatus::Draft))->toBe($draft);

        $published = $draft->changeStatus(PlaceStatus::Published);

        expect($published)->not->toBe($draft)
            ->and($published->status)->toBe(PlaceStatus::Published)
            ->and($draft->status)->toBe(PlaceStatus::Draft);
    });
});

describe('Category domain invariants', function (): void {
    it('trims name and normalizes empty icon to null', function (): void {
        $category = new Category(
            id: CategoryId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2001'),
            tenantId: TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001'),
            slug: Slug::fromString('restaurantes'),
            name: '  Restaurantes  ',
            icon: '   ',
            sortOrder: 10,
        );

        expect($category->name)->toBe('Restaurantes')
            ->and($category->icon)->toBeNull();
    });

    it('rejects empty or overly long category names', function (string $name): void {
        expect(fn () => new Category(
            id: CategoryId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2001'),
            tenantId: TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001'),
            slug: Slug::fromString('cat'),
            name: $name,
        ))->toThrow(InvalidValueObjectException::class);
    })->with([
        'empty' => [''],
        'whitespace' => ['   '],
        'too long' => [str_repeat('a', 121)],
    ]);
});

describe('Place domain invariants', function (): void {
    it('rejects non-http(s) and invalid website URLs', function (string $website): void {
        expect(fn () => makePlace(website: $website))
            ->toThrow(InvalidValueObjectException::class);
    })->with([
        'javascript scheme' => ['javascript:alert(1)'],
        'ftp scheme' => ['ftp://example.com/file'],
        'data scheme' => ['data:text/html,<script>alert(1)</script>'],
        'not a url' => ['not-a-url'],
    ]);

    it('accepts valid http and https website URLs and normalizes empty strings to null', function (): void {
        expect(makePlace(website: 'http://example.com')->website)->toBe('http://example.com')
            ->and(makePlace(website: 'https://example.com/path?a=1')->website)->toBe('https://example.com/path?a=1')
            ->and(makePlace(website: 'HTTPS://example.com')->website)->toBe('HTTPS://example.com')
            ->and(makePlace(website: '   ')->website)->toBeNull()
            ->and(makePlace(website: null)->website)->toBeNull();
    });

    it('rejects empty name, overly long name, empty summary, and summary over 320 chars', function (
        string $name,
        string $summary,
    ): void {
        expect(fn () => makePlace(name: $name, summary: $summary))
            ->toThrow(InvalidValueObjectException::class);
    })->with([
        'empty name' => ['', 'Resumen válido'],
        'whitespace name' => ['   ', 'Resumen válido'],
        'name > 180' => [str_repeat('n', 181), 'Resumen válido'],
        'empty summary' => ['Nombre válido', ''],
        'whitespace summary' => ['Nombre válido', '   '],
        'summary > 320' => ['Nombre válido', str_repeat('s', 321)],
    ]);

    it('deduplicates categoryIds while preserving order', function (): void {
        $catA = CategoryId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2001');
        $catB = CategoryId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2002');
        $catADuplicate = CategoryId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2001');

        $place = makePlace(categoryIds: [$catA, $catB, $catADuplicate]);

        expect($place->categoryIds)->toHaveCount(2)
            ->and($place->categoryIds[0]->equals($catA))->toBeTrue()
            ->and($place->categoryIds[1]->equals($catB))->toBeTrue();
    });
});

describe('Category use cases', function (): void {
    it('creates a category with a derived slug when slug is omitted', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $generatedId = '01950f4c-8d12-7b22-a3e1-1d09f34a2010';

        $ids = Mockery::mock(IdGenerator::class);
        $ids->shouldReceive('next')->once()->andReturn($generatedId);

        $categories = Mockery::mock(CategoryRepository::class);
        $categories->shouldReceive('findBySlug')
            ->once()
            ->with(
                Mockery::on(fn (TenantId $id): bool => $id->equals($tenantId)),
                Mockery::on(fn (Slug $slug): bool => $slug->value() === 'cafeterias-y-bares'),
            )
            ->andReturnNull();
        $categories->shouldReceive('save')
            ->once()
            ->with(Mockery::on(fn (Category $cat): bool => $cat->id->value() === $generatedId
                && $cat->slug->value() === 'cafeterias-y-bares'
                && $cat->name === 'Cafeterías y Bares'));

        $useCase = new CreateCategory($ids, $categories);
        $result = $useCase->execute($tenantId, new CategoryInput(name: 'Cafeterías y Bares', icon: 'coffee', sortOrder: 2));

        expect($result->id->value())->toBe($generatedId)
            ->and($result->slug->value())->toBe('cafeterias-y-bares')
            ->and($result->icon)->toBe('coffee')
            ->and($result->sortOrder)->toBe(2);
    });

    it('rejects duplicate slug on CreateCategory', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $existing = new Category(
            id: CategoryId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2001'),
            tenantId: $tenantId,
            slug: Slug::fromString('museos'),
            name: 'Museos',
        );

        $ids = Mockery::mock(IdGenerator::class);
        $ids->shouldNotReceive('next');

        $categories = Mockery::mock(CategoryRepository::class);
        $categories->shouldReceive('findBySlug')->once()->andReturn($existing);
        $categories->shouldNotReceive('save');

        $useCase = new CreateCategory($ids, $categories);

        expect(fn () => $useCase->execute($tenantId, new CategoryInput(name: 'Museos', slug: 'museos')))
            ->toThrow(DuplicateSlugException::class);
    });

    it('allows UpdateCategory to keep its own slug and rejects conflicting slug', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $catId = CategoryId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2001');
        $otherId = CategoryId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2002');
        $existing = new Category($catId, $tenantId, Slug::fromString('museos'), 'Museos');
        $other = new Category($otherId, $tenantId, Slug::fromString('parques'), 'Parques');

        $categories = Mockery::mock(CategoryRepository::class);
        $categories->shouldReceive('findById')->twice()->andReturn($existing);
        $categories->shouldReceive('findBySlug')
            ->once()
            ->with(Mockery::any(), Mockery::on(fn (Slug $s): bool => $s->value() === 'museos'))
            ->andReturn($existing);
        $categories->shouldReceive('save')->once();

        $useCase = new UpdateCategory($categories);
        $updated = $useCase->execute($tenantId, $catId, new CategoryInput(name: 'Museos locales', slug: 'museos', sortOrder: 5));

        expect($updated->name)->toBe('Museos locales')
            ->and($updated->sortOrder)->toBe(5);

        $categories->shouldReceive('findBySlug')
            ->once()
            ->with(Mockery::any(), Mockery::on(fn (Slug $s): bool => $s->value() === 'parques'))
            ->andReturn($other);

        expect(fn () => $useCase->execute($tenantId, $catId, new CategoryInput(name: 'Parques', slug: 'parques')))
            ->toThrow(DuplicateSlugException::class);
    });

    it('throws CategoryNotFoundException on UpdateCategory and DeleteCategory when missing', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $catId = CategoryId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2099');

        $categories = Mockery::mock(CategoryRepository::class);
        $categories->shouldReceive('findById')->twice()->andReturnNull();
        $categories->shouldNotReceive('save');
        $categories->shouldNotReceive('delete');

        expect(fn () => (new UpdateCategory($categories))->execute($tenantId, $catId, new CategoryInput(name: 'X')))
            ->toThrow(CategoryNotFoundException::class)
            ->and(fn () => (new DeleteCategory($categories))->execute($tenantId, $catId))
            ->toThrow(CategoryNotFoundException::class);
    });

    it('deletes an existing category and lists categories for tenant', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $catId = CategoryId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2001');
        $existing = new Category($catId, $tenantId, Slug::fromString('rutas'), 'Rutas');

        $categories = Mockery::mock(CategoryRepository::class);
        $categories->shouldReceive('findById')->once()->andReturn($existing);
        $categories->shouldReceive('delete')->once();
        $categories->shouldReceive('listForTenant')->once()->andReturn([$existing]);

        (new DeleteCategory($categories))->execute($tenantId, $catId);

        expect((new ListCategories($categories))->execute($tenantId))->toBe([$existing]);
    });
});

describe('Place use cases', function (): void {
    it('sanitizes descriptionHtml and creates places in Draft status', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $generatedId = '01950f4c-8d12-7b22-a3e1-1d09f34a1010';
        $catId = '01950f4c-8d12-7b22-a3e1-1d09f34a2001';

        $ids = Mockery::mock(IdGenerator::class);
        $ids->shouldReceive('next')->once()->andReturn($generatedId);

        $sanitizer = Mockery::mock(HtmlSanitizer::class);
        $sanitizer->shouldReceive('sanitize')
            ->once()
            ->with('<p>Hola</p><script>alert(1)</script>')
            ->andReturn('<p>Hola</p>');

        $places = Mockery::mock(PlaceRepository::class);
        $places->shouldReceive('findBySlug')->once()->andReturnNull();
        $places->shouldReceive('save')
            ->once()
            ->with(Mockery::on(fn (Place $p): bool => $p->status === PlaceStatus::Draft
                && $p->descriptionHtml === '<p>Hola</p>'
                && $p->slug->value() === 'plaza-mayor'
                && count($p->categoryIds) === 1));

        $useCase = new CreatePlace($ids, $places, $sanitizer);
        $result = $useCase->execute($tenantId, new PlaceInput(
            name: 'Plaza Mayor',
            slug: null,
            summary: 'Centro histórico del municipio.',
            descriptionHtml: '<p>Hola</p><script>alert(1)</script>',
            latitude: 37.3342,
            longitude: -2.3046,
            isFeatured: true,
            categoryIds: [$catId, $catId],
        ));

        expect($result->status)->toBe(PlaceStatus::Draft)
            ->and($result->descriptionHtml)->toBe('<p>Hola</p>')
            ->and($result->categoryIds)->toHaveCount(1);
    });

    it('rejects duplicate slug on CreatePlace', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $existing = makePlace(tenantId: $tenantId, slug: Slug::fromString('plaza-mayor'));

        $ids = Mockery::mock(IdGenerator::class);
        $ids->shouldNotReceive('next');

        $sanitizer = Mockery::mock(HtmlSanitizer::class);
        $sanitizer->shouldNotReceive('sanitize');

        $places = Mockery::mock(PlaceRepository::class);
        $places->shouldReceive('findBySlug')->once()->andReturn($existing);
        $places->shouldNotReceive('save');

        $useCase = new CreatePlace($ids, $places, $sanitizer);

        expect(fn () => $useCase->execute($tenantId, new PlaceInput(
            name: 'Plaza Mayor',
            slug: 'plaza-mayor',
            summary: 'Resumen',
            descriptionHtml: '<p>Texto</p>',
            latitude: 37.3,
            longitude: -2.3,
        )))->toThrow(DuplicateSlugException::class);
    });

    it('sanitizes HTML, keeps own slug, preserves status, and rejects conflicting slug on UpdatePlace', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $placeId = PlaceId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a1001');
        $otherId = PlaceId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a1002');
        $existing = makePlace(status: PlaceStatus::Published, id: $placeId, tenantId: $tenantId, slug: Slug::fromString('mirador'));
        $other = makePlace(id: $otherId, tenantId: $tenantId, slug: Slug::fromString('fuente'));

        $sanitizer = Mockery::mock(HtmlSanitizer::class);
        $sanitizer->shouldReceive('sanitize')
            ->once()
            ->with('<p>Editado</p><img onerror="x">')
            ->andReturn('<p>Editado</p>');

        $places = Mockery::mock(PlaceRepository::class);
        $places->shouldReceive('findById')->twice()->andReturn($existing);
        $places->shouldReceive('findBySlug')
            ->once()
            ->with(Mockery::any(), Mockery::on(fn (Slug $s): bool => $s->value() === 'mirador'))
            ->andReturn($existing);
        $places->shouldReceive('save')->once();

        $useCase = new UpdatePlace($places, $sanitizer);
        $updated = $useCase->execute($tenantId, $placeId, new PlaceInput(
            name: 'Mirador Nuevo',
            slug: 'mirador',
            summary: 'Resumen actualizado.',
            descriptionHtml: '<p>Editado</p><img onerror="x">',
            latitude: 37.3342,
            longitude: -2.3046,
        ));

        expect($updated->status)->toBe(PlaceStatus::Published)
            ->and($updated->descriptionHtml)->toBe('<p>Editado</p>')
            ->and($updated->name)->toBe('Mirador Nuevo');

        $places->shouldReceive('findBySlug')
            ->once()
            ->with(Mockery::any(), Mockery::on(fn (Slug $s): bool => $s->value() === 'fuente'))
            ->andReturn($other);

        expect(fn () => $useCase->execute($tenantId, $placeId, new PlaceInput(
            name: 'Fuente',
            slug: 'fuente',
            summary: 'Resumen',
            descriptionHtml: '<p>Texto</p>',
            latitude: 37.3,
            longitude: -2.3,
        )))->toThrow(DuplicateSlugException::class);
    });

    it('throws PlaceNotFoundException for missing places in ChangePlaceStatus, UpdatePlace, DeletePlace, and GetPlaceBySlug', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $placeId = PlaceId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a1099');
        $slug = Slug::fromString('no-existe');

        $sanitizer = Mockery::mock(HtmlSanitizer::class);
        $sanitizer->shouldNotReceive('sanitize');

        $places = Mockery::mock(PlaceRepository::class);
        $places->shouldReceive('findById')->times(3)->andReturnNull();
        $places->shouldReceive('findPublishedBySlug')->once()->andReturnNull();
        $places->shouldReceive('findBySlug')->once()->andReturnNull();
        $places->shouldNotReceive('save');
        $places->shouldNotReceive('delete');

        expect(fn () => (new ChangePlaceStatus($places))->execute($tenantId, $placeId, PlaceStatus::Published))
            ->toThrow(PlaceNotFoundException::class)
            ->and(fn () => (new UpdatePlace($places, $sanitizer))->execute($tenantId, $placeId, new PlaceInput(
                name: 'X',
                slug: 'x',
                summary: 'Resumen',
                descriptionHtml: '<p>X</p>',
                latitude: 37.0,
                longitude: -2.0,
            )))
            ->toThrow(PlaceNotFoundException::class)
            ->and(fn () => (new DeletePlace($places))->execute($tenantId, $placeId))
            ->toThrow(PlaceNotFoundException::class)
            ->and(fn () => (new GetPlaceBySlug($places))->execute($tenantId, $slug, publishedOnly: true))
            ->toThrow(PlaceNotFoundException::class)
            ->and(fn () => (new GetPlaceBySlug($places))->execute($tenantId, $slug, publishedOnly: false))
            ->toThrow(PlaceNotFoundException::class);
    });

    it('changes place status, deletes existing place, gets by slug, and lists with filters', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $catId = CategoryId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2001');
        $draft = makePlace(status: PlaceStatus::Draft, tenantId: $tenantId);
        $published = $draft->changeStatus(PlaceStatus::Published);

        $places = Mockery::mock(PlaceRepository::class);
        $places->shouldReceive('findById')->times(2)->andReturn($draft);
        $places->shouldReceive('save')->once()->with(Mockery::on(fn (Place $p): bool => $p->status === PlaceStatus::Published));
        $places->shouldReceive('delete')->once();
        $places->shouldReceive('findPublishedBySlug')->once()->andReturn($published);
        $places->shouldReceive('findBySlug')->once()->andReturn($draft);
        $places->shouldReceive('listForTenant')
            ->once()
            ->with(
                Mockery::on(fn (TenantId $id): bool => $id->equals($tenantId)),
                PlaceStatus::Published,
                Mockery::on(fn (?CategoryId $id): bool => $id !== null && $id->equals($catId)),
                true,
            )
            ->andReturn([$published]);

        expect((new ChangePlaceStatus($places))->execute($tenantId, $draft->id, PlaceStatus::Published)->status)
            ->toBe(PlaceStatus::Published);

        (new DeletePlace($places))->execute($tenantId, $draft->id);

        expect((new GetPlaceBySlug($places))->execute($tenantId, $draft->slug, publishedOnly: true)->status)
            ->toBe(PlaceStatus::Published)
            ->and((new GetPlaceBySlug($places))->execute($tenantId, $draft->slug, publishedOnly: false)->status)
            ->toBe(PlaceStatus::Draft)
            ->and((new ListPlaces($places))->execute($tenantId, PlaceStatus::Published, $catId, true))
            ->toBe([$published]);
    });

    it('skips saving when ChangePlaceStatus targets the current status', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $draft = makePlace(status: PlaceStatus::Draft, tenantId: $tenantId);

        $places = Mockery::mock(PlaceRepository::class);
        $places->shouldReceive('findById')->once()->andReturn($draft);
        $places->shouldNotReceive('save');

        $result = (new ChangePlaceStatus($places))->execute($tenantId, $draft->id, PlaceStatus::Draft);

        expect($result)->toBe($draft);
    });
});
