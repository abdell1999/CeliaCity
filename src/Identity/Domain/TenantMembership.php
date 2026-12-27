<?php

declare(strict_types=1);

namespace CeliaCity\Identity\Domain;

use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class TenantMembership
{
    public function __construct(
        public TenantId $tenantId,
        public UserId $userId,
        public TenantRole $role,
    ) {}
}
