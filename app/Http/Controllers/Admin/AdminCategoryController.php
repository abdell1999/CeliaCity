<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Presenters\CatalogPresenter;
use App\Models\User;
use App\Support\AuditLogger;
use CeliaCity\Catalog\Application\CategoryInput;
use CeliaCity\Catalog\Application\CreateCategory;
use CeliaCity\Catalog\Application\DeleteCategory;
use CeliaCity\Catalog\Application\ListCategories;
use CeliaCity\Catalog\Application\UpdateCategory;
use CeliaCity\Catalog\Domain\Category;
use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class AdminCategoryController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ListCategories $listCategories,
        private readonly CreateCategory $createCategory,
        private readonly UpdateCategory $updateCategory,
        private readonly DeleteCategory $deleteCategory,
        private readonly CatalogPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $tenant = $this->tenantContext->require();

        $categories = array_map(
            fn (Category $category): array => [
                ...$this->presenter->category($category),
                'translations' => $this->presenter->categoryTranslations($category),
            ],
            $this->listCategories->execute($tenant->id),
        );

        return Inertia::render('Admin/Categories/Index', [
            'categories' => $categories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $input = $this->validateCategoryInput($request);

        $created = $this->createCategory->execute($tenant->id, $input);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'category.created',
            'category',
            $created->id->value(),
            $created->name,
        );

        return redirect()
            ->back()
            ->with('success', 'Categoría creada correctamente.');
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $categoryId = $this->parseCategoryId($request, 'categoryId');
        $input = $this->validateCategoryInput($request);

        $updated = $this->updateCategory->execute($tenant->id, $categoryId, $input);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'category.updated',
            'category',
            $updated->id->value(),
            $updated->name,
        );

        return redirect()
            ->back()
            ->with('success', 'Categoría actualizada correctamente.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $categoryId = $this->parseCategoryId($request, 'categoryId');

        $this->deleteCategory->execute($tenant->id, $categoryId);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'category.deleted',
            'category',
            $categoryId->value(),
            $categoryId->value(),
        );

        return redirect()
            ->back()
            ->with('success', 'Categoría eliminada correctamente.');
    }

    private function validateCategoryInput(Request $request): CategoryInput
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120'],
            'icon' => ['nullable', 'string', 'max:64'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
            'translations' => ['nullable', 'array'],
            'translations.*.name' => ['nullable', 'string', 'max:120'],
        ]);

        return new CategoryInput(
            name: is_string($validated['name'] ?? null) ? $validated['name'] : '',
            slug: $this->nullableStringValue($validated['slug'] ?? null),
            icon: $this->nullableStringValue($validated['icon'] ?? null),
            sortOrder: is_numeric($validated['sortOrder'] ?? null) ? (int) $validated['sortOrder'] : 0,
            translations: $this->extractCategoryTranslations($validated['translations'] ?? null),
        );
    }

    private function parseCategoryId(Request $request, string $name): CategoryId
    {
        $raw = $request->route($name);

        if (! is_string($raw) || $raw === '') {
            abort(404);
        }

        try {
            return CategoryId::fromString($raw);
        } catch (InvalidValueObjectException) {
            abort(404);
        }
    }

    private function nullableStringValue(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @return array<string, array{name: string}>
     */
    private function extractCategoryTranslations(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $result = [];
        foreach ($raw as $locale => $entry) {
            if (! is_string($locale) || ! in_array($locale, TenantSettings::SUPPORTED_LOCALES, true) || ! is_array($entry)) {
                continue;
            }

            $name = is_string($entry['name'] ?? null) ? trim($entry['name']) : '';
            if ($name === '') {
                continue;
            }

            $result[$locale] = ['name' => $name];
        }

        return $result;
    }
}
