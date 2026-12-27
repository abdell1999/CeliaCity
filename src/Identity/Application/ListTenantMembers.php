<?php

declare(strict_types=1);

namespace CeliaCity\Identity\Application;

use CeliaCity\Identity\Domain\MembershipRepository;
use CeliaCity\Identity\Domain\MemberSummary;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class ListTenantMembers
{
    public function __construct(
        private MembershipRepository $memberships,
    ) {}

    /**
     * @return list<MemberSummary>
     */
    public function execute(TenantId $tenantId): array
    {
        return $this->memberships->listForTenant($tenantId);
    }
}
