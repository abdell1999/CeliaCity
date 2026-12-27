<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Infrastructure\Persistence\Eloquent;

use CeliaCity\Catalog\Domain\Category;
use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\TenantScope;

final class EloquentCategoryRepository implements CategoryRepository
{
    public function findById(TenantId $tenantId, CategoryId $id): ?Category
    {
        $model = CategoryModel::query()
            ->where('tenant_id', $tenantId->value())
            ->where('id', $id->value())
            ->first();

        return $model instanceof CategoryModel ? $this->toDomain($model) : null;
    }

    public function findBySlug(TenantId $tenantId, Slug $slug): ?Category
    {
        $model = CategoryModel::query()
            ->where('tenant_id', $tenantId->value())
            ->where('slug', $slug->value())
            ->first();

        return $model instanceof CategoryModel ? $this->toDomain($model) : null;
    }

    /** @return list<Category> */
    public function listForTenant(TenantId $tenantId): array
    {
        /** @var list<Category> $categories */
        $categories = CategoryModel::query()
            ->where('tenant_id', $tenantId->value())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (CategoryModel $model): Category => $this->toDomain($model))
            ->values()
            ->all();

        return $categories;
    }

    public function save(Category $category): void
    {
        CategoryModel::query()
            ->withoutGlobalScope(TenantScope::class)
            ->updateOrCreate(
                [
                    'id' => $category->id->value(),
                    'tenant_id' => $category->tenantId->value(),
                ],
                [
                    'slug' => $category->slug->value(),
                    'name' => $category->name,
                    'icon' => $category->icon,
                    'sort_order' => $category->sortOrder,
                ],
            );
    }

    public function delete(TenantId $tenantId, CategoryId $id): void
    {
        CategoryModel::query()
            ->where('tenant_id', $tenantId->value())
            ->where('id', $id->value())
            ->delete();
    }

    private function toDomain(CategoryModel $model): Category
    {
        return new Category(
            id: CategoryId::fromString($model->id),
            tenantId: TenantId::fromString($model->tenant_id),
            slug: Slug::fromString($model->slug),
            name: $model->name,
            icon: $model->icon,
            sortOrder: $model->sort_order,
        );
    }
}
