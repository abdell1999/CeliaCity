<?php

declare(strict_types=1);

use App\Models\User;
use CeliaCity\Identity\Domain\TenantRole;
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

it('records editorial audit logs and restricts access to tenant admins', function (): void {
    $tenantId = TenantId::fromString((string) Str::uuid7());
    app(TenantRepository::class)->save(new Tenant(
        id: $tenantId,
        slug: Slug::fromString('audittown'),
        customDomain: null,
        name: 'AuditTown',
        tagline: null,
        status: TenantStatus::Active,
        theme: ThemeKey::Editorial,
        settings: new TenantSettings(
            shortDescription: 'Desc',
            longDescription: 'Long',
            history: 'History',
            contactEmail: EmailAddress::fromString('info@audittown.example'),
            mapCenterLat: 37.33,
            mapCenterLng: -2.29,
        ),
    ));

    $admin = User::factory()->create(['name' => 'Ana Admin']);
    $editor = User::factory()->create(['name' => 'Luis Editor']);

    DB::table('tenant_memberships')->insert([
        [
            'tenant_id' => $tenantId->value(),
            'user_id' => $admin->id,
            'role' => TenantRole::TenantAdmin->value,
            'created_at' => now(),
            'updated_at' => now(),
        ],
        [
            'tenant_id' => $tenantId->value(),
            'user_id' => $editor->id,
            'role' => TenantRole::Editor->value,
            'created_at' => now(),
            'updated_at' => now(),
        ],
    ]);

    // Editor can create a place (recorded in audit log)
    $this->actingAs($editor)
        ->post('/t/audittown/admin/lugares', [
            'name' => 'Fuente Antigua',
            'slug' => 'fuente-antigua',
            'summary' => 'Fuente del siglo XVIII.',
            'descriptionHtml' => '<p>Historia.</p>',
            'latitude' => 37.33,
            'longitude' => -2.29,
        ])
        ->assertRedirect();

    // Editor CANNOT view audit log (admin only)
    $this->actingAs($editor)
        ->get('/t/audittown/admin/actividad')
        ->assertForbidden();

    // Admin sees the audit entry with actor name and metadata
    $this->actingAs($admin)
        ->get('/t/audittown/admin/actividad?type=place')
        ->assertOk()
        ->assertInertia(static fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Admin/Audit/Index')
            ->where('entries.0.action', 'place.created')
            ->where('entries.0.subjectLabel', 'Fuente Antigua')
            ->where('entries.0.actorName', 'Luis Editor'));
});
