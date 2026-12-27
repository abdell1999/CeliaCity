<?php

declare(strict_types=1);

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use CeliaCity\Catalog\Application\GetPlaceBySlug;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PlaceQrController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly GetPlaceBySlug $getPlaceBySlug,
    ) {}

    public function __invoke(Request $request): Response
    {
        $tenant = $this->tenantContext->require();
        $slug = $this->parseSlug($request, 'slug');

        $place = $this->getPlaceBySlug->execute($tenant->id, $slug, publishedOnly: true);

        $canonicalUrl = route('tenant.places.show', ['slug' => $place->slug->value()]);

        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => false,
            'addQuietzone' => true,
            'svgAddXmlHeader' => true,
            'svgDefs' => '',
        ]);

        $svg = (new QRCode($options))->render($canonicalUrl);
        if (! is_string($svg)) {
            abort(500, 'No se pudo generar el código QR.');
        }

        $headers = [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ];

        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename="qr-'.$place->slug->value().'.svg"';
        }

        return response($svg, 200, $headers);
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
