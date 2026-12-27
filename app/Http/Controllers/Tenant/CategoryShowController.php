<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Presenters\CatalogPresenter;
use CeliaCity\Catalog\Application\ListPlaces;
use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Media\Domain\MediaKind;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class CategoryShowController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly CategoryRepository $categories,
        private readonly ListPlaces $listPlaces,
        private readonly MediaRepository $media,
        private readonly CatalogPresenter $presenter,
    ) {}

    public function __invoke(Request $request): Response
    {
        $tenant = $this->tenantContext->require();
        $slug = $this->parseSlug($request, 'slug');

        $locale = app()->getLocale();
        $defaultLocale = $tenant->settings->defaultLocale;
        $category = $this->categories->findBySlug($tenant->id, $slug);

        if ($category === null) {
            abort(404);
        }

        $places = $this->listPlaces->execute(
            $tenant->id,
            status: PlaceStatus::Published,
            categoryId: $category->id,
        );

        $coverUrls = $this->presenter->coverUrlsByPlace(
            $this->media->listForTenant($tenant->id, MediaKind::Image),
        );

        return Inertia::render('Tenant/CategoryShow', [
            'category' => $this->presenter->category($category->localized($locale, $defaultLocale)),
            'places' => array_map(
                fn (Place $place): array => $this->presenter->placeSummary($place->localized($locale, $defaultLocale), $coverUrls[$place->id->value()] ?? null),
                $places,
            ),
        ]);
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
