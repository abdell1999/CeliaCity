<?php

declare(strict_types=1);

namespace CeliaCity\Identity\Application;

use CeliaCity\Identity\Domain\Exception\MembershipNotFoundException;
use CeliaCity\Identity\Domain\MembershipRepository;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class RemoveTenantMember
{
    public function __construct(
        private MembershipRepository $memberships,
    ) {}

    public function execute(TenantId $tenantId, UserId $userId): void
    {
        if ($this->memberships->find($tenantId, $userId) === null) {
            throw MembershipNotFoundException::forTenantAndUser($tenantId, $userId);
        }

        $this->memberships->delete($tenantId, $userId);
    }
}
