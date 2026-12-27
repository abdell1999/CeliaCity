<?php

declare(strict_types=1);

use CeliaCity\Catalog\Application\CategoryInput;
use CeliaCity\Catalog\Application\ChangePlaceStatus;
use CeliaCity\Catalog\Application\CreateCategory;
use CeliaCity\Catalog\Application\CreatePlace;
use CeliaCity\Catalog\Application\PlaceInput;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;
use Illuminate\Support\Str;

function seedApiTenant(string $slug, TenantStatus $status = TenantStatus::Active): TenantId
{
    $id = TenantId::fromString((string) Str::uuid7());
    $tenant = new Tenant(
        id: $id,
        slug: Slug::fromString($slug),
        customDomain: null,
        name: ucfirst($slug),
        tagline: 'Municipal guide',
        status: $status,
        theme: ThemeKey::Atlas,
        settings: new TenantSettings(
            shortDescription: 'Short description',
            longDescription: 'Long description',
            history: 'History',
            contactEmail: EmailAddress::fromString("secret@{$slug}.example"),
            mapCenterLat: 37.33,
            mapCenterLng: -2.29,
            defaultLocale: 'es',
            enabledLocales: ['es', 'en', 'ar'],
        ),
    );

    app(TenantRepository::class)->save($tenant);

    return $id;
}

it('serves a valid OpenAPI 3.1.0 specification', function (): void {
    $this->getJson('/api/v1/openapi.json')
        ->assertOk()
        ->assertJsonPath('openapi', '3.1.0')
        ->assertJsonStructure([
            'info' => ['title', 'version'],
            'paths' => [
                '/tenants',
                '/tenants/{tenant}/categories',
                '/tenants/{tenant}/places',
                '/tenants/{tenant}/places/{slug}',
            ],
        ]);
});

it('lists only active tenants without leaking private contact emails', function (): void {
    seedApiTenant('apiactive');
    seedApiTenant('apisuspended', TenantStatus::Suspended);

    $response = $this->getJson('/api/v1/tenants')->assertOk();
    $slugs = collect($response->json('data'))->pluck('slug')->all();

    expect($slugs)->toContain('apiactive')
        ->not->toContain('apisuspended');
    expect($response->getContent())->not->toContain('secret@apiactive.example');
});

it('serves localized published places and filters while hiding drafts and cross-tenant slugs', function (): void {
    $tenantA = seedApiTenant('apivillagea');
    $tenantB = seedApiTenant('apivillageb');

    $cat = app(CreateCategory::class)->execute($tenantA, new CategoryInput(
        name: 'Miradores',
        slug: 'miradores',
        translations: ['en' => ['name' => 'Viewpoints']],
    ));

    $published = app(CreatePlace::class)->execute($tenantA, new PlaceInput(
        name: 'Mirador Sur',
        slug: 'mirador-sur',
        summary: 'Vistas del valle.',
        descriptionHtml: '<p>Detalle en español.</p>',
        latitude: 37.33,
        longitude: -2.29,
        isFeatured: true,
        categoryIds: [$cat->id->value()],
        translations: [
            'en' => [
                'name' => 'South Viewpoint',
                'summary' => 'Valley views.',
                'descriptionHtml' => '<p>Detail in English.</p>',
            ],
        ],
    ));
    app(ChangePlaceStatus::class)->execute($tenantA, $published->id, PlaceStatus::Published);

    // Draft place must never appear in API
    app(CreatePlace::class)->execute($tenantA, new PlaceInput(
        name: 'Borrador Oculto',
        slug: 'borrador-oculto',
        summary: 'No visible.',
        descriptionHtml: '<p>Secret draft.</p>',
        latitude: 37.34,
        longitude: -2.28,
    ));

    // Place in tenant B must not leak into tenant A
    $otherPlace = app(CreatePlace::class)->execute($tenantB, new PlaceInput(
        name: 'Plaza B',
        slug: 'plaza-b',
        summary: 'Otro municipio.',
        descriptionHtml: '<p>Tenant B.</p>',
        latitude: 37.35,
        longitude: -2.27,
    ));
    app(ChangePlaceStatus::class)->execute($tenantB, $otherPlace->id, PlaceStatus::Published);

    // Categories localized
    $this->getJson('/api/v1/tenants/apivillagea/categories?locale=en')
        ->assertOk()
        ->assertHeader('Content-Language', 'en')
        ->assertJsonPath('data.0.name', 'Viewpoints')
        ->assertJsonPath('meta.total', 1);

    // Places list: filtered, localized, draft excluded
    $this->getJson('/api/v1/tenants/apivillagea/places?locale=en&category=miradores&featured=1&q=valley')
        ->assertOk()
        ->assertHeader('Content-Language', 'en')
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'South Viewpoint')
        ->assertJsonPath('meta.total', 1);

    // Detail endpoint works for published, returns 404 for draft and cross-tenant
    $this->getJson('/api/v1/tenants/apivillagea/places/mirador-sur?locale=en')
        ->assertOk()
        ->assertJsonPath('data.name', 'South Viewpoint')
        ->assertJsonPath('data.categories.0.name', 'Viewpoints')
        ->assertJsonPath('data.qrUrl', static fn (string $url): bool => str_contains($url, '/lugares/mirador-sur/qr'));

    $this->getJson('/api/v1/tenants/apivillagea/places/borrador-oculto')->assertNotFound();
    $this->getJson('/api/v1/tenants/apivillagea/places/plaza-b')->assertNotFound();
    $this->getJson('/api/v1/tenants/nonexistent/places')->assertNotFound();
    $this->getJson('/api/v1/tenants/INVALID_SLUG!/places')->assertNotFound();
});
