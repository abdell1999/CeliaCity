<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

final class OpenApiController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $spec = [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'CeliaCity Public API',
                'version' => '1.0.0',
                'description' => 'Read-only, multi-tenant, locale-aware REST API exposing published municipal guides, places, and categories. Powered by the same DDD Application use cases as the web application.',
                'license' => [
                    'name' => 'MIT',
                    'url' => 'https://opensource.org/licenses/MIT',
                ],
            ],
            'servers' => [
                ['url' => url('/api/v1')],
            ],
            'paths' => [
                '/tenants' => [
                    'get' => [
                        'summary' => 'List active municipalities',
                        'operationId' => 'listTenants',
                        'responses' => [
                            '200' => [
                                'description' => 'List of active tenants with supported locales and resource links.',
                            ],
                        ],
                    ],
                ],
                '/tenants/{tenant}/categories' => [
                    'get' => [
                        'summary' => 'List localized categories for a municipality',
                        'operationId' => 'listCategories',
                        'parameters' => [
                            ['name' => 'tenant', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                            ['name' => 'locale', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string', 'enum' => ['es', 'en', 'ar']]],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Localized categories list.'],
                            '404' => ['description' => 'Municipality not found or inactive.'],
                        ],
                    ],
                ],
                '/tenants/{tenant}/places' => [
                    'get' => [
                        'summary' => 'List published places for a municipality',
                        'operationId' => 'listPlaces',
                        'parameters' => [
                            ['name' => 'tenant', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                            ['name' => 'locale', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string', 'enum' => ['es', 'en', 'ar']]],
                            ['name' => 'category', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string']],
                            ['name' => 'featured', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'boolean']],
                            ['name' => 'q', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string']],
                            ['name' => 'page', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer', 'minimum' => 1, 'default' => 1]],
                            ['name' => 'per_page', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 100, 'default' => 20]],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Paginated list of published places.'],
                            '404' => ['description' => 'Municipality not found or inactive.'],
                        ],
                    ],
                ],
                '/tenants/{tenant}/places/{slug}' => [
                    'get' => [
                        'summary' => 'Get published place detail',
                        'operationId' => 'getPlace',
                        'parameters' => [
                            ['name' => 'tenant', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                            ['name' => 'slug', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                            ['name' => 'locale', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string', 'enum' => ['es', 'en', 'ar']]],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Full published place detail including media, categories, and QR URL.'],
                            '404' => ['description' => 'Municipality or published place not found.'],
                        ],
                    ],
                ],
                '/tenants/{tenant}/itineraries' => [
                    'get' => [
                        'summary' => 'List published guided itineraries for a municipality',
                        'operationId' => 'listItineraries',
                        'parameters' => [
                            ['name' => 'tenant', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                            ['name' => 'locale', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string', 'enum' => ['es', 'en', 'ar']]],
                        ],
                        'responses' => [
                            '200' => ['description' => 'List of published itineraries with GPX URL.'],
                            '404' => ['description' => 'Municipality not found or inactive.'],
                        ],
                    ],
                ],
                '/tenants/{tenant}/itineraries/{slug}' => [
                    'get' => [
                        'summary' => 'Get published itinerary detail with ordered stops',
                        'operationId' => 'getItinerary',
                        'parameters' => [
                            ['name' => 'tenant', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                            ['name' => 'slug', 'in' => 'path', 'required' => true, 'schema' => ['type' => 'string']],
                            ['name' => 'locale', 'in' => 'query', 'required' => false, 'schema' => ['type' => 'string', 'enum' => ['es', 'en', 'ar']]],
                        ],
                        'responses' => [
                            '200' => ['description' => 'Itinerary detail with ordered localized stops and GPX URL.'],
                            '404' => ['description' => 'Municipality or itinerary not found.'],
                        ],
                    ],
                ],
            ],
        ];

        return response()
            ->json($spec)
            ->header('Cache-Control', 'public, max-age=300');
    }
}
