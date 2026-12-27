<?php

declare(strict_types=1);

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
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

describe('TenantRole capabilities', function (): void {
    it('enforces the role capability matrix accurately', function (
        TenantRole $role,
        string $expectedValue,
        bool $canManageContent,
        bool $canManageTenant,
        bool $canModerateComments,
    ): void {
        expect($role->value)->toBe($expectedValue)
            ->and($role->canManageContent())->toBe($canManageContent)
            ->and($role->canManageTenant())->toBe($canManageTenant)
            ->and($role->canModerateComments())->toBe($canModerateComments);
    })->with([
        'tenant_admin' => [TenantRole::TenantAdmin, 'tenant_admin', true, true, true],
        'editor' => [TenantRole::Editor, 'editor', true, false, true],
        'member' => [TenantRole::Member, 'member', false, false, false],
    ]);
});

describe('AssignTenantMemberRole', function (): void {
    it('saves membership when the user exists', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $userId = UserId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0010');

        $users = Mockery::mock(UserLookup::class);
        $users->shouldReceive('exists')
            ->once()
            ->with(Mockery::on(fn (UserId $id): bool => $id->equals($userId)))
            ->andReturnTrue();

        $memberships = Mockery::mock(MembershipRepository::class);
        $memberships->shouldReceive('save')
            ->once()
            ->with(Mockery::on(fn (TenantMembership $m): bool => $m->tenantId->equals($tenantId)
                && $m->userId->equals($userId)
                && $m->role === TenantRole::Editor));

        $useCase = new AssignTenantMemberRole($memberships, $users);
        $result = $useCase->execute($tenantId, $userId, TenantRole::Editor);

        expect($result->tenantId->equals($tenantId))->toBeTrue()
            ->and($result->userId->equals($userId))->toBeTrue()
            ->and($result->role)->toBe(TenantRole::Editor);
    });

    it('throws UserNotFoundException without saving when user does not exist', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $userId = UserId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0099');

        $users = Mockery::mock(UserLookup::class);
        $users->shouldReceive('exists')
            ->once()
            ->with(Mockery::on(fn (UserId $id): bool => $id->equals($userId)))
            ->andReturnFalse();

        $memberships = Mockery::mock(MembershipRepository::class);
        $memberships->shouldNotReceive('save');

        $useCase = new AssignTenantMemberRole($memberships, $users);

        expect(fn () => $useCase->execute($tenantId, $userId, TenantRole::Member))
            ->toThrow(UserNotFoundException::class);
    });
});

describe('RemoveTenantMember', function (): void {
    it('deletes membership when it exists', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $userId = UserId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0010');
        $existing = new TenantMembership($tenantId, $userId, TenantRole::Member);

        $memberships = Mockery::mock(MembershipRepository::class);
        $memberships->shouldReceive('find')
            ->once()
            ->with(
                Mockery::on(fn (TenantId $id): bool => $id->equals($tenantId)),
                Mockery::on(fn (UserId $id): bool => $id->equals($userId)),
            )
            ->andReturn($existing);
        $memberships->shouldReceive('delete')
            ->once()
            ->with(
                Mockery::on(fn (TenantId $id): bool => $id->equals($tenantId)),
                Mockery::on(fn (UserId $id): bool => $id->equals($userId)),
            );

        $useCase = new RemoveTenantMember($memberships);
        $useCase->execute($tenantId, $userId);
    });

    it('throws MembershipNotFoundException without deleting when membership is missing', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $userId = UserId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0099');

        $memberships = Mockery::mock(MembershipRepository::class);
        $memberships->shouldReceive('find')
            ->once()
            ->andReturnNull();
        $memberships->shouldNotReceive('delete');

        $useCase = new RemoveTenantMember($memberships);

        expect(fn () => $useCase->execute($tenantId, $userId))
            ->toThrow(MembershipNotFoundException::class);
    });
});

describe('ListTenantMembers', function (): void {
    it('returns member summaries for the requested tenant', function (): void {
        $tenantId = TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0001');
        $expected = [
            new MemberSummary(
                userId: UserId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0010'),
                name: 'Ana García',
                email: EmailAddress::fromString('ana@macael.example'),
                avatarPath: 'avatars/ana.webp',
                role: TenantRole::TenantAdmin,
            ),
            new MemberSummary(
                userId: UserId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0011'),
                name: 'Luis López',
                email: EmailAddress::fromString('luis@macael.example'),
                avatarPath: null,
                role: TenantRole::Editor,
            ),
        ];

        $memberships = Mockery::mock(MembershipRepository::class);
        $memberships->shouldReceive('listForTenant')
            ->once()
            ->with(Mockery::on(fn (TenantId $id): bool => $id->equals($tenantId)))
            ->andReturn($expected);

        $useCase = new ListTenantMembers($memberships);

        expect($useCase->execute($tenantId))->toBe($expected);
    });
});
