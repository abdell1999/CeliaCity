<?php

declare(strict_types=1);

use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use CeliaCity\Tenancy\Infrastructure\Http\Middleware\ResolveTenantMiddleware;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

function makeFeatureTenant(
    string $id,
    string $slug,
    TenantStatus $status = TenantStatus::Active,
    ?string $customDomain = null,
    ThemeKey $theme = ThemeKey::Editorial,
): Tenant {
    return new Tenant(
        id: TenantId::fromString($id),
        slug: Slug::fromString($slug),
        customDomain: $customDomain,
        name: ucfirst($slug),
        tagline: 'Guía de '.ucfirst($slug),
        status: $status,
        theme: $theme,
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
            featuredPlaceIds: ['place-1', 'place-2'],
        ),
    );
}

describe('ResolveTenantMiddleware (path mode)', function (): void {
    beforeEach(function (): void {
        config()->set('tenancy.mode', 'path');
        config()->set('tenancy.path_prefix', 't');

        Route::middleware(ResolveTenantMiddleware::class.':required')
            ->get('/t/{tenant}/probe', function (TenantContext $context) {
                return response()->json([
                    'slug' => $context->require()->slug->value(),
                    'id' => $context->requireId()->value(),
                ]);
            });

        Route::middleware(ResolveTenantMiddleware::class.':required')
            ->get('/t/{tenant}/boom', function (): never {
                throw new RuntimeException('boom');
            });

        Route::middleware(ResolveTenantMiddleware::class.':optional')
            ->get('/optional-probe', function (TenantContext $context) {
                return response()->json([
                    'slug' => $context->current()?->slug->value(),
                ]);
            });
    });

    it('binds active tenant in path mode and clears TenantContext afterwards', function (): void {
        $macael = makeFeatureTenant('01950f4c-8d12-7b22-a3e1-1d09f34a0001', 'macael');
        app(TenantRepository::class)->save($macael);

        $response = $this->get('/t/macael/probe');

        $response->assertOk()
            ->assertExactJson([
                'slug' => 'macael',
                'id' => $macael->id->value(),
            ]);

        expect(app(TenantContext::class)->current())->toBeNull();
    });

    it('returns 404 when tenant does not exist or is suspended or archived', function (TenantStatus $status, string $slug): void {
        $tenant = makeFeatureTenant('01950f4c-8d12-7b22-a3e1-1d09f34a0002', $slug, $status);
        app(TenantRepository::class)->save($tenant);

        $this->get('/t/'.$slug.'/probe')->assertNotFound();
        $this->get('/t/missing/probe')->assertNotFound();

        expect(app(TenantContext::class)->current())->toBeNull();
    })->with([
        'suspended tenant' => [TenantStatus::Suspended, 'olula'],
        'archived tenant' => [TenantStatus::Archived, 'fines'],
    ]);

    it('clears TenantContext in finally even when the route handler throws', function (): void {
        $macael = makeFeatureTenant('01950f4c-8d12-7b22-a3e1-1d09f34a0003', 'macael');
        app(TenantRepository::class)->save($macael);

        $this->withoutExceptionHandling();

        expect(fn () => $this->get('/t/macael/boom'))->toThrow(RuntimeException::class, 'boom');
        expect(app(TenantContext::class)->current())->toBeNull();
    });

    it('does not leak stale TenantContext when a subsequent request resolves another tenant or null', function (): void {
        $repo = app(TenantRepository::class);
        $macael = makeFeatureTenant('01950f4c-8d12-7b22-a3e1-1d09f34a0004', 'macael');
        $purullena = makeFeatureTenant('01950f4c-8d12-7b22-a3e1-1d09f34a0005', 'purullena');
        $repo->save($macael);
        $repo->save($purullena);

        app(TenantContext::class)->set($macael);

        $this->get('/t/purullena/probe')
            ->assertOk()
            ->assertExactJson([
                'slug' => 'purullena',
                'id' => $purullena->id->value(),
            ]);

        expect(app(TenantContext::class)->current())->toBeNull();

        app(TenantContext::class)->set($macael);

        $this->get('/optional-probe')
            ->assertOk()
            ->assertExactJson(['slug' => null]);

        expect(app(TenantContext::class)->current())->toBeNull();
    });
});

describe('ResolveTenantMiddleware (subdomain mode)', function (): void {
    beforeEach(function (): void {
        config()->set('tenancy.mode', 'subdomain');
        config()->set('tenancy.base_domain', 'celiacity.es');
        config()->set('tenancy.reserved_subdomains', ['www', 'app', 'admin', 'api', 'assets', 'cdn', 'mail']);

        Route::middleware(ResolveTenantMiddleware::class.':required')
            ->get('/sub-required', function (TenantContext $context) {
                return response()->json(['slug' => $context->require()->slug->value()]);
            });

        Route::middleware(ResolveTenantMiddleware::class.':optional')
            ->get('/sub-optional', function (TenantContext $context) {
                return response()->json(['slug' => $context->current()?->slug->value()]);
            });
    });

    it('resolves active subdomain and ignores reserved www subdomain', function (): void {
        $macael = makeFeatureTenant('01950f4c-8d12-7b22-a3e1-1d09f34a0010', 'macael');
        app(TenantRepository::class)->save($macael);

        $this->get('http://macael.celiacity.es/sub-required')
            ->assertOk()
            ->assertExactJson(['slug' => 'macael']);

        expect(app(TenantContext::class)->current())->toBeNull();

        $this->get('http://www.celiacity.es/sub-required')
            ->assertNotFound();

        expect(app(TenantContext::class)->current())->toBeNull();

        $this->get('http://www.celiacity.es/sub-optional')
            ->assertOk()
            ->assertExactJson(['slug' => null]);

        expect(app(TenantContext::class)->current())->toBeNull();
    });
});

describe('EloquentTenantRepository', function (): void {
    it('round-trips save, finders, updateOrCreate, and allActive against PostgreSQL', function (): void {
        $repo = app(TenantRepository::class);

        $macael = makeFeatureTenant(
            id: '01950f4c-8d12-7b22-a3e1-1d09f34a0020',
            slug: 'macael',
            status: TenantStatus::Active,
            customDomain: 'TurismoMacael.ES',
            theme: ThemeKey::Patrimonio,
        );
        $purullena = makeFeatureTenant(
            id: '01950f4c-8d12-7b22-a3e1-1d09f34a0021',
            slug: 'purullena',
            status: TenantStatus::Active,
        );
        $suspended = makeFeatureTenant(
            id: '01950f4c-8d12-7b22-a3e1-1d09f34a0022',
            slug: 'olula',
            status: TenantStatus::Suspended,
            customDomain: 'olula.example',
        );

        $repo->save($macael);
        $repo->save($purullena);
        $repo->save($suspended);

        $foundById = $repo->findById($macael->id);
        expect($foundById)->not->toBeNull()
            ->and($foundById?->id->equals($macael->id))->toBeTrue()
            ->and($foundById?->slug->equals($macael->slug))->toBeTrue()
            ->and($foundById?->customDomain)->toBe('turismomacael.es')
            ->and($foundById?->name)->toBe('Macael')
            ->and($foundById?->tagline)->toBe('Guía de Macael')
            ->and($foundById?->status)->toBe(TenantStatus::Active)
            ->and($foundById?->theme)->toBe(ThemeKey::Patrimonio)
            ->and($foundById?->settings->toArray())->toBe($macael->settings->toArray());

        expect($repo->findActiveBySlug(Slug::fromString('macael'))?->id->equals($macael->id))->toBeTrue()
            ->and($repo->findActiveBySlug(Slug::fromString('olula')))->toBeNull()
            ->and($repo->findById($suspended->id)?->status)->toBe(TenantStatus::Suspended)
            ->and($repo->findActiveByCustomDomain('TURISMOMACAEL.ES')?->id->equals($macael->id))->toBeTrue()
            ->and($repo->findActiveByCustomDomain('olula.example'))->toBeNull()
            ->and($repo->findActiveByCustomDomain('   '))->toBeNull();

        $allActive = $repo->allActive();
        expect(array_map(fn (Tenant $t): string => $t->slug->value(), $allActive))
            ->toBe(['macael', 'purullena']);

        $updatedMacael = new Tenant(
            id: $macael->id,
            slug: $macael->slug,
            customDomain: 'turismomacael.es',
            name: 'Macael Capital del Mármol',
            tagline: 'Actualizado',
            status: TenantStatus::Archived,
            theme: ThemeKey::Atlas,
            settings: $macael->settings,
        );
        $repo->save($updatedMacael);

        expect($repo->findById($macael->id)?->name)->toBe('Macael Capital del Mármol')
            ->and($repo->findById($macael->id)?->theme)->toBe(ThemeKey::Atlas)
            ->and($repo->findActiveBySlug(Slug::fromString('macael')))->toBeNull()
            ->and(array_map(fn (Tenant $t): string => $t->slug->value(), $repo->allActive()))
            ->toBe(['purullena']);
    });
});
