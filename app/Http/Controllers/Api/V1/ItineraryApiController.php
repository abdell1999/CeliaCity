<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Presenters\CatalogPresenter;
use CeliaCity\Catalog\Application\ListPlaces;
use CeliaCity\Catalog\Domain\Itinerary;
use CeliaCity\Catalog\Domain\ItineraryRepository;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Media\Domain\MediaKind;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ItineraryApiController extends Controller
{
    public function __construct(
        private readonly ApiContext $apiContext,
        private readonly ItineraryRepository $itineraries,
        private readonly ListPlaces $listPlaces,
        private readonly MediaRepository $media,
        private readonly CatalogPresenter $presenter,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $tenant = $this->apiContext->requireTenant($request);
        $locale = $this->apiContext->resolveLocale($request, $tenant);
        $defaultLocale = $tenant->settings->defaultLocale;

        $data = array_map(
            function (Itinerary $raw) use ($tenant, $locale, $defaultLocale): array {
                $itinerary = $raw->localized($locale, $defaultLocale);

                return [
                    'id' => $itinerary->id->value(),
                    'slug' => $itinerary->slug->value(),
                    'name' => $itinerary->name,
                    'summary' => $itinerary->summary,
                    'difficulty' => $itinerary->difficulty->value,
                    'durationMinutes' => $itinerary->durationMinutes,
                    'distanceKm' => $itinerary->distanceKm,
                    'stopCount' => count($itinerary->placeIds),
                    'gpxUrl' => $this->apiContext->itineraryGpxUrl($tenant, $itinerary),
                ];
            },
            $this->itineraries->listForTenant($tenant->id, publishedOnly: true),
        );

        return response()
            ->json([
                'data' => $data,
                'meta' => [
                    'tenant' => $tenant->slug->value(),
                    'locale' => $locale,
                    'total' => count($data),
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

        $itinerary = $this->itineraries->findBySlug($tenant->id, $slug, publishedOnly: true);
        if ($itinerary === null) {
            abort(404);
        }
        $itinerary = $itinerary->localized($locale, $defaultLocale);

        $publishedPlaces = $this->listPlaces->execute($tenant->id, status: PlaceStatus::Published);
        $placesById = [];
        foreach ($publishedPlaces as $place) {
            $placesById[$place->id->value()] = $place;
        }

        $coverUrls = $this->presenter->coverUrlsByPlace(
            $this->media->listForTenant($tenant->id, MediaKind::Image),
        );

        $stops = [];
        foreach ($itinerary->placeIds as $placeId) {
            $place = $placesById[$placeId->value()] ?? null;
            if (! $place instanceof Place) {
                continue;
            }
            $localized = $place->localized($locale, $defaultLocale);
            $stops[] = [
                ...$this->presenter->placeSummary($localized, $coverUrls[$localized->id->value()] ?? null),
                'qrUrl' => $this->apiContext->placeQrUrl($tenant, $localized),
                'gpxUrl' => $this->apiContext->placeGpxUrl($tenant, $localized),
            ];
        }

        return response()
            ->json([
                'data' => [
                    'id' => $itinerary->id->value(),
                    'slug' => $itinerary->slug->value(),
                    'name' => $itinerary->name,
                    'summary' => $itinerary->summary,
                    'difficulty' => $itinerary->difficulty->value,
                    'durationMinutes' => $itinerary->durationMinutes,
                    'distanceKm' => $itinerary->distanceKm,
                    'gpxUrl' => $this->apiContext->itineraryGpxUrl($tenant, $itinerary),
                    'stops' => $stops,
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
