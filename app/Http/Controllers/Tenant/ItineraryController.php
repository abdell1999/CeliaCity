<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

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
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

final class ItineraryController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ItineraryRepository $itineraries,
        private readonly ListPlaces $listPlaces,
        private readonly MediaRepository $media,
        private readonly CatalogPresenter $presenter,
    ) {}

    public function index(): Response
    {
        $tenant = $this->tenantContext->require();
        $locale = app()->getLocale();
        $defaultLocale = $tenant->settings->defaultLocale;
        $items = array_map(
            static fn (Itinerary $itinerary): Itinerary => $itinerary->localized($locale, $defaultLocale),
            $this->itineraries->listForTenant($tenant->id, publishedOnly: true),
        );

        return Inertia::render('Tenant/Itineraries', [
            'itineraries' => array_map(
                static fn (Itinerary $itinerary): array => [
                    'id' => $itinerary->id->value(),
                    'slug' => $itinerary->slug->value(),
                    'name' => $itinerary->name,
                    'summary' => $itinerary->summary,
                    'difficulty' => $itinerary->difficulty->value,
                    'durationMinutes' => $itinerary->durationMinutes,
                    'distanceKm' => $itinerary->distanceKm,
                    'stopCount' => count($itinerary->placeIds),
                ],
                $items,
            ),
        ]);
    }

    public function show(Request $request): Response
    {
        $tenant = $this->tenantContext->require();
        $slug = $this->parseSlug($request, 'slug');
        $locale = app()->getLocale();
        $defaultLocale = $tenant->settings->defaultLocale;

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
            $stops[] = $this->presenter->placeSummary($localized, $coverUrls[$localized->id->value()] ?? null);
        }

        return Inertia::render('Tenant/ItineraryShow', [
            'itinerary' => [
                'id' => $itinerary->id->value(),
                'slug' => $itinerary->slug->value(),
                'name' => $itinerary->name,
                'summary' => $itinerary->summary,
                'difficulty' => $itinerary->difficulty->value,
                'durationMinutes' => $itinerary->durationMinutes,
                'distanceKm' => $itinerary->distanceKm,
                'stops' => $stops,
            ],
        ]);
    }

    public function gpx(Request $request): HttpResponse
    {
        $tenant = $this->tenantContext->require();
        $slug = $this->parseSlug($request, 'slug');
        $locale = app()->getLocale();
        $defaultLocale = $tenant->settings->defaultLocale;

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

        $creator = $this->xmlEscape($tenant->name.' · CeliaCity');
        $name = $this->xmlEscape($itinerary->name);
        $summary = $this->xmlEscape($itinerary->summary);

        $points = [];
        foreach ($itinerary->placeIds as $placeId) {
            $place = $placesById[$placeId->value()] ?? null;
            if (! $place instanceof Place) {
                continue;
            }
            $localized = $place->localized($locale, $defaultLocale);
            $lat = number_format($localized->coordinates->latitude(), 7, '.', '');
            $lon = number_format($localized->coordinates->longitude(), 7, '.', '');
            $ptName = $this->xmlEscape($localized->name);
            $ptDesc = $this->xmlEscape($localized->summary);
            $points[] = '        <rtept lat="'.$lat.'" lon="'.$lon.'"><name>'.$ptName.'</name><desc>'.$ptDesc.'</desc></rtept>';
        }

        $pointsXml = implode("\n", $points);
        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<gpx version="1.1" creator="{$creator}" xmlns="http://www.topografix.com/GPX/1/1">
    <metadata>
        <name>{$name}</name>
        <desc>{$summary}</desc>
    </metadata>
    <rte>
        <name>{$name}</name>
        <desc>{$summary}</desc>
{$pointsXml}
    </rte>
</gpx>
XML;

        return response($xml, 200, [
            'Content-Type' => 'application/gpx+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="ruta-'.$itinerary->slug->value().'.gpx"',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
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
