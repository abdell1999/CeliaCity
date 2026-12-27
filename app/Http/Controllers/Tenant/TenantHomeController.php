<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Presenters\CatalogPresenter;
use CeliaCity\Catalog\Application\ListCategories;
use CeliaCity\Catalog\Application\ListPlaces;
use CeliaCity\Catalog\Domain\Category;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Media\Domain\MediaKind;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Inertia\Inertia;
use Inertia\Response;

final class TenantHomeController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ListCategories $listCategories,
        private readonly ListPlaces $listPlaces,
        private readonly MediaRepository $media,
        private readonly CatalogPresenter $presenter,
    ) {}

    public function __invoke(): Response
    {
        $tenant = $this->tenantContext->require();
        $locale = app()->getLocale();
        $defaultLocale = $tenant->settings->defaultLocale;
        $categories = $this->listCategories->execute($tenant->id);
        $publishedPlaces = $this->listPlaces->execute($tenant->id, status: PlaceStatus::Published);
        $coverUrls = $this->presenter->coverUrlsByPlace(
            $this->media->listForTenant($tenant->id, MediaKind::Image),
        );

        $placesById = [];
        foreach ($publishedPlaces as $place) {
            $placesById[$place->id->value()] = $place;
        }

        $featuredPlaces = [];
        if ($tenant->settings->featuredPlaceIds !== []) {
            foreach ($tenant->settings->featuredPlaceIds as $featuredId) {
                if (isset($placesById[$featuredId])) {
                    $featuredPlaces[] = $placesById[$featuredId];
                }
            }
        }

        if ($featuredPlaces === []) {
            $featuredPlaces = array_values(array_filter(
                $publishedPlaces,
                static fn (Place $place): bool => $place->isFeatured,
            ));
        }

        $recentPlaces = array_slice($publishedPlaces, 0, 6);

        return Inertia::render('Tenant/Home', [
            'categories' => array_map(
                fn (Category $category): array => $this->presenter->category($category->localized($locale, $defaultLocale)),
                $categories,
            ),
            'featuredPlaces' => array_map(
                fn (Place $place): array => $this->presenter->placeSummary($place->localized($locale, $defaultLocale), $coverUrls[$place->id->value()] ?? null),
                $featuredPlaces,
            ),
            'recentPlaces' => array_map(
                fn (Place $place): array => $this->presenter->placeSummary($place->localized($locale, $defaultLocale), $coverUrls[$place->id->value()] ?? null),
                $recentPlaces,
            ),
        ]);
    }
}
