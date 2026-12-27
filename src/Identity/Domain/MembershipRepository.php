<?php

declare(strict_types=1);

namespace CeliaCity\Identity\Domain;

use CeliaCity\Shared\Domain\ValueObject\TenantId;

interface MembershipRepository
{
    public function find(TenantId $tenantId, UserId $userId): ?TenantMembership;

    public function roleFor(TenantId $tenantId, UserId $userId): ?TenantRole;

    /**
     * @return list<MemberSummary>
     */
    public function listForTenant(TenantId $tenantId): array;

    public function save(TenantMembership $membership): void;

    public function delete(TenantId $tenantId, UserId $userId): void;
}
