<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Application;

use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Catalog\Domain\Exception\CategoryNotFoundException;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class DeleteCategory
{
    public function __construct(
        private CategoryRepository $categories,
    ) {}

    public function execute(TenantId $tenantId, CategoryId $id): void
    {
        if ($this->categories->findById($tenantId, $id) === null) {
            throw CategoryNotFoundException::forId($id);
        }

        $this->categories->delete($tenantId, $id);
    }
}
