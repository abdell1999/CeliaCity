<?php

declare(strict_types=1);

namespace Database\Seeders;

use CeliaCity\Catalog\Domain\Itinerary;
use CeliaCity\Catalog\Domain\ItineraryDifficulty;
use CeliaCity\Catalog\Domain\ItineraryId;
use CeliaCity\Catalog\Domain\ItineraryRepository;
use CeliaCity\Catalog\Domain\ItineraryTranslation;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\TenantRepository;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

final class ItinerariesSeeder extends Seeder
{
    public function run(): void
    {
        $tenants = app(TenantRepository::class);
        $places = app(PlaceRepository::class);
        $itineraries = app(ItineraryRepository::class);

        $seeds = [
            'macael' => [
                'slug' => 'ruta-del-marmol',
                'name' => 'Ruta del Mármol',
                'summary' => 'Recorrido por el patrimonio escultórico, las plazas y los miradores ligados a la cultura del mármol blanco de Macael.',
                'difficulty' => ItineraryDifficulty::Easy,
                'durationMinutes' => 75,
                'distanceKm' => 2.4,
                'translations' => [
                    'en' => new ItineraryTranslation(
                        'en',
                        'Marble Heritage Route',
                        'A walk through the sculptures, squares, and viewpoints connected to Macael’s white marble culture.',
                    ),
                    'ar' => new ItineraryTranslation(
                        'ar',
                        'مسار الرخام التراثي',
                        'جولة عبر المنحوتات والساحات ونقاط المشاهدة المرتبطة بثقافة الرخام الأبيض في ماكايل.',
                    ),
                ],
            ],
            'purullena' => [
                'slug' => 'ruta-patrimonial-casas-cueva',
                'name' => 'Ruta Patrimonial y Casas Cueva',
                'summary' => 'Paseo guiado por los enclaves históricos, iglesias y paisajes de badlands característicos de Purullena.',
                'difficulty' => ItineraryDifficulty::Easy,
                'durationMinutes' => 90,
                'distanceKm' => 3.2,
                'translations' => [
                    'en' => new ItineraryTranslation(
                        'en',
                        'Heritage & Cave Houses Route',
                        'A guided walk past historic landmarks, churches, and the signature badlands landscapes of Purullena.',
                    ),
                    'ar' => new ItineraryTranslation(
                        'ar',
                        'مسار التراث وبيوت الكهوف',
                        'جولة إرشادية بين المعالم التاريخية والكنائس ومناظر الأراضي الوعرة المميزة في بورويينا.',
                    ),
                ],
            ],
        ];

        foreach ($seeds as $tenantSlug => $def) {
            $tenant = $tenants->findActiveBySlug(Slug::fromString($tenantSlug));
            if ($tenant === null) {
                continue;
            }

            $slug = Slug::fromString($def['slug']);
            $existing = $itineraries->findBySlug($tenant->id, $slug);

            if ($existing !== null) {
                $itineraries->save(new Itinerary(
                    id: $existing->id,
                    tenantId: $existing->tenantId,
                    slug: $existing->slug,
                    name: $existing->name,
                    summary: $existing->summary,
                    difficulty: $existing->difficulty,
                    durationMinutes: $existing->durationMinutes,
                    distanceKm: $existing->distanceKm,
                    isPublished: $existing->isPublished,
                    sortOrder: $existing->sortOrder,
                    placeIds: $existing->placeIds,
                    translations: $def['translations'],
                ));

                continue;
            }

            $publishedPlaces = $places->listForTenant($tenant->id, status: PlaceStatus::Published);
            $stopIds = array_map(
                static fn (Place $place) => $place->id,
                array_slice($publishedPlaces, 0, 5),
            );

            $itineraries->save(new Itinerary(
                id: ItineraryId::fromString((string) Str::uuid7()),
                tenantId: $tenant->id,
                slug: $slug,
                name: $def['name'],
                summary: $def['summary'],
                difficulty: $def['difficulty'],
                durationMinutes: $def['durationMinutes'],
                distanceKm: $def['distanceKm'],
                isPublished: true,
                sortOrder: 0,
                placeIds: $stopIds,
                translations: $def['translations'],
            ));
        }
    }
}
