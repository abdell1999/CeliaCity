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
use CeliaCity\Contact\Infrastructure\Mail\ContactMessageMail;
use CeliaCity\Identity\Domain\MembershipRepository;
use CeliaCity\Identity\Domain\TenantMembership;
use CeliaCity\Identity\Domain\TenantRole;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Media\Domain\MediaAsset;
use CeliaCity\Media\Domain\MediaId;
use CeliaCity\Media\Domain\MediaKind;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Shared\Application\Clock;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUsersSeeder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function (): void {
    config()->set('tenancy.mode', 'path');
    config()->set('tenancy.path_prefix', 't');
    $this->seed(DatabaseSeeder::class);
});

it('lists active tenants on the platform landing page', function (): void {
    $this->withoutVite()
        ->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Platform/Home', false)
            ->has('tenants', 2)
            ->where('tenants.0.slug', 'macael')
            ->where('tenants.0.url', '/t/macael')
            ->where('tenants.1.slug', 'purullena')
            ->where('tenants.1.url', '/t/purullena')
            ->has('tenants.1.name')
            ->has('tenants.1.tagline')
            ->has('tenants.1.theme')
            ->has('tenants.1.shortDescription')
            ->has('tenants.1.coverUrl')
        );
});

it('renders tenant home, guide, place detail, category, and contact pages with expected props', function (): void {
    Storage::fake('public');

    $tenants = app(TenantRepository::class);
    $places = app(PlaceRepository::class);
    $categories = app(CategoryRepository::class);
    $media = app(MediaRepository::class);
    $ids = app(IdGenerator::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    expect($purullena)->toBeInstanceOf(Tenant::class);

    $place = $places->findPublishedBySlug($purullena->id, Slug::fromString('cuesta-del-negro'));
    expect($place)->toBeInstanceOf(Place::class);

    $categoryList = $categories->listForTenant($purullena->id);
    expect($categoryList)->not->toBeEmpty();
    $firstCategory = $categoryList[0];

    $media->save(new MediaAsset(
        id: MediaId::fromString($ids->next()),
        tenantId: $purullena->id,
        placeId: $place->id,
        disk: 'public',
        path: 'tenants/purullena/cuesta.webp',
        thumbnailPath: 'tenants/purullena/cuesta-thumb.webp',
        originalName: 'cuesta.webp',
        mimeType: 'image/webp',
        sizeBytes: 12345,
        width: 1200,
        height: 800,
        altText: 'Cuesta del Negro',
        kind: MediaKind::Image,
        sortOrder: 0,
    ));

    $this->withoutVite()
        ->get('/t/purullena')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Tenant/Home', false)
            ->has('categories')
            ->has('featuredPlaces')
            ->where('featuredPlaces.0.slug', 'cuesta-del-negro')
            ->where('featuredPlaces.0.coverUrl', Storage::disk('public')->url('tenants/purullena/cuesta-thumb.webp'))
            ->has('recentPlaces', 6)
        );

    $this->withoutVite()
        ->get('/t/purullena/guia')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Tenant/Guide', false)
            ->has('categories')
            ->has('places')
            ->where('places', fn ($items): bool => collect($items)->contains(
                fn ($item): bool => $item['slug'] === 'cuesta-del-negro'
                    && $item['coverUrl'] === Storage::disk('public')->url('tenants/purullena/cuesta-thumb.webp'),
            ))
        );

    $this->withoutVite()
        ->get('/t/purullena/lugares/cuesta-del-negro')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Tenant/PlaceShow', false)
            ->where('place.slug', 'cuesta-del-negro')
            ->has('place.descriptionHtml')
            ->has('place.media', 1)
            ->where('place.media.0.url', Storage::disk('public')->url('tenants/purullena/cuesta.webp'))
            ->where('place.media.0.thumbnailUrl', Storage::disk('public')->url('tenants/purullena/cuesta-thumb.webp'))
            ->has('place.categories')
            ->has('comments')
        );

    $this->withoutVite()
        ->get('/t/purullena/categorias/'.$firstCategory->slug->value())
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Tenant/CategoryShow', false)
            ->where('category.slug', $firstCategory->slug->value())
            ->has('places')
        );

    $this->withoutVite()
        ->get('/t/purullena/contacto')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Tenant/Contact', false)
        );
});

it('returns 404 for draft places and cross-tenant place slugs', function (): void {
    $tenants = app(TenantRepository::class);
    $places = app(PlaceRepository::class);
    $ids = app(IdGenerator::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    $macael = $tenants->findActiveBySlug(Slug::fromString('macael'));
    expect($purullena)->toBeInstanceOf(Tenant::class);
    expect($macael)->toBeInstanceOf(Tenant::class);

    $draftSlug = 'borrador-secreto';
    $places->save(new Place(
        id: PlaceId::fromString($ids->next()),
        tenantId: $purullena->id,
        slug: Slug::fromString($draftSlug),
        name: 'Borrador Secreto',
        summary: 'No debe ser visible todavía.',
        descriptionHtml: '<p>Contenido interno</p>',
        coordinates: new Coordinates(37.32, -3.19),
        status: PlaceStatus::Draft,
    ));

    $macaelPlaces = $places->listForTenant($macael->id, status: PlaceStatus::Published);
    expect($macaelPlaces)->not->toBeEmpty();
    $macaelSlug = $macaelPlaces[0]->slug->value();

    $this->withoutVite()
        ->get('/t/purullena/lugares/'.$draftSlug)
        ->assertNotFound();

    $this->withoutVite()
        ->get('/t/purullena/lugares/'.$macaelSlug)
        ->assertNotFound();
});

it('never leaks email, password, or remember_token in PlaceShow comments author props', function (): void {
    $tenants = app(TenantRepository::class);
    $places = app(PlaceRepository::class);
    $comments = app(CommentRepository::class);
    $ids = app(IdGenerator::class);
    $clock = app(Clock::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    expect($purullena)->toBeInstanceOf(Tenant::class);

    $place = $places->findPublishedBySlug($purullena->id, Slug::fromString('cuesta-del-negro'));
    expect($place)->toBeInstanceOf(Place::class);

    $author = User::factory()->create([
        'name' => 'Elena Visitante',
        'email' => 'elena-secret@example.com',
        'avatar_path' => 'avatars/elena.webp',
    ]);

    $comments->save(new Comment(
        id: CommentId::fromString($ids->next()),
        tenantId: $purullena->id,
        placeId: $place->id,
        userId: UserId::fromString($author->id),
        rating: Rating::fromInt(5),
        body: 'Un lugar impresionante.',
        status: ModerationStatus::Approved,
        moderatedBy: null,
        moderatedAt: $clock->now(),
        createdAt: $clock->now(),
    ));

    $response = $this->withoutVite()
        ->get('/t/purullena/lugares/cuesta-del-negro')
        ->assertOk()
        ->assertInertia(fn (Assert $page): Assert => $page
            ->component('Tenant/PlaceShow', false)
            ->has('comments', fn (Assert $list): Assert => $list
                ->each(fn (Assert $item): Assert => $item
                    ->has('id')
                    ->has('rating')
                    ->has('body')
                    ->has('status')
                    ->has('createdAt')
                    ->has('author', fn (Assert $authorProp): Assert => $authorProp
                        ->has('id')
                        ->has('name')
                        ->has('avatarPath')
                        ->missing('email')
                        ->missing('password')
                        ->missing('remember_token')
                    )
                )
            )
        );

    expect($response->getContent())->not->toContain('elena-secret@example.com');
});

it('sends contact form messages strictly to the tenant configured email', function (): void {
    Mail::fake();

    $this->from('/t/purullena/contacto')
        ->post('/t/purullena/contacto', [
            'name' => 'Carlos Ruiz',
            'email' => 'carlos@sender.example',
            'subject' => 'Consulta sobre visitas',
            'body' => 'Hola, ¿cuál es el horario del museo?',
        ])
        ->assertRedirect('/t/purullena/contacto')
        ->assertSessionHas('success');

    Mail::assertSent(ContactMessageMail::class, static function (ContactMessageMail $mail): bool {
        return $mail->hasTo('info@purullena.example')
            && ! $mail->hasTo('carlos@sender.example')
            && $mail->recipient->value() === 'info@purullena.example';
    });
});

it('enforces auth, moderation, ownership, and moderator deletion on comments', function (): void {
    $tenants = app(TenantRepository::class);
    $places = app(PlaceRepository::class);
    $comments = app(CommentRepository::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    expect($purullena)->toBeInstanceOf(Tenant::class);

    $place = $places->findPublishedBySlug($purullena->id, Slug::fromString('cuesta-del-negro'));
    expect($place)->toBeInstanceOf(Place::class);

    $owner = User::factory()->create(['name' => 'Propietario']);
    $stranger = User::factory()->create(['name' => 'Otro Usuario']);
    $moderator = User::query()->where('email', DemoUsersSeeder::PURULLENA_ADMIN_EMAIL)->firstOrFail();

    $this->post('/t/purullena/lugares/cuesta-del-negro/comentarios', [
        'rating' => 5,
        'body' => 'Sin sesión',
    ])->assertRedirect(route('login'));

    $this->actingAs($owner)
        ->from('/t/purullena/lugares/cuesta-del-negro')
        ->post('/t/purullena/lugares/cuesta-del-negro/comentarios', [
            'rating' => 5,
            'body' => 'Me encantó la visita guiada.',
        ])
        ->assertRedirect('/t/purullena/lugares/cuesta-del-negro')
        ->assertSessionHas('success');

    $pending = $comments->listByStatus($purullena->id, ModerationStatus::Pending);
    $created = collect($pending)->first(
        static fn ($view): bool => $view->comment->body === 'Me encantó la visita guiada.',
    );
    expect($created)->not->toBeNull();
    $commentId = $created->comment->id;

    // Non-owner cannot update or delete
    $this->actingAs($stranger)
        ->patch('/t/purullena/comentarios/'.$commentId->value(), [
            'rating' => 1,
            'body' => 'Intento de edición ajena',
        ])
        ->assertForbidden();

    $this->actingAs($stranger)
        ->delete('/t/purullena/comentarios/'.$commentId->value())
        ->assertForbidden();

    // Owner can update (and it remains pending moderation)
    $this->actingAs($owner)
        ->from('/t/purullena/lugares/cuesta-del-negro')
        ->patch('/t/purullena/comentarios/'.$commentId->value(), [
            'rating' => 4,
            'body' => 'Texto actualizado por el autor.',
        ])
        ->assertRedirect('/t/purullena/lugares/cuesta-del-negro')
        ->assertSessionHas('success');

    $updated = $comments->findById($purullena->id, $commentId);
    expect($updated)->not->toBeNull();
    expect($updated->body)->toBe('Texto actualizado por el autor.');
    expect($updated->rating->value())->toBe(4);
    expect($updated->status)->toBe(ModerationStatus::Pending);

    // Moderator can delete
    $this->actingAs($moderator)
        ->from('/t/purullena/lugares/cuesta-del-negro')
        ->delete('/t/purullena/comentarios/'.$commentId->value())
        ->assertRedirect('/t/purullena/lugares/cuesta-del-negro');

    expect($comments->findById($purullena->id, $commentId))->toBeNull();
});

it('enforces EnsureTenantRole scopes and redirects guests to login', function (): void {
    $tenants = app(TenantRepository::class);
    $memberships = app(MembershipRepository::class);

    $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
    expect($purullena)->toBeInstanceOf(Tenant::class);

    $member = User::factory()->create();
    $editor = User::factory()->create();
    $tenantAdmin = User::query()->where('email', DemoUsersSeeder::PURULLENA_ADMIN_EMAIL)->firstOrFail();
    $superAdmin = User::query()->where('email', DemoUsersSeeder::SUPER_ADMIN_EMAIL)->firstOrFail();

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

    Route::middleware(['web', 'tenant:required', 'tenant.role:content'])
        ->get('/t/{tenant}/_probe/content', static fn () => response('ok-content'));

    Route::middleware(['web', 'tenant:required', 'tenant.role:admin'])
        ->get('/t/{tenant}/_probe/admin', static fn () => response('ok-admin'));

    Route::middleware(['web', 'tenant:required', 'tenant.role:moderate'])
        ->get('/t/{tenant}/_probe/moderate', static fn () => response('ok-moderate'));

    // Guests
    $this->get('/t/purullena/_probe/content')->assertRedirect(route('login'));
    $this->getJson('/t/purullena/_probe/content')->assertUnauthorized();

    // Member denied content & admin & moderate
    $this->actingAs($member)->get('/t/purullena/_probe/content')->assertForbidden();
    $this->actingAs($member)->get('/t/purullena/_probe/admin')->assertForbidden();
    $this->actingAs($member)->get('/t/purullena/_probe/moderate')->assertForbidden();

    // Editor allowed content & moderate, denied admin
    $this->actingAs($editor)->get('/t/purullena/_probe/content')->assertOk();
    $this->actingAs($editor)->get('/t/purullena/_probe/moderate')->assertOk();
    $this->actingAs($editor)->get('/t/purullena/_probe/admin')->assertForbidden();

    // TenantAdmin allowed all scopes in Purullena
    $this->actingAs($tenantAdmin)->get('/t/purullena/_probe/content')->assertOk();
    $this->actingAs($tenantAdmin)->get('/t/purullena/_probe/moderate')->assertOk();
    $this->actingAs($tenantAdmin)->get('/t/purullena/_probe/admin')->assertOk();

    // SuperAdmin allowed unconditionally
    $this->actingAs($superAdmin)->get('/t/purullena/_probe/content')->assertOk();
    $this->actingAs($superAdmin)->get('/t/purullena/_probe/moderate')->assertOk();
    $this->actingAs($superAdmin)->get('/t/purullena/_probe/admin')->assertOk();
});
