<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use CeliaCity\Catalog\Application\GetPlaceBySlug;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PlaceGpxController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly GetPlaceBySlug $getPlaceBySlug,
    ) {}

    public function __invoke(Request $request): Response
    {
        $tenant = $this->tenantContext->require();
        $slug = $this->parseSlug($request, 'slug');

        $place = $this->getPlaceBySlug->execute($tenant->id, $slug, publishedOnly: true)
            ->localized(app()->getLocale(), $tenant->settings->defaultLocale);

        $canonicalUrl = route('tenant.places.show', ['slug' => $place->slug->value()]);
        $lat = number_format($place->coordinates->latitude(), 7, '.', '');
        $lon = number_format($place->coordinates->longitude(), 7, '.', '');
        $name = $this->xmlEscape($place->name);
        $summary = $this->xmlEscape($place->summary);
        $href = $this->xmlEscape($canonicalUrl);
        $creator = $this->xmlEscape($tenant->name.' · CeliaCity');

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<gpx version="1.1" creator="{$creator}" xmlns="http://www.topografix.com/GPX/1/1">
    <metadata>
        <name>{$name}</name>
        <link href="{$href}"><text>{$name}</text></link>
    </metadata>
    <wpt lat="{$lat}" lon="{$lon}">
        <name>{$name}</name>
        <desc>{$summary}</desc>
        <link href="{$href}"><text>{$name}</text></link>
    </wpt>
</gpx>
XML;

        return response($xml, 200, [
            'Content-Type' => 'application/gpx+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$place->slug->value().'.gpx"',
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
