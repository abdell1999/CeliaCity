<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Infrastructure\Persistence\Eloquent;

use CeliaCity\Catalog\Domain\Category;
use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Catalog\Domain\CategoryTranslation;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\TenantScope;
use Illuminate\Support\Facades\DB;

final class EloquentCategoryRepository implements CategoryRepository
{
    public function findById(TenantId $tenantId, CategoryId $id): ?Category
    {
        $model = CategoryModel::query()
            ->with('translations')
            ->where('tenant_id', $tenantId->value())
            ->where('id', $id->value())
            ->first();

        return $model instanceof CategoryModel ? $this->toDomain($model) : null;
    }

    public function findBySlug(TenantId $tenantId, Slug $slug): ?Category
    {
        $model = CategoryModel::query()
            ->with('translations')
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
            ->with('translations')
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
        DB::transaction(static function () use ($category): void {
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

            $now = now();
            $keepLocales = array_keys($category->translations);

            $deleteQuery = DB::table('category_translations')
                ->where('category_id', $category->id->value());

            if ($keepLocales !== []) {
                $deleteQuery->whereNotIn('locale', $keepLocales);
            }

            $deleteQuery->delete();

            foreach ($category->translations as $translation) {
                DB::table('category_translations')->updateOrInsert(
                    [
                        'category_id' => $category->id->value(),
                        'locale' => $translation->locale,
                    ],
                    [
                        'name' => $translation->name,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ],
                );
            }
        });
    }

    public function delete(TenantId $tenantId, CategoryId $id): void
    {
        CategoryModel::query()
            ->with('translations')
            ->where('tenant_id', $tenantId->value())
            ->where('id', $id->value())
            ->delete();
    }

    private function toDomain(CategoryModel $model): Category
    {
        /** @var array<string, CategoryTranslation> $translations */
        $translations = [];
        foreach ($model->translations as $row) {
            $translations[$row->locale] = new CategoryTranslation(
                locale: $row->locale,
                name: $row->name,
            );
        }

        return new Category(
            id: CategoryId::fromString($model->id),
            tenantId: TenantId::fromString($model->tenant_id),
            slug: Slug::fromString($model->slug),
            name: $model->name,
            icon: $model->icon,
            sortOrder: $model->sort_order,
            translations: $translations,
        );
    }
}
