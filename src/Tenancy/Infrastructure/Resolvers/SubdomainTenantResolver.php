<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Resolvers;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantResolutionInput;
use CeliaCity\Tenancy\Domain\TenantResolver;

final readonly class SubdomainTenantResolver implements TenantResolver
{
    /** @param list<string> $reservedSubdomains */
    public function __construct(
        private TenantRepository $tenants,
        private string $baseDomain,
        private array $reservedSubdomains = ['www', 'app', 'admin', 'api', 'assets', 'cdn', 'mail'],
    ) {}

    public function resolve(TenantResolutionInput $input): ?Tenant
    {
        $host = strtolower(trim($input->host));

        $byCustomDomain = $this->tenants->findActiveByCustomDomain($host);
        if ($byCustomDomain !== null) {
            return $byCustomDomain;
        }

        $suffix = '.'.strtolower(trim($this->baseDomain));
        if (! str_ends_with($host, $suffix)) {
            return null;
        }

        $subdomain = substr($host, 0, -strlen($suffix));
        if ($subdomain === '' || str_contains($subdomain, '.') || in_array($subdomain, $this->reservedSubdomains, true)) {
            return null;
        }

        try {
            $slug = Slug::fromString($subdomain);
        } catch (InvalidValueObjectException) {
            return null;
        }

        return $this->tenants->findActiveBySlug($slug);
    }
}
