<?php

declare(strict_types=1);

use App\Http\Middleware\SetLocaleMiddleware;
use App\Models\User;
use CeliaCity\Catalog\Application\ChangePlaceStatus;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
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
use Inertia\Testing\AssertableInertia;

it('persists practical accessibility info and serves valid localized GPX 1.1 downloads', function (): void {
    $tenantId = TenantId::fromString((string) Str::uuid7());
    app(TenantRepository::class)->save(new Tenant(
        id: $tenantId,
        slug: Slug::fromString('gpxtown'),
        customDomain: null,
        name: 'GpxTown',
        tagline: null,
        status: TenantStatus::Active,
        theme: ThemeKey::Atlas,
        settings: new TenantSettings(
            shortDescription: 'Desc',
            longDescription: 'Long',
            history: 'History',
            contactEmail: EmailAddress::fromString('info@gpxtown.example'),
            mapCenterLat: 37.33,
            mapCenterLng: -2.29,
            defaultLocale: 'es',
            enabledLocales: ['es', 'en', 'ar'],
        ),
    ));

    $admin = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($admin)
        ->post('/t/gpxtown/admin/lugares', [
            'name' => 'Cueva & Mirador',
            'slug' => 'cueva-mirador',
            'summary' => 'Vista con acceso adaptado & parking.',
            'descriptionHtml' => '<p>Detalle.</p>',
            'latitude' => 37.331234,
            'longitude' => -2.291234,
            'openingHours' => 'Lun-Dom 10:00-14:00',
            'admissionInfo' => 'Gratuita',
            'wheelchairAccessible' => true,
            'hasParking' => true,
            'hasAudioGuide' => false,
            'translations' => [
                'en' => [
                    'name' => 'Cave & Viewpoint',
                    'summary' => 'Accessible view & parking.',
                    'descriptionHtml' => '<p>Detail.</p>',
                ],
            ],
        ])
        ->assertRedirect();

    $place = app(PlaceRepository::class)->findBySlug($tenantId, Slug::fromString('cueva-mirador'));
    expect($place)->not->toBeNull();

    // Draft GPX must return 404
    $this->get('/t/gpxtown/lugares/cueva-mirador/gpx')->assertNotFound();

    app(ChangePlaceStatus::class)->execute($tenantId, PlaceId::fromString($place->id->value()), PlaceStatus::Published);

    // Public PlaceShow exposes practical info
    $this->get('/t/gpxtown/lugares/cueva-mirador')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('place.openingHours', 'Lun-Dom 10:00-14:00')
            ->where('place.admissionInfo', 'Gratuita')
            ->where('place.wheelchairAccessible', true)
            ->where('place.hasParking', true)
            ->where('place.hasAudioGuide', false));

    // GPX download returns valid XML with escaped ampersand and localized EN name
    $gpx = $this->withUnencryptedCookie(SetLocaleMiddleware::COOKIE_NAME, 'en')
        ->get('/t/gpxtown/lugares/cueva-mirador/gpx')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/gpx+xml; charset=UTF-8');

    $xml = simplexml_load_string((string) $gpx->getContent());
    expect($xml)->not->toBeFalse()
        ->and((string) $xml->wpt['lat'])->toBe('37.3312340')
        ->and((string) $xml->wpt['lon'])->toBe('-2.2912340')
        ->and((string) $xml->wpt->name)->toBe('Cave & Viewpoint');

    // Public API v1 detail exposes practical info and gpxUrl
    $this->getJson('/api/v1/tenants/gpxtown/places/cueva-mirador?locale=en')
        ->assertOk()
        ->assertJsonPath('data.openingHours', 'Lun-Dom 10:00-14:00')
        ->assertJsonPath('data.wheelchairAccessible', true)
        ->assertJsonPath('data.gpxUrl', static fn (string $url): bool => str_contains($url, '/lugares/cueva-mirador/gpx'));
});
