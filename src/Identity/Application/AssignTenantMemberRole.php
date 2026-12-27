<?php

declare(strict_types=1);

namespace CeliaCity\Identity\Application;

use CeliaCity\Identity\Domain\Exception\UserNotFoundException;
use CeliaCity\Identity\Domain\MembershipRepository;
use CeliaCity\Identity\Domain\TenantMembership;
use CeliaCity\Identity\Domain\TenantRole;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Identity\Domain\UserLookup;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class AssignTenantMemberRole
{
    public function __construct(
        private MembershipRepository $memberships,
        private UserLookup $users,
    ) {}

    public function execute(TenantId $tenantId, UserId $userId, TenantRole $role): TenantMembership
    {
        if (! $this->users->exists($userId)) {
            throw UserNotFoundException::forId($userId);
        }

        $membership = new TenantMembership(
            tenantId: $tenantId,
            userId: $userId,
            role: $role,
        );

        $this->memberships->save($membership);

        return $membership;
    }
}
