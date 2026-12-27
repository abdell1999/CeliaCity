<?php

declare(strict_types=1);

use App\Models\User;
use CeliaCity\Identity\Application\AssignTenantMemberRole;
use CeliaCity\Identity\Application\ListTenantMembers;
use CeliaCity\Identity\Application\RemoveTenantMember;
use CeliaCity\Identity\Domain\Exception\MembershipNotFoundException;
use CeliaCity\Identity\Domain\Exception\UserNotFoundException;
use CeliaCity\Identity\Domain\MembershipRepository;
use CeliaCity\Identity\Domain\MemberSummary;
use CeliaCity\Identity\Domain\TenantMembership;
use CeliaCity\Identity\Domain\TenantRole;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Identity\Domain\UserLookup;
use CeliaCity\Identity\Infrastructure\Persistence\Eloquent\TenantMembershipModel;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;

function createIdentityTestTenant(string $id, string $slug): Tenant
{
    $tenant = new Tenant(
        id: TenantId::fromString($id),
        slug: Slug::fromString($slug),
        customDomain: null,
        name: ucfirst($slug),
        tagline: 'Portal de '.ucfirst($slug),
        status: TenantStatus::Active,
        theme: ThemeKey::Editorial,
        settings: new TenantSettings(
            shortDescription: 'Descripción breve',
            longDescription: 'Descripción larga',
            history: 'Historia municipal',
            contactEmail: EmailAddress::fromString('info@'.$slug.'.example'),
            mapCenterLat: 37.3327,
            mapCenterLng: -2.3047,
            mapZoom: 15,
            commentModeration: true,
        ),
    );

    app(TenantRepository::class)->save($tenant);

    return $tenant;
}

describe('EloquentMembershipRepository', function (): void {
    it('round-trips save (insert and role update without duplicate row), find, roleFor, and delete', function (): void {
        $repo = app(MembershipRepository::class);
        $tenant = createIdentityTestTenant('01950f4c-8d12-7b22-a3e1-1d09f34a0101', 'macael');
        $user = User::factory()->create([
            'name' => 'Marta Ruiz',
            'email' => 'marta@macael.example',
            'avatar_path' => 'avatars/marta.webp',
        ]);
        $userId = UserId::fromString($user->id);

        expect($repo->find($tenant->id, $userId))->toBeNull()
            ->and($repo->roleFor($tenant->id, $userId))->toBeNull();

        $repo->save(new TenantMembership($tenant->id, $userId, TenantRole::Member));

        $found = $repo->find($tenant->id, $userId);
        expect($found)->not->toBeNull()
            ->and($found?->tenantId->equals($tenant->id))->toBeTrue()
            ->and($found?->userId->equals($userId))->toBeTrue()
            ->and($found?->role)->toBe(TenantRole::Member)
            ->and($repo->roleFor($tenant->id, $userId))->toBe(TenantRole::Member)
            ->and(TenantMembershipModel::query()->where('tenant_id', $tenant->id->value())->count())->toBe(1);

        // Role update must not create a duplicate row.
        $repo->save(new TenantMembership($tenant->id, $userId, TenantRole::TenantAdmin));

        expect($repo->find($tenant->id, $userId)?->role)->toBe(TenantRole::TenantAdmin)
            ->and($repo->roleFor($tenant->id, $userId))->toBe(TenantRole::TenantAdmin)
            ->and(TenantMembershipModel::query()->where('tenant_id', $tenant->id->value())->count())->toBe(1);

        $repo->delete($tenant->id, $userId);

        expect($repo->find($tenant->id, $userId))->toBeNull()
            ->and($repo->roleFor($tenant->id, $userId))->toBeNull()
            ->and(TenantMembershipModel::query()->where('tenant_id', $tenant->id->value())->count())->toBe(0);
    });

    it('isolates member listings strictly per tenant and exposes only safe summary fields', function (): void {
        $repo = app(MembershipRepository::class);
        $purullena = createIdentityTestTenant('01950f4c-8d12-7b22-a3e1-1d09f34a0201', 'purullena');
        $macael = createIdentityTestTenant('01950f4c-8d12-7b22-a3e1-1d09f34a0202', 'macael');

        $purullenaAdmin = User::factory()->create([
            'name' => 'Carmen Purullena',
            'email' => 'carmen@purullena.example',
            'avatar_path' => 'avatars/carmen.webp',
        ]);
        $macaelAdmin = User::factory()->create([
            'name' => 'Alba Macael',
            'email' => 'alba@macael.example',
            'avatar_path' => 'avatars/alba.webp',
        ]);
        $macaelEditor = User::factory()->create([
            'name' => 'Diego Macael',
            'email' => 'diego@macael.example',
            'avatar_path' => null,
        ]);

        $repo->save(new TenantMembership($purullena->id, UserId::fromString($purullenaAdmin->id), TenantRole::TenantAdmin));
        $repo->save(new TenantMembership($macael->id, UserId::fromString($macaelEditor->id), TenantRole::Editor));
        $repo->save(new TenantMembership($macael->id, UserId::fromString($macaelAdmin->id), TenantRole::TenantAdmin));

        $macaelMembers = $repo->listForTenant($macael->id);
        $purullenaMembers = $repo->listForTenant($purullena->id);

        expect($macaelMembers)->toHaveCount(2)
            ->and(array_map(fn (MemberSummary $m): string => $m->email->value(), $macaelMembers))
            ->toBe(['alba@macael.example', 'diego@macael.example'])
            ->and($macaelMembers[0]->name)->toBe('Alba Macael')
            ->and($macaelMembers[0]->avatarPath)->toBe('avatars/alba.webp')
            ->and($macaelMembers[0]->role)->toBe(TenantRole::TenantAdmin)
            ->and($macaelMembers[1]->avatarPath)->toBeNull()
            ->and($macaelMembers[1]->role)->toBe(TenantRole::Editor);

        expect($purullenaMembers)->toHaveCount(1)
            ->and($purullenaMembers[0]->email->value())->toBe('carmen@purullena.example')
            ->and($purullenaMembers[0]->role)->toBe(TenantRole::TenantAdmin);

        // Cross-tenant lookup must not leak Purullena admin's role into Macael.
        expect($repo->find($macael->id, UserId::fromString($purullenaAdmin->id)))->toBeNull()
            ->and($repo->roleFor($macael->id, UserId::fromString($purullenaAdmin->id)))->toBeNull();

        // Deleting in Macael must never affect Purullena.
        $repo->delete($macael->id, UserId::fromString($purullenaAdmin->id));
        expect($repo->roleFor($purullena->id, UserId::fromString($purullenaAdmin->id)))->toBe(TenantRole::TenantAdmin);

        // Ensure MemberSummary never carries sensitive columns.
        $props = array_map(
            fn (ReflectionProperty $p): string => $p->getName(),
            (new ReflectionClass(MemberSummary::class))->getProperties(),
        );
        expect($props)->toBe(['userId', 'name', 'email', 'avatarPath', 'role']);
    });

    it('wires IdentityServiceProvider bindings and executes use cases end-to-end', function (): void {
        $tenant = createIdentityTestTenant('01950f4c-8d12-7b22-a3e1-1d09f34a0301', 'macael');
        $user = User::factory()->create(['name' => 'Sofía', 'email' => 'sofia@macael.example']);
        $userId = UserId::fromString($user->id);
        $missingUserId = UserId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a9999');

        expect(app(UserLookup::class)->exists($userId))->toBeTrue()
            ->and(app(UserLookup::class)->exists($missingUserId))->toBeFalse();

        $assign = app(AssignTenantMemberRole::class);
        $list = app(ListTenantMembers::class);
        $remove = app(RemoveTenantMember::class);

        expect(fn () => $assign->execute($tenant->id, $missingUserId, TenantRole::Member))
            ->toThrow(UserNotFoundException::class);

        $assign->execute($tenant->id, $userId, TenantRole::Editor);
        expect($list->execute($tenant->id))->toHaveCount(1);

        $remove->execute($tenant->id, $userId);
        expect($list->execute($tenant->id))->toBe([]);

        expect(fn () => $remove->execute($tenant->id, $userId))
            ->toThrow(MembershipNotFoundException::class);
    });
});
