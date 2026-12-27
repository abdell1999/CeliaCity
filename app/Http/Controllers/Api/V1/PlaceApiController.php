<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Presenters\CatalogPresenter;
use CeliaCity\Catalog\Application\GetPlaceBySlug;
use CeliaCity\Catalog\Application\ListCategories;
use CeliaCity\Catalog\Application\ListPlaces;
use CeliaCity\Catalog\Domain\Category;
use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Media\Domain\MediaAsset;
use CeliaCity\Media\Domain\MediaKind;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PlaceApiController extends Controller
{
    public function __construct(
        private readonly ApiContext $apiContext,
        private readonly ListPlaces $listPlaces,
        private readonly GetPlaceBySlug $getPlaceBySlug,
        private readonly CategoryRepository $categories,
        private readonly ListCategories $listCategories,
        private readonly MediaRepository $media,
        private readonly CatalogPresenter $presenter,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $tenant = $this->apiContext->requireTenant($request);
        $locale = $this->apiContext->resolveLocale($request, $tenant);
        $defaultLocale = $tenant->settings->defaultLocale;

        $categoryId = null;
        $categorySlugRaw = $request->query('category');
        if (is_string($categorySlugRaw) && trim($categorySlugRaw) !== '') {
            try {
                $categorySlug = Slug::fromString(trim($categorySlugRaw));
            } catch (InvalidValueObjectException) {
                abort(404);
            }

            $category = $this->categories->findBySlug($tenant->id, $categorySlug);
            if ($category === null) {
                return response()
                    ->json([
                        'data' => [],
                        'meta' => [
                            'tenant' => $tenant->slug->value(),
                            'locale' => $locale,
                            'page' => 1,
                            'perPage' => 20,
                            'total' => 0,
                            'lastPage' => 1,
                        ],
                    ])
                    ->header('Content-Language', $locale);
            }

            $categoryId = $category->id;
        }

        $featuredParam = $request->query('featured');
        $featuredOnly = null;
        if ($featuredParam === '1' || $featuredParam === 'true') {
            $featuredOnly = true;
        } elseif ($featuredParam === '0' || $featuredParam === 'false') {
            $featuredOnly = false;
        }

        $allPlaces = $this->listPlaces->execute(
            tenantId: $tenant->id,
            status: PlaceStatus::Published,
            categoryId: $categoryId,
            featuredOnly: $featuredOnly,
        );

        $localized = array_map(
            static fn (Place $place): Place => $place->localized($locale, $defaultLocale),
            $allPlaces,
        );

        $search = $request->query('q');
        if (is_string($search) && trim($search) !== '') {
            $needle = mb_strtolower(trim($search));
            $localized = array_values(array_filter(
                $localized,
                static fn (Place $place): bool => str_contains(mb_strtolower($place->name), $needle)
                    || str_contains(mb_strtolower($place->summary), $needle),
            ));
        }

        $total = count($localized);
        $pageRaw = $request->query('page', 1);
        $perPageRaw = $request->query('per_page', 20);
        $page = is_numeric($pageRaw) ? max(1, (int) $pageRaw) : 1;
        $perPage = is_numeric($perPageRaw) ? max(1, min(100, (int) $perPageRaw)) : 20;
        $lastPage = max(1, (int) ceil($total / $perPage));
        $offset = ($page - 1) * $perPage;
        $slice = array_slice($localized, $offset, $perPage);

        $coverUrls = $this->presenter->coverUrlsByPlace(
            $this->media->listForTenant($tenant->id, MediaKind::Image),
        );

        $data = array_map(
            fn (Place $place): array => [
                ...$this->presenter->placeSummary($place, $coverUrls[$place->id->value()] ?? null),
                'qrUrl' => $this->apiContext->placeQrUrl($tenant, $place),
            ],
            $slice,
        );

        return response()
            ->json([
                'data' => $data,
                'meta' => [
                    'tenant' => $tenant->slug->value(),
                    'locale' => $locale,
                    'page' => $page,
                    'perPage' => $perPage,
                    'total' => $total,
                    'lastPage' => $lastPage,
                ],
            ])
            ->header('Content-Language', $locale)
            ->header('Cache-Control', 'public, max-age=60');
    }

    public function show(Request $request): JsonResponse
    {
        $tenant = $this->apiContext->requireTenant($request);
        $locale = $this->apiContext->resolveLocale($request, $tenant);
        $defaultLocale = $tenant->settings->defaultLocale;

        $rawSlug = $request->route('slug');
        if (! is_string($rawSlug) || $rawSlug === '') {
            abort(404);
        }

        try {
            $slug = Slug::fromString($rawSlug);
        } catch (InvalidValueObjectException) {
            abort(404);
        }

        $place = $this->getPlaceBySlug->execute($tenant->id, $slug, publishedOnly: true)
            ->localized($locale, $defaultLocale);

        $mediaAssets = array_map(
            fn (MediaAsset $asset): array => $this->presenter->mediaAsset($asset),
            $this->media->listForPlace($tenant->id, $place->id),
        );

        $categoryLookup = array_fill_keys(
            array_map(static fn (CategoryId $id): string => $id->value(), $place->categoryIds),
            true,
        );

        $categories = array_values(array_map(
            fn (Category $category): array => $this->presenter->category($category->localized($locale, $defaultLocale)),
            array_filter(
                $this->listCategories->execute($tenant->id),
                static fn (Category $category): bool => isset($categoryLookup[$category->id->value()]),
            ),
        ));

        return response()
            ->json([
                'data' => [
                    ...$this->presenter->placeDetail($place, $mediaAssets, $categories),
                    'qrUrl' => $this->apiContext->placeQrUrl($tenant, $place),
                    'gpxUrl' => $this->apiContext->placeGpxUrl($tenant, $place),
                ],
                'meta' => [
                    'tenant' => $tenant->slug->value(),
                    'locale' => $locale,
                ],
            ])
            ->header('Content-Language', $locale)
            ->header('Cache-Control', 'public, max-age=60');
    }
}
