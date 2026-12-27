<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Application;

use CeliaCity\Catalog\Domain\Category;
use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Catalog\Domain\CategoryTranslation;
use CeliaCity\Catalog\Domain\Exception\CategoryNotFoundException;
use CeliaCity\Catalog\Domain\Exception\DuplicateSlugException;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class UpdateCategory
{
    public function __construct(
        private CategoryRepository $categories,
    ) {}

    public function execute(TenantId $tenantId, CategoryId $id, CategoryInput $input): Category
    {
        $existing = $this->categories->findById($tenantId, $id);

        if ($existing === null) {
            throw CategoryNotFoundException::forId($id);
        }

        $slug = $input->slug !== null && trim($input->slug) !== ''
            ? Slug::fromString(trim($input->slug))
            : Slug::fromText($input->name);

        $conflict = $this->categories->findBySlug($tenantId, $slug);

        if ($conflict !== null && ! $conflict->id->equals($id)) {
            throw DuplicateSlugException::forCategory($slug);
        }

        /** @var array<string, CategoryTranslation> $translations */
        $translations = [];
        foreach ($input->translations as $locale => $entry) {
            if (trim($entry['name']) === '') {
                continue;
            }
            $translations[$locale] = new CategoryTranslation(
                locale: $locale,
                name: $entry['name'],
            );
        }

        $updated = new Category(
            id: $existing->id,
            tenantId: $existing->tenantId,
            slug: $slug,
            name: $input->name,
            icon: $input->icon,
            sortOrder: $input->sortOrder,
            translations: $translations,
        );

        $this->categories->save($updated);

        return $updated;
    }
}
