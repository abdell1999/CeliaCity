<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Application;

use CeliaCity\Catalog\Domain\Category;
use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class ListCategories
{
    public function __construct(
        private CategoryRepository $categories,
    ) {}

    /**
     * @return list<Category>
     */
    public function execute(TenantId $tenantId): array
    {
        return $this->categories->listForTenant($tenantId);
    }
}
