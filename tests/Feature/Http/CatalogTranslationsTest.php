<?php

declare(strict_types=1);

use App\Http\Middleware\SetLocaleMiddleware;
use App\Models\User;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

it('persists and serves localized places and categories with fallback to default locale', function (): void {
    $tenantId = TenantId::fromString((string) Str::uuid7());
    $tenant = new Tenant(
        id: $tenantId,
        slug: Slug::fromString('veratrad'),
        customDomain: null,
        name: 'Veratrad',
        tagline: 'Guía de prueba',
        status: TenantStatus::Active,
        theme: ThemeKey::Atlas,
        settings: new TenantSettings(
            shortDescription: 'Desc',
            longDescription: 'Long',
            history: 'History',
            contactEmail: EmailAddress::fromString('info@veratrad.example'),
            mapCenterLat: 37.24,
            mapCenterLng: -1.86,
            defaultLocale: 'es',
            enabledLocales: ['es', 'en', 'ar'],
        ),
    );

    app(TenantRepository::class)->save($tenant);

    $category = app(CreateCategory::class)->execute($tenantId, new CategoryInput(
        name: 'Monumentos',
        slug: 'monumentos',
        translations: [
            'en' => ['name' => 'Monuments'],
            'ar' => ['name' => 'المعالم'],
        ],
    ));

    $place = app(CreatePlace::class)->execute($tenantId, new PlaceInput(
        name: 'Torre del Reloj',
        slug: 'torre-del-reloj',
        summary: 'Resumen en español.',
        descriptionHtml: '<p>Historia en español.</p>',
        latitude: 37.245,
        longitude: -1.865,
        categoryIds: [$category->id->value()],
        translations: [
            'en' => [
                'name' => 'Clock Tower',
                'summary' => 'Summary in English.',
                'descriptionHtml' => '<p>History in English.</p><script>alert(1)</script>',
            ],
        ],
    ));

    app(ChangePlaceStatus::class)->execute($tenantId, $place->id, PlaceStatus::Published);

    // EN returns translated place + category with sanitized HTML
    $this->withUnencryptedCookie(SetLocaleMiddleware::COOKIE_NAME, 'en')
        ->get('/t/veratrad/lugares/torre-del-reloj')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('place.name', 'Clock Tower')
            ->where('place.summary', 'Summary in English.')
            ->where('place.descriptionHtml', static fn (string $html): bool => str_contains($html, 'History in English.') && ! str_contains($html, '<script>'))
            ->where('place.categories.0.name', 'Monuments'));

    // AR translates category, falls back to base Spanish place (no AR place translation)
    $this->withUnencryptedCookie(SetLocaleMiddleware::COOKIE_NAME, 'ar')
        ->get('/t/veratrad/lugares/torre-del-reloj')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('place.name', 'Torre del Reloj')
            ->where('place.categories.0.name', 'المعالم'));

    // ES returns base content
    $this->withUnencryptedCookie(SetLocaleMiddleware::COOKIE_NAME, 'es')
        ->get('/t/veratrad/lugares/torre-del-reloj')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->where('place.name', 'Torre del Reloj')
            ->where('place.categories.0.name', 'Monumentos'));
});

it('saves tenant language settings and place translations through admin endpoints', function (): void {
    $tenantId = TenantId::fromString((string) Str::uuid7());
    $tenant = new Tenant(
        id: $tenantId,
        slug: Slug::fromString('alboxi18n'),
        customDomain: null,
        name: 'Albox',
        tagline: null,
        status: TenantStatus::Active,
        theme: ThemeKey::Patrimonio,
        settings: new TenantSettings(
            shortDescription: 'Desc',
            longDescription: 'Long',
            history: 'History',
            contactEmail: EmailAddress::fromString('info@alboxi18n.example'),
            mapCenterLat: 37.39,
            mapCenterLng: -2.15,
        ),
    );
    app(TenantRepository::class)->save($tenant);

    $admin = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($admin)
        ->put('/t/alboxi18n/admin/ajustes', [
            'name' => 'Albox',
            'tagline' => '',
            'theme' => 'patrimonio',
            'shortDescription' => 'Desc',
            'longDescription' => 'Long',
            'history' => 'History',
            'contactEmail' => 'info@alboxi18n.example',
            'mapCenterLat' => 37.39,
            'mapCenterLng' => -2.15,
            'mapZoom' => 15,
            'commentModeration' => true,
            'defaultLocale' => 'en',
            'enabledLocales' => ['es', 'en'],
        ])
        ->assertRedirect();

    $reloaded = app(TenantRepository::class)->findById($tenantId);
    expect($reloaded?->settings->defaultLocale)->toBe('en')
        ->and($reloaded?->settings->enabledLocales)->toBe(['es', 'en']);

    $this->actingAs($admin)
        ->post('/t/alboxi18n/admin/lugares', [
            'name' => 'Marble Fountain',
            'slug' => 'marble-fountain',
            'summary' => 'Main square fountain.',
            'descriptionHtml' => '<p>Built in marble.</p>',
            'latitude' => 37.39,
            'longitude' => -2.15,
            'translations' => [
                'es' => [
                    'name' => 'Fuente de Mármol',
                    'summary' => 'Fuente de la plaza mayor.',
                    'descriptionHtml' => '<p>Construida en mármol.</p>',
                ],
                'ar' => [
                    'name' => '',
                    'summary' => '',
                    'descriptionHtml' => '',
                ],
            ],
        ])
        ->assertRedirect();

    $savedRow = DB::table('place_translations')->where('locale', 'es')->first();
    expect($savedRow)->not->toBeNull()
        ->and($savedRow->name)->toBe('Fuente de Mármol');
    expect(DB::table('place_translations')->where('locale', 'ar')->count())->toBe(0);
});
