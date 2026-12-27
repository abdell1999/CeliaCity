<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

interface TenantRepository
{
    public function findById(TenantId $id): ?Tenant;

    public function findBySlug(Slug $slug): ?Tenant;

    public function findActiveBySlug(Slug $slug): ?Tenant;

    public function findActiveByCustomDomain(string $domain): ?Tenant;

    /** @return list<Tenant> */
    public function all(): array;

    /** @return list<Tenant> */
    public function allActive(): array;

    public function save(Tenant $tenant): void;
}
