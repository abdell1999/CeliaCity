<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Resolvers;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantResolutionInput;
use CeliaCity\Tenancy\Domain\TenantResolver;

final readonly class PathTenantResolver implements TenantResolver
{
    public function __construct(
        private TenantRepository $tenants,
        private string $prefix = 't',
    ) {}

    public function resolve(TenantResolutionInput $input): ?Tenant
    {
        $segments = array_values(array_filter(
            explode('/', trim($input->path, '/')),
            static fn (string $segment): bool => $segment !== '',
        ));

        if (count($segments) < 2 || $segments[0] !== $this->prefix) {
            return null;
        }

        try {
            $slug = Slug::fromString($segments[1]);
        } catch (InvalidValueObjectException) {
            return null;
        }

        return $this->tenants->findActiveBySlug($slug);
    }
}
