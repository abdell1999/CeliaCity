<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

interface CategoryRepository
{
    public function findById(TenantId $tenantId, CategoryId $id): ?Category;

    public function findBySlug(TenantId $tenantId, Slug $slug): ?Category;

    /**
     * @return list<Category>
     */
    public function listForTenant(TenantId $tenantId): array;

    public function save(Category $category): void;

    public function delete(TenantId $tenantId, CategoryId $id): void;
}
