<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Context;

use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Exception\TenantNotFoundException;
use CeliaCity\Tenancy\Domain\Tenant;

final class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function clear(): void
    {
        $this->tenant = null;
    }

    public function current(): ?Tenant
    {
        return $this->tenant;
    }

    public function require(): Tenant
    {
        return $this->tenant ?? throw TenantNotFoundException::missingContext();
    }

    public function id(): ?TenantId
    {
        return $this->tenant?->id;
    }

    public function requireId(): TenantId
    {
        return $this->require()->id;
    }
}
