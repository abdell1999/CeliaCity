<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Infrastructure\Persistence\Eloquent;

use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\Itinerary;
use CeliaCity\Catalog\Domain\ItineraryDifficulty;
use CeliaCity\Catalog\Domain\ItineraryId;
use CeliaCity\Catalog\Domain\ItineraryRepository;
use CeliaCity\Catalog\Domain\ItineraryTranslation;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;

final class EloquentItineraryRepository implements ItineraryRepository
{
    public function findById(TenantId $tenantId, ItineraryId $id): ?Itinerary
    {
        $model = $this->baseQuery($tenantId)
            ->where('id', $id->value())
            ->first();

        return $model instanceof ItineraryModel ? $this->toDomain($model) : null;
    }

    public function findBySlug(TenantId $tenantId, Slug $slug, bool $publishedOnly = false): ?Itinerary
    {
        $query = $this->baseQuery($tenantId)->where('slug', $slug->value());

        if ($publishedOnly) {
            $query->where('is_published', true);
        }

        $model = $query->first();

        return $model instanceof ItineraryModel ? $this->toDomain($model) : null;
    }

    /** @return list<Itinerary> */
    public function listForTenant(TenantId $tenantId, bool $publishedOnly = false): array
    {
        $query = $this->baseQuery($tenantId);

        if ($publishedOnly) {
            $query->where('is_published', true);
        }

        /** @var list<Itinerary> $items */
        $items = $query
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (ItineraryModel $model): Itinerary => $this->toDomain($model))
            ->values()
            ->all();

        return $items;
    }

    public function save(Itinerary $itinerary): void
    {
        DB::transaction(static function () use ($itinerary): void {
            $placeIdStrings = array_map(
                static fn (PlaceId $placeId): string => $placeId->value(),
                $itinerary->placeIds,
            );

            if ($placeIdStrings !== []) {
                /** @var list<string> $validIds */
                $validIds = PlaceModel::query()
                    ->withoutGlobalScope(TenantScope::class)
                    ->where('tenant_id', $itinerary->tenantId->value())
                    ->whereIn('id', $placeIdStrings)
                    ->pluck('id')
                    ->all();

                $validLookup = array_fill_keys($validIds, true);
                foreach ($itinerary->placeIds as $placeId) {
                    if (! isset($validLookup[$placeId->value()])) {
                        throw PlaceNotFoundException::forId($placeId);
                    }
                }
            }

            ItineraryModel::query()
                ->withoutGlobalScope(TenantScope::class)
                ->updateOrCreate(
                    [
                        'id' => $itinerary->id->value(),
                        'tenant_id' => $itinerary->tenantId->value(),
                    ],
                    [
                        'slug' => $itinerary->slug->value(),
                        'name' => $itinerary->name,
                        'summary' => $itinerary->summary,
                        'difficulty' => $itinerary->difficulty->value,
                        'duration_minutes' => $itinerary->durationMinutes,
                        'distance_km' => $itinerary->distanceKm,
                        'is_published' => $itinerary->isPublished,
                        'sort_order' => $itinerary->sortOrder,
                    ],
                );

            DB::table('itinerary_place')->where('itinerary_id', $itinerary->id->value())->delete();

            $rows = [];
            foreach ($placeIdStrings as $position => $placeId) {
                $rows[] = [
                    'itinerary_id' => $itinerary->id->value(),
                    'place_id' => $placeId,
                    'position' => $position,
                ];
            }

            if ($rows !== []) {
                DB::table('itinerary_place')->insert($rows);
            }

            $now = now();
            $keepLocales = array_keys($itinerary->translations);
            $deleteTrans = DB::table('itinerary_translations')
                ->where('itinerary_id', $itinerary->id->value());
            if ($keepLocales !== []) {
                $deleteTrans->whereNotIn('locale', $keepLocales);
            }
            $deleteTrans->delete();

            foreach ($itinerary->translations as $translation) {
                DB::table('itinerary_translations')->updateOrInsert(
                    [
                        'itinerary_id' => $itinerary->id->value(),
                        'locale' => $translation->locale,
                    ],
                    [
                        'name' => $translation->name,
                        'summary' => $translation->summary,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ],
                );
            }
        });
    }

    public function delete(TenantId $tenantId, ItineraryId $id): void
    {
        ItineraryModel::query()
            ->where('tenant_id', $tenantId->value())
            ->where('id', $id->value())
            ->delete();
    }

    /**
     * @return Builder<ItineraryModel>
     */
    private function baseQuery(TenantId $tenantId): Builder
    {
        return ItineraryModel::query()
            ->where('tenant_id', $tenantId->value())
            ->with([
                'translations',
                'places' => static function (Relation $relation) use ($tenantId): void {
                    $relation->getQuery()
                        ->where('places.tenant_id', $tenantId->value())
                        ->orderBy('itinerary_place.position');
                },
            ]);
    }

    private function toDomain(ItineraryModel $model): Itinerary
    {
        /** @var list<PlaceId> $placeIds */
        $placeIds = $model->places
            ->map(static fn (PlaceModel $place): PlaceId => PlaceId::fromString($place->id))
            ->values()
            ->all();

        /** @var array<string, ItineraryTranslation> $translations */
        $translations = [];
        foreach ($model->translations as $row) {
            $translations[$row->locale] = new ItineraryTranslation(
                locale: $row->locale,
                name: $row->name,
                summary: $row->summary,
            );
        }

        return new Itinerary(
            id: ItineraryId::fromString($model->id),
            tenantId: TenantId::fromString($model->tenant_id),
            slug: Slug::fromString($model->slug),
            name: $model->name,
            summary: $model->summary,
            difficulty: ItineraryDifficulty::from($model->difficulty),
            durationMinutes: $model->duration_minutes,
            distanceKm: $model->distance_km,
            isPublished: $model->is_published,
            sortOrder: $model->sort_order,
            placeIds: $placeIds,
            translations: $translations,
        );
    }
}
