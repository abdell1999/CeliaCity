<?php

declare(strict_types=1);

namespace App\Providers;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantResolver;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\EloquentTenantRepository;
use CeliaCity\Tenancy\Infrastructure\Resolvers\PathTenantResolver;
use CeliaCity\Tenancy\Infrastructure\Resolvers\SingleTenantResolver;
use CeliaCity\Tenancy\Infrastructure\Resolvers\SubdomainTenantResolver;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->bind(TenantRepository::class, EloquentTenantRepository::class);

        $this->app->bind(TenantResolver::class, function (Application $app): TenantResolver {
            $tenants = $app->make(TenantRepository::class);
            $mode = $this->stringConfig('tenancy.mode', 'path');

            return match ($mode) {
                'subdomain' => new SubdomainTenantResolver(
                    tenants: $tenants,
                    baseDomain: $this->stringConfig('tenancy.base_domain', 'celiacity.localhost'),
                    reservedSubdomains: $this->stringListConfig(
                        'tenancy.reserved_subdomains',
                        ['www', 'app', 'admin', 'api', 'assets', 'cdn', 'mail'],
                    ),
                ),
                'single' => new SingleTenantResolver(
                    tenants: $tenants,
                    defaultSlug: Slug::fromString($this->stringConfig('tenancy.default_slug', 'purullena')),
                ),
                default => new PathTenantResolver(
                    tenants: $tenants,
                    prefix: $this->stringConfig('tenancy.path_prefix', 't'),
                ),
            };
        });
    }

    private function stringConfig(string $key, string $default): string
    {
        $value = config($key, $default);

        return is_string($value) && $value !== '' ? $value : $default;
    }

    /**
     * @param  list<string>  $default
     * @return list<string>
     */
    private function stringListConfig(string $key, array $default): array
    {
        $value = config($key, $default);

        if (! is_array($value)) {
            return $default;
        }

        $items = [];
        foreach ($value as $item) {
            if (is_string($item)) {
                $items[] = $item;
            }
        }

        return $items;
    }
}
