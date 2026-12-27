<?php

declare(strict_types=1);

namespace CeliaCity\Identity\Domain\Exception;

use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Domain\Exception\DomainException;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final class MembershipNotFoundException extends DomainException
{
    public static function forTenantAndUser(TenantId $tenantId, UserId $userId): self
    {
        return new self(sprintf(
            'Membership for user "%s" in tenant "%s" was not found.',
            $userId->value(),
            $tenantId->value(),
        ));
    }
}
