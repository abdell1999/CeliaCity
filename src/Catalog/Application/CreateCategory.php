<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Application;

use CeliaCity\Catalog\Domain\Category;
use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Catalog\Domain\Exception\DuplicateSlugException;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class CreateCategory
{
    public function __construct(
        private IdGenerator $ids,
        private CategoryRepository $categories,
    ) {}

    public function execute(TenantId $tenantId, CategoryInput $input): Category
    {
        $slug = $input->slug !== null && trim($input->slug) !== ''
            ? Slug::fromString(trim($input->slug))
            : Slug::fromText($input->name);

        if ($this->categories->findBySlug($tenantId, $slug) !== null) {
            throw DuplicateSlugException::forCategory($slug);
        }

        $category = new Category(
            id: CategoryId::fromString($this->ids->next()),
            tenantId: $tenantId,
            slug: $slug,
            name: $input->name,
            icon: $input->icon,
            sortOrder: $input->sortOrder,
        );

        $this->categories->save($category);

        return $category;
    }
}
