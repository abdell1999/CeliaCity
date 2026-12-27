<?php

declare(strict_types=1);

use App\Models\User;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantStatus;
use Inertia\Testing\AssertableInertia;

it('restricts superadmin tenant management to super admins only', function (): void {
    $regular = User::factory()->create(['is_super_admin' => false]);

    $this->get('/superadmin/municipios')->assertRedirect('/login');
    $this->actingAs($regular)->get('/superadmin/municipios')->assertForbidden();
    $this->actingAs($regular)->post('/superadmin/municipios', [])->assertForbidden();
});

it('allows super admin to create, update, and suspend a municipality', function (): void {
    $super = User::factory()->create(['is_super_admin' => true]);

    $this->actingAs($super)
        ->post('/superadmin/municipios', [
            'name' => 'Guadix',
            'slug' => 'guadix',
            'tagline' => 'Ciudad de las cuevas',
            'customDomain' => 'guadix.example',
            'theme' => 'patrimonio',
            'contactEmail' => 'info@guadix.example',
            'mapCenterLat' => 37.30,
            'mapCenterLng' => -3.14,
            'defaultLocale' => 'es',
        ])
        ->assertRedirect();

    $repo = app(TenantRepository::class);
    $created = $repo->findBySlug(Slug::fromString('guadix'));
    expect($created)->not->toBeNull()
        ->and($created->status)->toBe(TenantStatus::Active)
        ->and($created->customDomain)->toBe('guadix.example');

    // Duplicate slug rejected
    $this->actingAs($super)
        ->post('/superadmin/municipios', [
            'name' => 'Guadix Copy',
            'slug' => 'guadix',
            'theme' => 'atlas',
            'contactEmail' => 'info@guadix.example',
            'mapCenterLat' => 37.30,
            'mapCenterLng' => -3.14,
        ])
        ->assertSessionHasErrors('slug');

    // Suspend municipality
    $this->actingAs($super)
        ->patch("/superadmin/municipios/{$created->id->value()}", [
            'name' => 'Guadix',
            'tagline' => 'Suspendida temporalmente',
            'customDomain' => 'guadix.example',
            'theme' => 'atlas',
            'status' => 'suspended',
        ])
        ->assertRedirect();

    $updated = $repo->findById($created->id);
    expect($updated?->status)->toBe(TenantStatus::Suspended)
        ->and($repo->findActiveBySlug(Slug::fromString('guadix')))->toBeNull();

    // Suspended tenant still visible in SuperAdmin panel
    $this->actingAs($super)
        ->get('/superadmin/municipios')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->component('SuperAdmin/Tenants/Index')
            ->has('tenants'));
});
