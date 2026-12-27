<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain\Exception;

use CeliaCity\Shared\Domain\Exception\DomainException;

final class TenantNotFoundException extends DomainException
{
    public static function forSlug(string $slug): self
    {
        return new self(sprintf('Tenant "%s" was not found or is inactive.', $slug));
    }

    public static function missingContext(): self
    {
        return new self('No active tenant context is bound for the current operation.');
    }
}
