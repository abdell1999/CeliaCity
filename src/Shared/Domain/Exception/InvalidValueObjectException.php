<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Domain\Exception;

final class InvalidValueObjectException extends DomainException
{
    public static function because(string $reason): self
    {
        return new self($reason);
    }
}
