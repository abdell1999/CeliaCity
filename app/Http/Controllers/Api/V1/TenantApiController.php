<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use Illuminate\Http\JsonResponse;

final class TenantApiController extends Controller
{
    public function __construct(
        private readonly TenantRepository $tenants,
    ) {}

    public function index(): JsonResponse
    {
        $items = array_map(
            static fn (Tenant $tenant): array => [
                'slug' => $tenant->slug->value(),
                'name' => $tenant->name,
                'tagline' => $tenant->tagline,
                'theme' => $tenant->theme->value,
                'defaultLocale' => $tenant->settings->defaultLocale,
                'enabledLocales' => $tenant->settings->enabledLocales,
                'links' => [
                    'places' => url("/api/v1/tenants/{$tenant->slug->value()}/places"),
                    'categories' => url("/api/v1/tenants/{$tenant->slug->value()}/categories"),
                ],
            ],
            $this->tenants->allActive(),
        );

        return response()
            ->json(['data' => $items])
            ->header('Cache-Control', 'public, max-age=60');
    }
}
