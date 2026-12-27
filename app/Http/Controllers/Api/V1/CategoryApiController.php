<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Presenters\CatalogPresenter;
use CeliaCity\Catalog\Application\ListCategories;
use CeliaCity\Catalog\Domain\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CategoryApiController extends Controller
{
    public function __construct(
        private readonly ApiContext $apiContext,
        private readonly ListCategories $listCategories,
        private readonly CatalogPresenter $presenter,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $tenant = $this->apiContext->requireTenant($request);
        $locale = $this->apiContext->resolveLocale($request, $tenant);
        $defaultLocale = $tenant->settings->defaultLocale;

        $items = array_map(
            fn (Category $category): array => $this->presenter->category($category->localized($locale, $defaultLocale)),
            $this->listCategories->execute($tenant->id),
        );

        return response()
            ->json([
                'data' => $items,
                'meta' => [
                    'tenant' => $tenant->slug->value(),
                    'locale' => $locale,
                    'total' => count($items),
                ],
            ])
            ->header('Content-Language', $locale)
            ->header('Cache-Control', 'public, max-age=60');
    }
}
