<?php

declare(strict_types=1);

namespace CeliaCity\Identity\Infrastructure\Persistence\Eloquent;

use CeliaCity\Identity\Domain\MembershipRepository;
use CeliaCity\Identity\Domain\MemberSummary;
use CeliaCity\Identity\Domain\TenantMembership;
use CeliaCity\Identity\Domain\TenantRole;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use Illuminate\Support\Carbon;
use RuntimeException;

final class EloquentMembershipRepository implements MembershipRepository
{
    public function find(TenantId $tenantId, UserId $userId): ?TenantMembership
    {
        $model = TenantMembershipModel::query()
            ->where('tenant_id', $tenantId->value())
            ->where('user_id', $userId->value())
            ->first();

        if (! $model instanceof TenantMembershipModel) {
            return null;
        }

        return new TenantMembership(
            tenantId: TenantId::fromString($model->tenant_id),
            userId: UserId::fromString($model->user_id),
            role: $model->role,
        );
    }

    public function roleFor(TenantId $tenantId, UserId $userId): ?TenantRole
    {
        $role = TenantMembershipModel::query()
            ->where('tenant_id', $tenantId->value())
            ->where('user_id', $userId->value())
            ->toBase()
            ->value('role');

        return is_string($role) ? TenantRole::from($role) : null;
    }

    /**
     * @return list<MemberSummary>
     */
    public function listForTenant(TenantId $tenantId): array
    {
        $rows = TenantMembershipModel::query()
            ->join('users', 'users.id', '=', 'tenant_memberships.user_id')
            ->where('tenant_memberships.tenant_id', $tenantId->value())
            ->orderBy('users.name')
            ->orderBy('users.id')
            ->select([
                'users.id as user_id',
                'users.name as user_name',
                'users.email as user_email',
                'users.avatar_path as user_avatar_path',
                'tenant_memberships.role as role',
            ])
            ->toBase()
            ->get();

        $members = [];
        foreach ($rows as $row) {
            $userId = $row->user_id ?? null;
            $name = $row->user_name ?? null;
            $email = $row->user_email ?? null;
            $avatarPath = $row->user_avatar_path ?? null;
            $role = $row->role ?? null;

            if (
                ! is_string($userId)
                || ! is_string($name)
                || ! is_string($email)
                || ($avatarPath !== null && ! is_string($avatarPath))
                || ! is_string($role)
            ) {
                throw new RuntimeException('Unexpected row structure while listing tenant members.');
            }

            $members[] = new MemberSummary(
                userId: UserId::fromString($userId),
                name: $name,
                email: EmailAddress::fromString($email),
                avatarPath: $avatarPath,
                role: TenantRole::from($role),
            );
        }

        return $members;
    }

    public function save(TenantMembership $membership): void
    {
        $now = Carbon::now();

        TenantMembershipModel::query()->upsert(
            [[
                'tenant_id' => $membership->tenantId->value(),
                'user_id' => $membership->userId->value(),
                'role' => $membership->role->value,
                'created_at' => $now,
                'updated_at' => $now,
            ]],
            uniqueBy: ['tenant_id', 'user_id'],
            update: ['role', 'updated_at'],
        );
    }

    public function delete(TenantId $tenantId, UserId $userId): void
    {
        TenantMembershipModel::query()
            ->where('tenant_id', $tenantId->value())
            ->where('user_id', $userId->value())
            ->delete();
    }
}
