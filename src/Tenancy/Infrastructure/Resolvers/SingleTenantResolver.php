<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Resolvers;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantResolutionInput;
use CeliaCity\Tenancy\Domain\TenantResolver;

final readonly class SingleTenantResolver implements TenantResolver
{
    public function __construct(
        private TenantRepository $tenants,
        private Slug $defaultSlug,
    ) {}

    public function resolve(TenantResolutionInput $input): ?Tenant
    {
        return $this->tenants->findActiveBySlug($this->defaultSlug);
    }
}
