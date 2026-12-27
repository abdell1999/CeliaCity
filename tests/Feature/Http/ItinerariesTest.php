<?php

declare(strict_types=1);

use App\Models\User;
use CeliaCity\Catalog\Application\ChangePlaceStatus;
use CeliaCity\Catalog\Application\CreatePlace;
use CeliaCity\Catalog\Application\PlaceInput;
use CeliaCity\Catalog\Domain\ItineraryRepository;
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

function makeRouteTenant(string $slug): TenantId
{
    $id = TenantId::fromString((string) Str::uuid7());
    app(TenantRepository::class)->save(new Tenant(
        id: $id,
        slug: Slug::fromString($slug),
        customDomain: null,
        name: ucfirst($slug),
        tagline: null,
        status: TenantStatus::Active,
        theme: ThemeKey::Atlas,
        settings: new TenantSettings(
            shortDescription: 'Desc',
            longDescription: 'Long',
            history: 'History',
            contactEmail: EmailAddress::fromString("info@{$slug}.example"),
            mapCenterLat: 37.33,
            mapCenterLng: -2.29,
        ),
    ));

    return $id;
}

it('manages ordered itineraries via admin and exports valid GPX 1.1 routes', function (): void {
    $tenantA = makeRouteTenant('routea');
    $tenantB = makeRouteTenant('routeb');

    $p1 = app(CreatePlace::class)->execute($tenantA, new PlaceInput(
        name: 'Parada Uno',
        slug: 'parada-uno',
        summary: 'Primera parada.',
        descriptionHtml: '<p>1</p>',
        latitude: 37.331,
        longitude: -2.291,
    ));
    $p2 = app(CreatePlace::class)->execute($tenantA, new PlaceInput(
        name: 'Parada Dos',
        slug: 'parada-dos',
        summary: 'Segunda parada.',
        descriptionHtml: '<p>2</p>',
        latitude: 37.335,
        longitude: -2.295,
    ));
    $foreign = app(CreatePlace::class)->execute($tenantB, new PlaceInput(
        name: 'Ajena',
        slug: 'ajena',
        summary: 'Otro municipio.',
        descriptionHtml: '<p>X</p>',
        latitude: 37.40,
        longitude: -2.30,
    ));

    app(ChangePlaceStatus::class)->execute($tenantA, $p1->id, PlaceStatus::Published);
    app(ChangePlaceStatus::class)->execute($tenantA, $p2->id, PlaceStatus::Published);

    $admin = User::factory()->create(['is_super_admin' => true]);

    // Cross-tenant stop must be rejected with 404
    $this->actingAs($admin)
        ->post('/t/routea/admin/rutas', [
            'name' => 'Ruta Invalida',
            'summary' => 'No debe guardarse.',
            'difficulty' => 'easy',
            'durationMinutes' => 30,
            'distanceKm' => 1.0,
            'isPublished' => true,
            'placeIds' => [$foreign->id->value()],
        ])
        ->assertNotFound();

    // Save ordered stops: p2 FIRST, then p1
    $this->actingAs($admin)
        ->post('/t/routea/admin/rutas', [
            'name' => 'Ruta del Valle',
            'slug' => 'ruta-del-valle',
            'summary' => 'Un paseo circular.',
            'difficulty' => 'moderate',
            'durationMinutes' => 90,
            'distanceKm' => 3.5,
            'isPublished' => true,
            'placeIds' => [$p2->id->value(), $p1->id->value()],
        ])
        ->assertRedirect();

    $this->get('/t/routea/rutas')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Tenant/Itineraries')
            ->where('itineraries.0.name', 'Ruta del Valle')
            ->where('itineraries.0.stopCount', 2));

    $this->get('/t/routea/rutas/ruta-del-valle')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Tenant/ItineraryShow')
            ->where('itinerary.stops.0.slug', 'parada-dos')
            ->where('itinerary.stops.1.slug', 'parada-uno'));

    $gpx = $this->get('/t/routea/rutas/ruta-del-valle/gpx')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/gpx+xml; charset=UTF-8');

    $xml = simplexml_load_string((string) $gpx->getContent());
    expect($xml)->not->toBeFalse()
        ->and((string) $xml->rte->rtept[0]->name)->toBe('Parada Dos')
        ->and((string) $xml->rte->rtept[1]->name)->toBe('Parada Uno');

    // Draft itinerary stays hidden publicly
    $saved = app(ItineraryRepository::class)->findBySlug($tenantA, Slug::fromString('ruta-del-valle'));
    expect($saved)->not->toBeNull();

    $this->actingAs($admin)
        ->put("/t/routea/admin/rutas/{$saved->id->value()}", [
            'name' => 'Ruta del Valle',
            'slug' => 'ruta-del-valle',
            'summary' => 'Un paseo circular.',
            'difficulty' => 'moderate',
            'durationMinutes' => 90,
            'distanceKm' => 3.5,
            'isPublished' => false,
            'placeIds' => [$p1->id->value()],
        ])
        ->assertRedirect();

    $this->get('/t/routea/rutas/ruta-del-valle')->assertNotFound();
    $this->get('/t/routea/rutas/ruta-del-valle/gpx')->assertNotFound();
});
