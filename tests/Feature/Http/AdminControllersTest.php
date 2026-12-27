<?php

declare(strict_types=1);

use App\Models\User;
use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Community\Domain\Comment;
use CeliaCity\Community\Domain\CommentId;
use CeliaCity\Community\Domain\CommentRepository;
use CeliaCity\Community\Domain\ModerationStatus;
use CeliaCity\Community\Domain\Rating;
use CeliaCity\Identity\Domain\MembershipRepository;
use CeliaCity\Identity\Domain\TenantMembership;
use CeliaCity\Identity\Domain\TenantRole;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Media\Domain\MediaAsset;
use CeliaCity\Media\Domain\MediaId;
use CeliaCity\Media\Domain\MediaKind;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Media\Infrastructure\Jobs\ProcessUploadedImageJob;
use CeliaCity\Shared\Application\Clock;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUsersSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    config()->set('tenancy.mode', 'path');
    config()->set('tenancy.path_prefix', 't');
    $this->seed(DatabaseSeeder::class);
});

it('enforces RBAC on admin routes for guests, members, editors, and cross-tenant admins', function (): void {
    $tenants = app(TenantRepository::class);
    $memberships = app(MembershipRepository::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    expect($purullena)->toBeInstanceOf(Tenant::class);

    $member = User::factory()->create();
    $editor = User::factory()->create();
    $macaelAdmin = User::query()->where('email', DemoUsersSeeder::MACAEL_ADMIN_EMAIL)->firstOrFail();

    $memberships->save(new TenantMembership(
        tenantId: $purullena->id,
        userId: UserId::fromString($member->id),
        role: TenantRole::Member,
    ));
    $memberships->save(new TenantMembership(
        tenantId: $purullena->id,
        userId: UserId::fromString($editor->id),
        role: TenantRole::Editor,
    ));

    $this->get('/t/purullena/admin')->assertRedirect(route('login'));

    $this->actingAs($member)->get('/t/purullena/admin')->assertForbidden();
    $this->actingAs($macaelAdmin)->get('/t/purullena/admin')->assertForbidden();

    $this->withoutVite()->actingAs($editor)->get('/t/purullena/admin')->assertOk();
    $this->withoutVite()->actingAs($editor)->get('/t/purullena/admin/lugares')->assertOk();
    $this->withoutVite()->actingAs($editor)->get('/t/purullena/admin/categorias')->assertOk();
    $this->withoutVite()->actingAs($editor)->get('/t/purullena/admin/recursos')->assertOk();
    $this->withoutVite()->actingAs($editor)->get('/t/purullena/admin/comentarios')->assertOk();

    $this->actingAs($editor)->get('/t/purullena/admin/ajustes')->assertForbidden();
    $this->actingAs($editor)->get('/t/purullena/admin/miembros')->assertForbidden();
});

it('renders dashboard stats scoped to the current tenant', function (): void {
    $tenants = app(TenantRepository::class);
    $places = app(PlaceRepository::class);
    $categories = app(CategoryRepository::class);
    $comments = app(CommentRepository::class);
    $media = app(MediaRepository::class);
    $ids = app(IdGenerator::class);
    $clock = app(Clock::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    expect($purullena)->toBeInstanceOf(Tenant::class);

    $admin = User::query()->where('email', DemoUsersSeeder::PURULLENA_ADMIN_EMAIL)->firstOrFail();

    $initialPublished = count($places->listForTenant($purullena->id, status: PlaceStatus::Published));
    $initialCategories = count($categories->listForTenant($purullena->id));

    $draft = new Place(
        id: PlaceId::fromString($ids->next()),
        tenantId: $purullena->id,
        slug: Slug::fromString('lugar-borrador-stats'),
        name: 'Lugar Borrador',
        summary: 'Resumen borrador.',
        descriptionHtml: '<p>Texto</p>',
        coordinates: new Coordinates(37.32, -3.19),
        status: PlaceStatus::Draft,
    );
    $archived = new Place(
        id: PlaceId::fromString($ids->next()),
        tenantId: $purullena->id,
        slug: Slug::fromString('lugar-archivado-stats'),
        name: 'Lugar Archivado',
        summary: 'Resumen archivado.',
        descriptionHtml: '<p>Texto</p>',
        coordinates: new Coordinates(37.32, -3.19),
        status: PlaceStatus::Archived,
    );
    $places->save($draft);
    $places->save($archived);

    $media->save(new MediaAsset(
        id: MediaId::fromString($ids->next()),
        tenantId: $purullena->id,
        placeId: $draft->id,
        disk: 'public',
        path: 'tenants/purullena/media/test.webp',
        thumbnailPath: null,
        originalName: 'test.webp',
        mimeType: 'image/webp',
        sizeBytes: 1024,
        width: 800,
        height: 600,
        altText: 'Prueba',
        kind: MediaKind::Image,
    ));

    $comments->save(new Comment(
        id: CommentId::fromString($ids->next()),
        tenantId: $purullena->id,
        placeId: $draft->id,
        userId: UserId::fromString($admin->id),
        rating: Rating::fromInt(5),
        body: 'Comentario pendiente de prueba.',
        status: ModerationStatus::Pending,
        moderatedBy: null,
        moderatedAt: null,
        createdAt: $clock->now(),
    ));

    $this->withoutVite()
        ->actingAs($admin)
        ->get('/t/purullena/admin')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Admin/Dashboard', false)
            ->where('stats.publishedPlaces', $initialPublished)
            ->where('stats.draftPlaces', 1)
            ->where('stats.archivedPlaces', 1)
            ->where('stats.categories', $initialCategories)
            ->where('stats.mediaAssets', 1)
            ->where('stats.pendingComments', 1)
        );
});

it('handles place CRUD, status transitions, XSS sanitization, and cross-tenant 404s', function (): void {
    $tenants = app(TenantRepository::class);
    $places = app(PlaceRepository::class);
    $categories = app(CategoryRepository::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    $macael = $tenants->findActiveBySlug(Slug::fromString('macael'));
    expect($purullena)->toBeInstanceOf(Tenant::class);
    expect($macael)->toBeInstanceOf(Tenant::class);

    $admin = User::query()->where('email', DemoUsersSeeder::PURULLENA_ADMIN_EMAIL)->firstOrFail();
    $category = $categories->listForTenant($purullena->id)[0];

    $this->withoutVite()
        ->actingAs($admin)
        ->get('/t/purullena/admin/lugares/crear')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Admin/Places/Form', false)
            ->where('place', null)
            ->has('categories')
        );

    $this->actingAs($admin)
        ->post('/t/purullena/admin/lugares', [
            'name' => 'Mirador de la Torre',
            'summary' => 'Vistas panorámicas del valle.',
            'descriptionHtml' => '<p>Historia segura</p><script>alert("xss")</script>',
            'latitude' => 37.321,
            'longitude' => -3.192,
            'website' => 'https://example.com',
            'isFeatured' => true,
            'sortOrder' => 2,
            'categoryIds' => [$category->id->value()],
        ])
        ->assertRedirect('/t/purullena/admin/lugares')
        ->assertSessionHas('success');

    $created = $places->findBySlug($purullena->id, Slug::fromString('mirador-de-la-torre'));
    expect($created)->not->toBeNull();
    expect($created->status)->toBe(PlaceStatus::Draft);
    expect($created->descriptionHtml)->toContain('Historia segura');
    expect($created->descriptionHtml)->not->toContain('<script>');

    $this->withoutVite()
        ->actingAs($admin)
        ->get('/t/purullena/admin/lugares/'.$created->id->value().'/editar')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Admin/Places/Form', false)
            ->where('place.id', $created->id->value())
            ->has('categories')
            ->has('mediaAssets')
        );

    // Cross-tenant place returns 404 on edit
    $macaelPlace = $places->listForTenant($macael->id)[0];
    $this->actingAs($admin)
        ->get('/t/purullena/admin/lugares/'.$macaelPlace->id->value().'/editar')
        ->assertNotFound();

    // Update sanitizes HTML again and preserves status
    $this->actingAs($admin)
        ->from('/t/purullena/admin/lugares/'.$created->id->value().'/editar')
        ->put('/t/purullena/admin/lugares/'.$created->id->value(), [
            'name' => 'Mirador de la Torre Alta',
            'slug' => 'mirador-de-la-torre',
            'summary' => 'Vistas actualizadas.',
            'descriptionHtml' => '<p>Limpio</p><img src=x onerror=alert(1)>',
            'latitude' => 37.322,
            'longitude' => -3.193,
            'isFeatured' => false,
            'sortOrder' => 3,
            'categoryIds' => [$category->id->value()],
        ])
        ->assertRedirect('/t/purullena/admin/lugares/'.$created->id->value().'/editar')
        ->assertSessionHas('success');

    $updated = $places->findById($purullena->id, $created->id);
    expect($updated)->not->toBeNull();
    expect($updated->name)->toBe('Mirador de la Torre Alta');
    expect($updated->descriptionHtml)->not->toContain('onerror');
    expect($updated->status)->toBe(PlaceStatus::Draft);

    // Status transition Draft -> Published
    $this->actingAs($admin)
        ->from('/t/purullena/admin/lugares')
        ->patch('/t/purullena/admin/lugares/'.$created->id->value().'/estado', [
            'status' => PlaceStatus::Published->value,
        ])
        ->assertRedirect('/t/purullena/admin/lugares')
        ->assertSessionHas('success');

    expect($places->findById($purullena->id, $created->id)?->status)->toBe(PlaceStatus::Published);

    // Delete
    $this->actingAs($admin)
        ->delete('/t/purullena/admin/lugares/'.$created->id->value())
        ->assertRedirect('/t/purullena/admin/lugares')
        ->assertSessionHas('success');

    expect($places->findById($purullena->id, $created->id))->toBeNull();
});

it('handles category CRUD in the current tenant', function (): void {
    $tenants = app(TenantRepository::class);
    $categories = app(CategoryRepository::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    expect($purullena)->toBeInstanceOf(Tenant::class);

    $admin = User::query()->where('email', DemoUsersSeeder::PURULLENA_ADMIN_EMAIL)->firstOrFail();

    $this->actingAs($admin)
        ->from('/t/purullena/admin/categorias')
        ->post('/t/purullena/admin/categorias', [
            'name' => 'Rutas Históricas',
            'icon' => 'compass',
            'sortOrder' => 10,
        ])
        ->assertRedirect('/t/purullena/admin/categorias')
        ->assertSessionHas('success');

    $created = $categories->findBySlug($purullena->id, Slug::fromString('rutas-historicas'));
    expect($created)->not->toBeNull();

    $this->actingAs($admin)
        ->from('/t/purullena/admin/categorias')
        ->put('/t/purullena/admin/categorias/'.$created->id->value(), [
            'name' => 'Rutas Patrimoniales',
            'slug' => 'rutas-patrimoniales',
            'icon' => 'map',
            'sortOrder' => 5,
        ])
        ->assertRedirect('/t/purullena/admin/categorias')
        ->assertSessionHas('success');

    $updated = $categories->findById($purullena->id, $created->id);
    expect($updated)->not->toBeNull();
    expect($updated->name)->toBe('Rutas Patrimoniales');
    expect($updated->slug->value())->toBe('rutas-patrimoniales');

    $this->actingAs($admin)
        ->from('/t/purullena/admin/categorias')
        ->delete('/t/purullena/admin/categorias/'.$created->id->value())
        ->assertRedirect('/t/purullena/admin/categorias')
        ->assertSessionHas('success');

    expect($categories->findById($purullena->id, $created->id))->toBeNull();
});

it('uploads media dispatching ProcessUploadedImageJob, attaches, reorders, and deletes assets', function (): void {
    Storage::fake('public');
    Queue::fake();

    $tenants = app(TenantRepository::class);
    $places = app(PlaceRepository::class);
    $media = app(MediaRepository::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    expect($purullena)->toBeInstanceOf(Tenant::class);

    $place = $places->listForTenant($purullena->id)[0];
    $admin = User::query()->where('email', DemoUsersSeeder::PURULLENA_ADMIN_EMAIL)->firstOrFail();

    $image1 = UploadedFile::fake()->image('primera.jpg', 400, 300);
    $image2 = UploadedFile::fake()->image('segunda.png', 400, 300);

    $this->actingAs($admin)
        ->from('/t/purullena/admin/recursos')
        ->post('/t/purullena/admin/recursos', [
            'image' => $image1,
            'altText' => 'Primera imagen',
        ])
        ->assertRedirect('/t/purullena/admin/recursos')
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->from('/t/purullena/admin/recursos')
        ->post('/t/purullena/admin/recursos', [
            'image' => $image2,
            'altText' => 'Segunda imagen',
            'placeId' => $place->id->value(),
        ])
        ->assertRedirect('/t/purullena/admin/recursos')
        ->assertSessionHas('success');

    $assets = $media->listForTenant($purullena->id);
    expect($assets)->toHaveCount(2);

    Queue::assertPushed(ProcessUploadedImageJob::class, 2);

    $unattached = collect($assets)->first(static fn (MediaAsset $a): bool => $a->altText === 'Primera imagen');
    $attached = collect($assets)->first(static fn (MediaAsset $a): bool => $a->altText === 'Segunda imagen');
    expect($unattached)->not->toBeNull();
    expect($attached)->not->toBeNull();

    // Attach first image to place
    $this->actingAs($admin)
        ->from('/t/purullena/admin/recursos')
        ->patch('/t/purullena/admin/recursos/'.$unattached->id->value().'/lugar', [
            'placeId' => $place->id->value(),
            'sortOrder' => 1,
        ])
        ->assertRedirect('/t/purullena/admin/recursos')
        ->assertSessionHas('success');

    // Reorder
    $this->actingAs($admin)
        ->from('/t/purullena/admin/recursos')
        ->put('/t/purullena/admin/recursos/orden', [
            'placeId' => $place->id->value(),
            'mediaIds' => [$unattached->id->value(), $attached->id->value()],
        ])
        ->assertRedirect('/t/purullena/admin/recursos')
        ->assertSessionHas('success');

    $ordered = $media->listForPlace($purullena->id, $place->id);
    expect($ordered[0]->id->value())->toBe($unattached->id->value());
    expect($ordered[1]->id->value())->toBe($attached->id->value());

    // Delete
    $this->actingAs($admin)
        ->from('/t/purullena/admin/recursos')
        ->delete('/t/purullena/admin/recursos/'.$unattached->id->value())
        ->assertRedirect('/t/purullena/admin/recursos')
        ->assertSessionHas('success');

    expect($media->findById($purullena->id, $unattached->id))->toBeNull();
});

it('lists moderation queue, moderates comments, and deletes comments', function (): void {
    $tenants = app(TenantRepository::class);
    $places = app(PlaceRepository::class);
    $comments = app(CommentRepository::class);
    $ids = app(IdGenerator::class);
    $clock = app(Clock::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    expect($purullena)->toBeInstanceOf(Tenant::class);

    $place = $places->listForTenant($purullena->id)[0];
    $admin = User::query()->where('email', DemoUsersSeeder::PURULLENA_ADMIN_EMAIL)->firstOrFail();

    $initialApprovedCount = count($comments->listByStatus($purullena->id, ModerationStatus::Approved));

    $comment = new Comment(
        id: CommentId::fromString($ids->next()),
        tenantId: $purullena->id,
        placeId: $place->id,
        userId: UserId::fromString($admin->id),
        rating: Rating::fromInt(4),
        body: 'Reseña para moderar.',
        status: ModerationStatus::Pending,
        moderatedBy: null,
        moderatedAt: null,
        createdAt: $clock->now(),
    );
    $comments->save($comment);

    $this->withoutVite()
        ->actingAs($admin)
        ->get('/t/purullena/admin/comentarios')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Admin/Comments/Index', false)
            ->where('status', 'pending')
            ->has('comments', 1)
            ->where('comments.0.id', $comment->id->value())
            ->where('comments.0.placeId', $place->id->value())
        );

    $this->actingAs($admin)
        ->from('/t/purullena/admin/comentarios')
        ->patch('/t/purullena/admin/comentarios/'.$comment->id->value().'/moderar', [
            'status' => 'approved',
        ])
        ->assertRedirect('/t/purullena/admin/comentarios')
        ->assertSessionHas('success');

    expect($comments->findById($purullena->id, $comment->id)?->status)->toBe(ModerationStatus::Approved);

    $this->withoutVite()
        ->actingAs($admin)
        ->get('/t/purullena/admin/comentarios?status=approved')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Admin/Comments/Index', false)
            ->where('status', 'approved')
            ->has('comments', $initialApprovedCount + 1)
            ->where('comments', fn ($items): bool => collect($items)->contains(
                static fn ($item): bool => $item['id'] === $comment->id->value(),
            ))
        );

    $this->actingAs($admin)
        ->from('/t/purullena/admin/comentarios?status=approved')
        ->delete('/t/purullena/admin/comentarios/'.$comment->id->value())
        ->assertRedirect('/t/purullena/admin/comentarios?status=approved')
        ->assertSessionHas('success');

    expect($comments->findById($purullena->id, $comment->id))->toBeNull();
});

it('updates tenant settings and rejects cross-tenant featuredPlaceIds', function (): void {
    $tenants = app(TenantRepository::class);
    $places = app(PlaceRepository::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    $macael = $tenants->findActiveBySlug(Slug::fromString('macael'));
    expect($purullena)->toBeInstanceOf(Tenant::class);
    expect($macael)->toBeInstanceOf(Tenant::class);

    $purullenaPlace = $places->listForTenant($purullena->id)[0];
    $macaelPlace = $places->listForTenant($macael->id)[0];
    $admin = User::query()->where('email', DemoUsersSeeder::PURULLENA_ADMIN_EMAIL)->firstOrFail();

    $this->withoutVite()
        ->actingAs($admin)
        ->get('/t/purullena/admin/ajustes')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Admin/Settings/Edit', false)
            ->where('themes', ['editorial', 'patrimonio', 'atlas'])
            ->has('places')
        );

    $this->actingAs($admin)
        ->from('/t/purullena/admin/ajustes')
        ->put('/t/purullena/admin/ajustes', [
            'name' => 'Purullena Renovada',
            'tagline' => 'Tierra de cuevas',
            'theme' => 'atlas',
            'shortDescription' => 'Descripción corta actualizada.',
            'longDescription' => 'Descripción larga actualizada.',
            'history' => 'Historia actualizada.',
            'contactEmail' => 'nuevo@purullena.example',
            'mapCenterLat' => 37.32,
            'mapCenterLng' => -3.19,
            'mapZoom' => 14,
            'commentModeration' => false,
            'featuredPlaceIds' => [$macaelPlace->id->value()],
        ])
        ->assertSessionHasErrors('featuredPlaceIds');

    $this->actingAs($admin)
        ->from('/t/purullena/admin/ajustes')
        ->put('/t/purullena/admin/ajustes', [
            'name' => 'Purullena Renovada',
            'tagline' => 'Tierra de cuevas',
            'theme' => 'atlas',
            'shortDescription' => 'Descripción corta actualizada.',
            'longDescription' => 'Descripción larga actualizada.',
            'history' => 'Historia actualizada.',
            'contactEmail' => 'nuevo@purullena.example',
            'mapCenterLat' => 37.32,
            'mapCenterLng' => -3.19,
            'mapZoom' => 14,
            'commentModeration' => false,
            'seoTitle' => 'Purullena SEO',
            'seoDescription' => 'Desc SEO',
            'ownerName' => 'Ayuntamiento',
            'featuredPlaceIds' => [$purullenaPlace->id->value()],
        ])
        ->assertRedirect('/t/purullena/admin/ajustes')
        ->assertSessionHas('success');

    $reloaded = $tenants->findById($purullena->id);
    expect($reloaded)->not->toBeNull();
    expect($reloaded->name)->toBe('Purullena Renovada');
    expect($reloaded->theme->value)->toBe('atlas');
    expect($reloaded->settings->commentModeration)->toBeFalse();
    expect($reloaded->settings->featuredPlaceIds)->toBe([$purullenaPlace->id->value()]);
});

it('assigns member roles and prevents removing the last TenantAdmin', function (): void {
    $tenants = app(TenantRepository::class);
    $memberships = app(MembershipRepository::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    expect($purullena)->toBeInstanceOf(Tenant::class);

    $initialMemberCount = count($memberships->listForTenant($purullena->id));

    $admin = User::query()->where('email', DemoUsersSeeder::PURULLENA_ADMIN_EMAIL)->firstOrFail();
    $secondUser = User::factory()->create(['email' => 'nuevo.editor@example.com']);

    // Cannot remove the only TenantAdmin
    $this->actingAs($admin)
        ->from('/t/purullena/admin/miembros')
        ->delete('/t/purullena/admin/miembros/'.$admin->id)
        ->assertSessionHasErrors('member');

    $this->actingAs($admin)
        ->deleteJson('/t/purullena/admin/miembros/'.$admin->id)
        ->assertUnprocessable();

    // Assign new editor
    $this->actingAs($admin)
        ->from('/t/purullena/admin/miembros')
        ->post('/t/purullena/admin/miembros', [
            'email' => $secondUser->email,
            'role' => TenantRole::Editor->value,
        ])
        ->assertRedirect('/t/purullena/admin/miembros')
        ->assertSessionHas('success');

    expect($memberships->roleFor($purullena->id, UserId::fromString($secondUser->id)))->toBe(TenantRole::Editor);

    $this->withoutVite()
        ->actingAs($admin)
        ->get('/t/purullena/admin/miembros')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Admin/Members/Index', false)
            ->has('members', $initialMemberCount + 1)
            ->where('members', fn ($items): bool => collect($items)->contains(
                static fn ($item): bool => $item['email'] === $secondUser->email && $item['role'] === TenantRole::Editor->value,
            ))
            ->where('roles', ['tenant_admin', 'editor', 'member'])
        );

    // Promote second user to TenantAdmin, then removing the first succeeds
    $this->actingAs($admin)
        ->from('/t/purullena/admin/miembros')
        ->post('/t/purullena/admin/miembros', [
            'email' => $secondUser->email,
            'role' => TenantRole::TenantAdmin->value,
        ])
        ->assertRedirect('/t/purullena/admin/miembros');

    $this->actingAs($secondUser)
        ->from('/t/purullena/admin/miembros')
        ->delete('/t/purullena/admin/miembros/'.$admin->id)
        ->assertRedirect('/t/purullena/admin/miembros')
        ->assertSessionHas('success');

    expect($memberships->find($purullena->id, UserId::fromString($admin->id)))->toBeNull();
});
