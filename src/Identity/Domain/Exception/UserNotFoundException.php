<?php

declare(strict_types=1);

namespace CeliaCity\Identity\Domain\Exception;

use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Domain\Exception\DomainException;

final class UserNotFoundException extends DomainException
{
    public static function forId(UserId $userId): self
    {
        return new self(sprintf('User "%s" was not found.', $userId->value()));
    }
}
