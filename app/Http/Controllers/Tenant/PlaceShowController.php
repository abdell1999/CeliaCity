<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Presenters\CatalogPresenter;
use CeliaCity\Catalog\Application\GetPlaceBySlug;
use CeliaCity\Catalog\Application\ListCategories;
use CeliaCity\Catalog\Domain\Category;
use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Community\Application\ListApprovedCommentsForPlace;
use CeliaCity\Community\Domain\CommentView;
use CeliaCity\Media\Domain\MediaAsset;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class PlaceShowController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly GetPlaceBySlug $getPlaceBySlug,
        private readonly ListCategories $listCategories,
        private readonly MediaRepository $media,
        private readonly ListApprovedCommentsForPlace $listApprovedComments,
        private readonly CatalogPresenter $presenter,
    ) {}

    public function __invoke(Request $request): Response
    {
        $tenant = $this->tenantContext->require();
        $slug = $this->parseSlug($request, 'slug');

        $locale = app()->getLocale();
        $defaultLocale = $tenant->settings->defaultLocale;
        $place = $this->getPlaceBySlug->execute($tenant->id, $slug, publishedOnly: true)->localized($locale, $defaultLocale);

        $mediaAssets = array_map(
            fn (MediaAsset $asset): array => $this->presenter->mediaAsset($asset),
            $this->media->listForPlace($tenant->id, $place->id),
        );

        $categoryLookup = array_fill_keys(
            array_map(static fn (CategoryId $categoryId): string => $categoryId->value(), $place->categoryIds),
            true,
        );

        $categories = array_values(array_map(
            fn (Category $category): array => $this->presenter->category($category->localized($locale, $defaultLocale)),
            array_filter(
                $this->listCategories->execute($tenant->id),
                static fn (Category $category): bool => isset($categoryLookup[$category->id->value()]),
            ),
        ));

        $comments = array_map(
            fn (CommentView $view): array => $this->presenter->commentView($view),
            $this->listApprovedComments->execute($tenant->id, $place->id),
        );

        $canonicalUrl = route('tenant.places.show', ['slug' => $place->slug->value()]);
        $coverUrl = $mediaAssets[0]['url'] ?? null;

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'TouristAttraction',
            'name' => $place->name,
            'description' => $place->summary,
            'url' => $canonicalUrl,
            'geo' => [
                '@type' => 'GeoCoordinates',
                'latitude' => $place->coordinates->latitude(),
                'longitude' => $place->coordinates->longitude(),
            ],
            'containedInPlace' => [
                '@type' => 'City',
                'name' => $tenant->name,
            ],
        ];

        if ($coverUrl !== null) {
            $jsonLd['image'] = url($coverUrl);
        }
        if ($place->address !== null) {
            $jsonLd['address'] = $place->address;
        }
        if ($place->phone !== null) {
            $jsonLd['telephone'] = $place->phone;
        }
        if ($place->openingHours !== null) {
            $jsonLd['openingHours'] = $place->openingHours;
        }
        $amenities = [];
        if ($place->wheelchairAccessible) {
            $amenities[] = ['@type' => 'LocationFeatureSpecification', 'name' => 'Wheelchair accessible', 'value' => true];
        }
        if ($place->hasParking) {
            $amenities[] = ['@type' => 'LocationFeatureSpecification', 'name' => 'Parking available', 'value' => true];
        }
        if ($place->hasAudioGuide) {
            $amenities[] = ['@type' => 'LocationFeatureSpecification', 'name' => 'Audio guide', 'value' => true];
        }
        if ($amenities !== []) {
            $jsonLd['amenityFeature'] = $amenities;
        }

        $seo = [
            'title' => "{$place->name} · {$tenant->name}",
            'description' => $place->summary,
            'url' => $canonicalUrl,
            'image' => $coverUrl !== null ? url($coverUrl) : null,
            'jsonLd' => json_encode(
                $jsonLd,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_THROW_ON_ERROR,
            ),
        ];

        return Inertia::render('Tenant/PlaceShow', [
            'place' => $this->presenter->placeDetail($place, $mediaAssets, $categories),
            'comments' => $comments,
        ])->withViewData(['seo' => $seo]);
    }

    private function parseSlug(Request $request, string $name): Slug
    {
        $raw = $request->route($name);

        if (! is_string($raw) || $raw === '') {
            abort(404);
        }

        try {
            return Slug::fromString($raw);
        } catch (InvalidValueObjectException) {
            abort(404);
        }
    }
}
