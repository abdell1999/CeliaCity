<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use CeliaCity\Catalog\Application\ListCategories;
use CeliaCity\Catalog\Application\ListPlaces;
use CeliaCity\Catalog\Domain\ItineraryRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\Response;

final class SitemapController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ListPlaces $listPlaces,
        private readonly ListCategories $listCategories,
        private readonly ItineraryRepository $itineraries,
    ) {}

    public function __invoke(): Response
    {
        $tenant = $this->tenantContext->require();

        $urls = [
            route('tenant.home'),
            route('tenant.guide'),
            route('tenant.itineraries.index'),
            route('tenant.announcements.index'),
            route('tenant.events.index'),
            route('tenant.services.index'),
            route('tenant.contact.show'),
        ];

        foreach ($this->listCategories->execute($tenant->id) as $category) {
            $urls[] = route('tenant.categories.show', ['slug' => $category->slug->value()]);
        }

        foreach ($this->listPlaces->execute($tenant->id, status: PlaceStatus::Published) as $place) {
            $urls[] = route('tenant.places.show', ['slug' => $place->slug->value()]);
        }

        foreach ($this->itineraries->listForTenant($tenant->id, publishedOnly: true) as $itinerary) {
            $urls[] = route('tenant.itineraries.show', ['slug' => $itinerary->slug->value()]);
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $url) {
            $escaped = htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml .= "    <url><loc>{$escaped}</loc></url>\n";
        }

        $xml .= '</urlset>'."\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
