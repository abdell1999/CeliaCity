<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use CeliaCity\Catalog\Domain\Itinerary;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use Illuminate\Http\Request;

final readonly class ApiContext
{
    public function __construct(
        private TenantRepository $tenants,
    ) {}

    public function requireTenant(Request $request): Tenant
    {
        $raw = $request->route('tenant');

        if (! is_string($raw) || $raw === '') {
            abort(404);
        }

        try {
            $slug = Slug::fromString($raw);
        } catch (InvalidValueObjectException) {
            abort(404);
        }

        $tenant = $this->tenants->findActiveBySlug($slug);

        if ($tenant === null) {
            abort(404);
        }

        return $tenant;
    }

    public function resolveLocale(Request $request, Tenant $tenant): string
    {
        $queryLocale = $request->query('locale');

        if (is_string($queryLocale)) {
            $normalized = strtolower(trim($queryLocale));
            if (in_array($normalized, TenantSettings::SUPPORTED_LOCALES, true)) {
                return $normalized;
            }
        }

        $preferred = $request->getPreferredLanguage(TenantSettings::SUPPORTED_LOCALES);

        if (is_string($preferred) && in_array($preferred, TenantSettings::SUPPORTED_LOCALES, true)) {
            return $preferred;
        }

        return $tenant->settings->defaultLocale;
    }

    public function placeQrUrl(Tenant $tenant, Place $place): string
    {
        $mode = config('tenancy.mode', 'path');

        if ($mode === 'subdomain') {
            return route('tenant.places.qr', [
                'tenant' => $tenant->slug->value(),
                'slug' => $place->slug->value(),
            ]);
        }

        if ($mode === 'single') {
            return route('tenant.places.qr', [
                'slug' => $place->slug->value(),
            ]);
        }

        $prefix = config('tenancy.path_prefix', 't');
        $prefixString = is_string($prefix) ? trim($prefix, '/') : 't';

        return url(sprintf('/%s/%s/lugares/%s/qr', $prefixString, $tenant->slug->value(), $place->slug->value()));
    }

    public function placeGpxUrl(Tenant $tenant, Place $place): string
    {
        $mode = config('tenancy.mode', 'path');

        if ($mode === 'subdomain') {
            return route('tenant.places.gpx', [
                'tenant' => $tenant->slug->value(),
                'slug' => $place->slug->value(),
            ]);
        }

        if ($mode === 'single') {
            return route('tenant.places.gpx', [
                'slug' => $place->slug->value(),
            ]);
        }

        $prefix = config('tenancy.path_prefix', 't');
        $prefixString = is_string($prefix) ? trim($prefix, '/') : 't';

        return url(sprintf('/%s/%s/lugares/%s/gpx', $prefixString, $tenant->slug->value(), $place->slug->value()));
    }

    public function itineraryGpxUrl(Tenant $tenant, Itinerary $itinerary): string
    {
        $mode = config('tenancy.mode', 'path');

        if ($mode === 'subdomain') {
            return route('tenant.itineraries.gpx', [
                'tenant' => $tenant->slug->value(),
                'slug' => $itinerary->slug->value(),
            ]);
        }

        if ($mode === 'single') {
            return route('tenant.itineraries.gpx', [
                'slug' => $itinerary->slug->value(),
            ]);
        }

        $prefix = config('tenancy.path_prefix', 't');
        $prefixString = is_string($prefix) ? trim($prefix, '/') : 't';

        return url(sprintf('/%s/%s/rutas/%s/gpx', $prefixString, $tenant->slug->value(), $itinerary->slug->value()));
    }
}
