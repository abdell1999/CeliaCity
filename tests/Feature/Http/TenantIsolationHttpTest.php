<?php

declare(strict_types=1);

use App\Models\User;
use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Community\Domain\Comment;
use CeliaCity\Community\Domain\CommentId;
use CeliaCity\Community\Domain\CommentRepository;
use CeliaCity\Community\Domain\ModerationStatus;
use CeliaCity\Community\Domain\Rating;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Media\Domain\MediaAsset;
use CeliaCity\Media\Domain\MediaId;
use CeliaCity\Media\Domain\MediaKind;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Shared\Application\Clock;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUsersSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<array-key, mixed>  $payload
 * @param  list<string>  $forbiddenKeys
 * @return list<string>
 */
function findForbiddenKeysRecursively(array $payload, array $forbiddenKeys, string $prefix = ''): array
{
    $found = [];

    foreach ($payload as $key => $value) {
        $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;

        if (is_string($key) && in_array($key, $forbiddenKeys, true)) {
            $found[] = $path;
        }

        if (is_array($value)) {
            array_push($found, ...findForbiddenKeysRecursively($value, $forbiddenKeys, $path));
        }
    }

    return $found;
}

function seedMediaAssetForTenant(Tenant $tenant, string $fileName, string $altText): MediaAsset
{
    $ids = app(IdGenerator::class);
    $media = app(MediaRepository::class);
    $path = 'tenants/'.$tenant->id->value().'/media/'.$fileName;

    Storage::disk('public')->put($path, 'fake-webp-content');

    $asset = new MediaAsset(
        id: MediaId::fromString($ids->next()),
        tenantId: $tenant->id,
        placeId: null,
        disk: 'public',
        path: $path,
        thumbnailPath: null,
        originalName: $fileName,
        mimeType: 'image/webp',
        sizeBytes: 17,
        width: 800,
        height: 600,
        altText: $altText,
        kind: MediaKind::Image,
    );

    $media->save($asset);

    return $asset;
}

function createDisguisedPhpImage(string $content = "<?php echo 'pwned'; ?>"): string
{
    $path = tempnam(sys_get_temp_dir(), 'celiacity_disguised_');
    expect($path)->toBeString();
    file_put_contents($path, $content);

    return $path;
}

beforeEach(function (): void {
    config()->set('tenancy.mode', 'path');
    config()->set('tenancy.path_prefix', 't');
    Storage::fake('public');
    Queue::fake();
    Mail::fake();
    $this->seed(DatabaseSeeder::class);
});

describe('Cross-tenant admin isolation', function (): void {
    it('denies Purullena admin access to all Macael admin URLs with 403', function (string $url): void {
        $purullenaAdmin = User::query()->where('email', DemoUsersSeeder::PURULLENA_ADMIN_EMAIL)->firstOrFail();

        $this->actingAs($purullenaAdmin)
            ->get($url)
            ->assertForbidden();
    })->with([
        '/t/macael/admin',
        '/t/macael/admin/lugares',
        '/t/macael/admin/ajustes',
        '/t/macael/admin/miembros',
    ]);

    it('returns 404 when Purullena admin targets Macael entity IDs inside Purullena admin routes and preserves Macael data', function (): void {
        $tenants = app(TenantRepository::class);
        $places = app(PlaceRepository::class);
        $categories = app(CategoryRepository::class);
        $media = app(MediaRepository::class);
        $comments = app(CommentRepository::class);
        $ids = app(IdGenerator::class);
        $clock = app(Clock::class);

        $macael = $tenants->findActiveBySlug(Slug::fromString('macael'));
        expect($macael)->toBeInstanceOf(Tenant::class);

        $purullenaAdmin = User::query()->where('email', DemoUsersSeeder::PURULLENA_ADMIN_EMAIL)->firstOrFail();
        $visitor = User::query()->where('email', DemoUsersSeeder::VISITOR_EMAIL)->firstOrFail();

        $macaelPlace = $places->listForTenant($macael->id)[0];
        $macaelCategory = $categories->listForTenant($macael->id)[0];
        $macaelMedia = seedMediaAssetForTenant($macael, 'macael-protected.webp', 'Imagen de Macael');

        $macaelComment = new Comment(
            id: CommentId::fromString($ids->next()),
            tenantId: $macael->id,
            placeId: $macaelPlace->id,
            userId: UserId::fromString($visitor->id),
            rating: Rating::fromInt(5),
            body: 'Comentario protegido de Macael.',
            status: ModerationStatus::Pending,
            moderatedBy: null,
            moderatedAt: null,
            createdAt: $clock->now(),
        );
        $comments->save($macaelComment);

        // Place edit, update, status change, delete
        $this->actingAs($purullenaAdmin)
            ->get('/t/purullena/admin/lugares/'.$macaelPlace->id->value().'/editar')
            ->assertNotFound();

        $this->actingAs($purullenaAdmin)
            ->put('/t/purullena/admin/lugares/'.$macaelPlace->id->value(), [
                'name' => 'Hijacked Name',
                'slug' => $macaelPlace->slug->value(),
                'summary' => 'Hijacked summary.',
                'descriptionHtml' => '<p>Hijacked</p>',
                'latitude' => 37.33,
                'longitude' => -2.30,
                'isFeatured' => false,
                'sortOrder' => 99,
            ])
            ->assertNotFound();

        $this->actingAs($purullenaAdmin)
            ->patch('/t/purullena/admin/lugares/'.$macaelPlace->id->value().'/estado', [
                'status' => PlaceStatus::Archived->value,
            ])
            ->assertNotFound();

        $this->actingAs($purullenaAdmin)
            ->delete('/t/purullena/admin/lugares/'.$macaelPlace->id->value())
            ->assertNotFound();

        // Category update, delete
        $this->actingAs($purullenaAdmin)
            ->put('/t/purullena/admin/categorias/'.$macaelCategory->id->value(), [
                'name' => 'Hijacked Category',
                'slug' => $macaelCategory->slug->value(),
                'icon' => 'ban',
                'sortOrder' => 99,
            ])
            ->assertNotFound();

        $this->actingAs($purullenaAdmin)
            ->delete('/t/purullena/admin/categorias/'.$macaelCategory->id->value())
            ->assertNotFound();

        // Media delete
        $this->actingAs($purullenaAdmin)
            ->delete('/t/purullena/admin/recursos/'.$macaelMedia->id->value())
            ->assertNotFound();

        // Comment moderate, delete
        $this->actingAs($purullenaAdmin)
            ->patch('/t/purullena/admin/comentarios/'.$macaelComment->id->value().'/moderar', [
                'status' => ModerationStatus::Rejected->value,
            ])
            ->assertNotFound();

        $this->actingAs($purullenaAdmin)
            ->delete('/t/purullena/admin/comentarios/'.$macaelComment->id->value())
            ->assertNotFound();

        // Verify all Macael records remain completely intact
        $reloadedPlace = $places->findById($macael->id, $macaelPlace->id);
        expect($reloadedPlace)->not->toBeNull()
            ->and($reloadedPlace?->name)->toBe($macaelPlace->name)
            ->and($reloadedPlace?->status)->toBe($macaelPlace->status);

        $reloadedCategory = $categories->findById($macael->id, $macaelCategory->id);
        expect($reloadedCategory)->not->toBeNull()
            ->and($reloadedCategory?->name)->toBe($macaelCategory->name);

        $reloadedMedia = $media->findById($macael->id, $macaelMedia->id);
        expect($reloadedMedia)->not->toBeNull()
            ->and(Storage::disk('public')->exists($macaelMedia->path))->toBeTrue();

        $reloadedComment = $comments->findById($macael->id, $macaelComment->id);
        expect($reloadedComment)->not->toBeNull()
            ->and($reloadedComment?->status)->toBe(ModerationStatus::Pending)
            ->and($reloadedComment?->body)->toBe('Comentario protegido de Macael.');
    });
});

describe('RBAC boundary checks', function (): void {
    it('enforces editor, member, guest, and superadmin access boundaries', function (): void {
        $editor = User::query()->where('email', DemoUsersSeeder::MACAEL_EDITOR_EMAIL)->firstOrFail();
        $visitor = User::query()->where('email', DemoUsersSeeder::VISITOR_EMAIL)->firstOrFail();
        $superAdmin = User::query()->where('email', DemoUsersSeeder::SUPER_ADMIN_EMAIL)->firstOrFail();

        // Editor: content routes 200, admin-only routes 403
        $this->withoutVite()->actingAs($editor)->get('/t/macael/admin')->assertOk();
        $this->withoutVite()->actingAs($editor)->get('/t/macael/admin/lugares')->assertOk();
        $this->actingAs($editor)->get('/t/macael/admin/ajustes')->assertForbidden();
        $this->actingAs($editor)->get('/t/macael/admin/miembros')->assertForbidden();

        // Visitor (Member): 403 on admin routes
        $this->actingAs($visitor)->get('/t/macael/admin')->assertForbidden();
        $this->actingAs($visitor)->get('/t/macael/admin/lugares')->assertForbidden();

        // Guest: 302 redirect to /login
        auth()->logout();
        $this->get('/t/macael/admin')->assertRedirect('/login');

        // SuperAdmin: can access settings on both tenants
        $this->withoutVite()->actingAs($superAdmin)->get('/t/purullena/admin/ajustes')->assertOk();
        $this->withoutVite()->actingAs($superAdmin)->get('/t/macael/admin/ajustes')->assertOk();
    });
});

describe('Public visibility, security headers, and zero PII leak', function (): void {
    it('serves seeded platform, Purullena, and Macael public pages with strict security headers', function (string $url): void {
        $response = $this->withoutVite()->get($url);

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy')
            ->assertHeader('Permissions-Policy')
            ->assertHeader('Content-Security-Policy');
    })->with([
        '/',
        '/t/purullena',
        '/t/purullena/guia',
        '/t/macael',
        '/t/macael/guia',
    ]);

    it('contains zero email, password, or remember_token keys under props.comments in Tenant/PlaceShow Inertia payload', function (string $url): void {
        $response = $this->withoutVite()
            ->get($url)
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Tenant/PlaceShow', false)
                ->has('comments')
            );

        /** @var array{props?: array{comments?: array<array-key, mixed>}} $pageData */
        $pageData = $response->viewData('page');
        $commentsProp = $pageData['props']['comments'] ?? null;

        expect($commentsProp)->toBeArray()
            ->and($commentsProp)->not->toBeEmpty();

        $forbiddenFound = findForbiddenKeysRecursively(
            $commentsProp,
            ['email', 'password', 'remember_token'],
        );

        expect($forbiddenFound)->toBe([]);
        expect($response->getContent())->not->toContain(DemoUsersSeeder::VISITOR_EMAIL);
    })->with([
        'Purullena place' => '/t/purullena/lugares/cuesta-del-negro',
        'Macael place' => '/t/macael/lugares/fuentes-de-los-leones-plaza-de-la-constitucion',
    ]);

    it('keeps a newly created Draft place hidden from Macael public detail and guide pages', function (): void {
        $macaelAdmin = User::query()->where('email', DemoUsersSeeder::MACAEL_ADMIN_EMAIL)->firstOrFail();

        $this->actingAs($macaelAdmin)
            ->post('/t/macael/admin/lugares', [
                'name' => 'Cantera Oculta Borrador',
                'slug' => 'cantera-oculta-borrador',
                'summary' => 'No visible en páginas públicas.',
                'descriptionHtml' => '<p>Solo borrador interno.</p>',
                'latitude' => 37.335,
                'longitude' => -2.301,
                'isFeatured' => false,
                'sortOrder' => 10,
            ])
            ->assertRedirect('/t/macael/admin/lugares');

        auth()->logout();

        $this->withoutVite()
            ->get('/t/macael/lugares/cantera-oculta-borrador')
            ->assertNotFound();

        $this->withoutVite()
            ->get('/t/macael/guia')
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('Tenant/Guide', false)
                ->where('places', fn ($items): bool => ! collect($items)->contains(
                    static fn (array $item): bool => $item['slug'] === 'cantera-oculta-borrador',
                ))
            );
    });
});

describe('Removed legacy Artisan routes', function (): void {
    it('returns 404 for removed legacy cache routes', function (string $path): void {
        $this->get($path)->assertNotFound();
    })->with([
        '/clear-cache',
        '/route-cache',
        '/config-cache',
        '/view-clear',
    ]);
});

describe('Cross-tenant upload and media attachment protection', function (): void {
    it('rejects a disguised PHP image upload on Macael resources and stores zero files', function (): void {
        $macael = app(TenantRepository::class)->findActiveBySlug(Slug::fromString('macael'));
        expect($macael)->toBeInstanceOf(Tenant::class);

        $macaelAdmin = User::query()->where('email', DemoUsersSeeder::MACAEL_ADMIN_EMAIL)->firstOrFail();
        $tempPath = createDisguisedPhpImage();

        try {
            $jsonFile = new UploadedFile($tempPath, 'shell.php.jpg', 'image/jpeg', UPLOAD_ERR_OK, true);

            $this->actingAs($macaelAdmin)
                ->postJson('/t/macael/admin/recursos', [
                    'image' => $jsonFile,
                    'altText' => 'Disguised PHP',
                ])
                ->assertUnprocessable();

            $webFile = new UploadedFile($tempPath, 'shell.php.png', 'image/png', UPLOAD_ERR_OK, true);

            $this->actingAs($macaelAdmin)
                ->from('/t/macael/admin/recursos')
                ->post('/t/macael/admin/recursos', [
                    'image' => $webFile,
                    'altText' => 'Disguised PHP web',
                ])
                ->assertRedirect('/t/macael/admin/recursos')
                ->assertSessionHasErrors('domain');

            expect(Storage::disk('public')->allFiles())->toBe([])
                ->and(app(MediaRepository::class)->listForTenant($macael->id))->toBe([]);
        } finally {
            @unlink($tempPath);
        }
    });

    it('returns 404 when attempting to attach Purullena media to a Macael place', function (): void {
        $tenants = app(TenantRepository::class);
        $places = app(PlaceRepository::class);
        $media = app(MediaRepository::class);

        $purullena = $tenants->findActiveBySlug(Slug::fromString('purullena'));
        $macael = $tenants->findActiveBySlug(Slug::fromString('macael'));
        expect($purullena)->toBeInstanceOf(Tenant::class)
            ->and($macael)->toBeInstanceOf(Tenant::class);

        $purullenaAdmin = User::query()->where('email', DemoUsersSeeder::PURULLENA_ADMIN_EMAIL)->firstOrFail();
        $macaelAdmin = User::query()->where('email', DemoUsersSeeder::MACAEL_ADMIN_EMAIL)->firstOrFail();

        $purullenaMedia = seedMediaAssetForTenant($purullena, 'purullena-only.webp', 'Solo Purullena');
        $macaelPlace = $places->listForTenant($macael->id)[0];

        // Macael admin tries to attach Purullena's media to Macael's place
        $this->actingAs($macaelAdmin)
            ->patch('/t/macael/admin/recursos/'.$purullenaMedia->id->value().'/lugar', [
                'placeId' => $macaelPlace->id->value(),
                'sortOrder' => 0,
            ])
            ->assertNotFound();

        // Purullena admin tries to attach Purullena's media to Macael's place
        $this->actingAs($purullenaAdmin)
            ->patch('/t/purullena/admin/recursos/'.$purullenaMedia->id->value().'/lugar', [
                'placeId' => $macaelPlace->id->value(),
                'sortOrder' => 0,
            ])
            ->assertNotFound();

        $reloaded = $media->findById($purullena->id, $purullenaMedia->id);
        expect($reloaded)->not->toBeNull()
            ->and($reloaded?->placeId)->toBeNull();
    });
});
