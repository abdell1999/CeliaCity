<?php

declare(strict_types=1);

use App\Models\User;
use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\Exception\CategoryNotFoundException;
use CeliaCity\Catalog\Domain\Exception\DuplicateSlugException;
use CeliaCity\Catalog\Domain\Exception\InvalidPlaceTransitionException;
use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Community\Domain\CommentId;
use CeliaCity\Community\Domain\Exception\CommentNotFoundException;
use CeliaCity\Community\Domain\Exception\UnauthorizedCommentActionException;
use CeliaCity\Identity\Domain\Exception\MembershipNotFoundException;
use CeliaCity\Identity\Domain\Exception\UserNotFoundException;
use CeliaCity\Identity\Domain\MembershipRepository;
use CeliaCity\Identity\Domain\TenantMembership;
use CeliaCity\Identity\Domain\TenantRole;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Media\Domain\Exception\MediaNotFoundException;
use CeliaCity\Media\Domain\MediaId;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Exception\TenantNotFoundException;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

function makeHttpTestTenant(
    string $id = '01950f4c-8d12-7b22-a3e1-1d09f34a1001',
    string $slug = 'purullena',
): Tenant {
    return new Tenant(
        id: TenantId::fromString($id),
        slug: Slug::fromString($slug),
        customDomain: null,
        name: ucfirst($slug),
        tagline: 'Guía de '.ucfirst($slug),
        status: TenantStatus::Active,
        theme: ThemeKey::Editorial,
        settings: new TenantSettings(
            shortDescription: 'Descripción breve de '.$slug,
            longDescription: 'Descripción larga de '.$slug,
            history: 'Historia de '.$slug,
            contactEmail: EmailAddress::fromString('info@'.$slug.'.example'),
            mapCenterLat: 37.3327,
            mapCenterLng: -2.3047,
            mapZoom: 15,
            commentModeration: true,
            seoTitle: 'Turismo '.ucfirst($slug),
            seoDescription: 'Portal oficial de '.ucfirst($slug),
            ownerName: 'Ayuntamiento de '.ucfirst($slug),
            logoPath: 'tenants/'.$slug.'/logo.png',
            faviconPath: null,
            coverPath: 'tenants/'.$slug.'/cover.webp',
            secondaryCoverPath: null,
            featuredPlaceIds: ['place-1'],
        ),
    );
}

describe('Security headers', function (): void {
    it('sets strict security headers and CSP with configured tile origin on /', function (): void {
        config()->set('map.tile_url', 'https://tiles.example.org/osm/{z}/{x}/{y}.png');

        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        expect($csp)
            ->toContain("default-src 'self'")
            ->toContain("img-src 'self' data: blob: https://tiles.example.org")
            ->toContain("font-src 'self' data:")
            ->toContain("style-src 'self' 'unsafe-inline'")
            ->toContain("script-src 'self'")
            ->toContain("connect-src 'self'")
            ->toContain("frame-ancestors 'none'")
            ->toContain("base-uri 'self'")
            ->toContain("form-action 'self'")
            ->not->toContain('localhost:5173');
    });

    it('allows Vite dev server origins in local environment', function (): void {
        $originalEnv = app()->environment();
        app()->detectEnvironment(static fn (): string => 'local');

        try {
            config()->set('map.tile_url', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png');

            $csp = (string) $this->get('/')->headers->get('Content-Security-Policy');

            expect($csp)
                ->toContain('https://tile.openstreetmap.org')
                ->toContain('http://localhost:5173')
                ->toContain('ws://localhost:5173')
                ->toContain('http://127.0.0.1:5173')
                ->toContain('ws://127.0.0.1:5173')
                ->toContain("script-src 'self' 'unsafe-inline'");
        } finally {
            app()->detectEnvironment(static fn (): string => $originalEnv);
        }
    });
});

describe('Domain exception mapping', function (): void {
    it('maps not-found domain exceptions to HTTP 404', function (Closure $factory): void {
        Route::middleware('web')->get('/_test/not-found', static fn (): never => throw $factory());

        $this->getJson('/_test/not-found')->assertNotFound();
    })->with([
        'TenantNotFoundException' => [static fn () => TenantNotFoundException::forSlug('missing')],
        'CategoryNotFoundException' => [static fn () => CategoryNotFoundException::forId(CategoryId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2001'))],
        'PlaceNotFoundException' => [static fn () => PlaceNotFoundException::forId(PlaceId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2002'))],
        'MediaNotFoundException' => [static fn () => MediaNotFoundException::forId(MediaId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2003'))],
        'CommentNotFoundException' => [static fn () => CommentNotFoundException::forId(CommentId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2004'))],
        'UserNotFoundException' => [static fn () => UserNotFoundException::forId(UserId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2005'))],
        'MembershipNotFoundException' => [static fn () => MembershipNotFoundException::forTenantAndUser(
            TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2006'),
            UserId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2007'),
        )],
    ]);

    it('maps UnauthorizedCommentActionException to HTTP 403', function (): void {
        Route::middleware('web')->get(
            '/_test/forbidden',
            static fn (): never => throw UnauthorizedCommentActionException::forDelete(
                CommentId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a2010'),
            ),
        );

        $this->getJson('/_test/forbidden')->assertForbidden();
    });

    it('maps validation domain exceptions to 422 JSON for API requests and redirect with errors for web requests', function (Closure $factory): void {
        Route::middleware('web')->post('/_test/domain-error', static fn (): never => throw $factory());

        $this->postJson('/_test/domain-error', ['name' => 'Test'])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['domain']]);

        $this->from('/')->post('/_test/domain-error', ['name' => 'Test'])
            ->assertRedirect('/')
            ->assertSessionHasErrors('domain')
            ->assertSessionHasInput('name', 'Test');
    })->with([
        'InvalidValueObjectException' => [static fn () => InvalidValueObjectException::because('Invalid input.')],
        'DuplicateSlugException' => [static fn () => DuplicateSlugException::forPlace(Slug::fromString('mirador'))],
        'InvalidPlaceTransitionException' => [static fn () => InvalidPlaceTransitionException::fromTo(PlaceStatus::Draft, PlaceStatus::Archived)],
    ]);
});

describe('HandleInertiaRequests shared props', function (): void {
    it('shares safe auth, tenant, mapConfig, flash, and tenancyMode props', function (): void {
        config()->set('tenancy.mode', 'path');
        config()->set('tenancy.path_prefix', 't');
        config()->set('map.tile_url', 'https://tiles.example.org/{z}/{x}/{y}.png');
        config()->set('map.tile_attribution', 'Example Attribution');

        $tenant = makeHttpTestTenant();
        app(TenantRepository::class)->save($tenant);

        $user = User::factory()->create([
            'name' => 'Ana García',
            'email' => 'ana@example.com',
            'avatar_path' => 'avatars/ana.webp',
        ]);

        app(MembershipRepository::class)->save(new TenantMembership(
            tenantId: $tenant->id,
            userId: UserId::fromString($user->id),
            role: TenantRole::Editor,
        ));

        Route::middleware(['web', 'tenant:required'])
            ->get('/t/{tenant}/inertia-probe', static fn () => Inertia::render('Welcome'));

        $response = $this->actingAs($user)
            ->withSession(['success' => 'Guardado', 'error' => null])
            ->get('/t/purullena/inertia-probe');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('tenancyMode', 'path')
            ->where('tenant.id', $tenant->id->value())
            ->where('tenant.slug', 'purullena')
            ->where('tenant.name', 'Purullena')
            ->where('tenant.theme', 'editorial')
            ->where('tenant.settings.contactEmail', 'info@purullena.example')
            ->where('tenant.settings.featuredPlaceIds', ['place-1'])
            ->where('auth.user.id', $user->id)
            ->where('auth.user.name', 'Ana García')
            ->where('auth.user.email', 'ana@example.com')
            ->where('auth.user.avatarPath', 'avatars/ana.webp')
            ->where('auth.user.isSuperAdmin', false)
            ->where('auth.user.tenantRole', 'editor')
            ->missing('auth.user.password')
            ->missing('auth.user.remember_token')
            ->where('flash.success', 'Guardado')
            ->where('flash.error', null)
            ->where('mapConfig.tileUrl', 'https://tiles.example.org/{z}/{x}/{y}.png')
            ->where('mapConfig.tileAttribution', 'Example Attribution')
        );
    });

    it('shares null tenant and null auth user outside tenant context', function (): void {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tenant', null)
                ->where('auth.user', null)
                ->has('tenancyMode')
                ->has('flash.success')
                ->has('flash.error')
                ->has('mapConfig.tileUrl')
                ->has('mapConfig.tileAttribution')
            );
    });
});

describe('Legacy cache routes', function (): void {
    it('returns 404 for removed legacy cache routes', function (string $path): void {
        $this->get($path)->assertNotFound();
    })->with([
        '/clear-cache',
        '/route-cache',
        '/config-cache',
        '/view-clear',
    ]);
});

describe('ResolveTenantMiddleware URL defaults', function (): void {
    it('sets tenant URL default during request and restores previous defaults in finally', function (): void {
        config()->set('tenancy.mode', 'path');
        config()->set('tenancy.path_prefix', 't');

        $tenant = makeHttpTestTenant('01950f4c-8d12-7b22-a3e1-1d09f34a1099', 'macael');
        app(TenantRepository::class)->save($tenant);

        Route::middleware(['web', 'tenant:required'])
            ->get('/t/{tenant}/url-default-probe', static function () {
                return response()->json([
                    'generated' => route('tenant.url-probe', absolute: false),
                ]);
            })->name('tenant.url-probe');

        Route::middleware(['web', 'tenant:required'])
            ->get('/t/{tenant}/url-default-boom', static fn (): never => throw new RuntimeException('url boom'));

        Route::getRoutes()->refreshNameLookups();

        $this->get('/t/macael/url-default-probe')
            ->assertOk()
            ->assertExactJson(['generated' => '/t/macael/url-default-probe']);

        expect(URL::getDefaultParameters())->toBe([]);

        URL::defaults(['locale' => 'es', 'tenant' => 'previous']);

        $this->withoutExceptionHandling();
        expect(fn () => $this->get('/t/macael/url-default-boom'))
            ->toThrow(RuntimeException::class, 'url boom');

        expect(URL::getDefaultParameters())->toBe(['locale' => 'es', 'tenant' => 'previous']);
    });
});

describe('Named rate limiters', function (): void {
    it('registers all named rate limiters', function (string $name): void {
        expect(RateLimiter::limiter($name))->not->toBeNull();
    })->with([
        'login',
        'register',
        'comments',
        'contact',
        'uploads',
    ]);
});
