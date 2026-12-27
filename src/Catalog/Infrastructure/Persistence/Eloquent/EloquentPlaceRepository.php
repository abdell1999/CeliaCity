<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Infrastructure\Persistence\Eloquent;

use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\Exception\CategoryNotFoundException;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Catalog\Domain\PlaceTranslation;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;

final class EloquentPlaceRepository implements PlaceRepository
{
    public function findById(TenantId $tenantId, PlaceId $id): ?Place
    {
        $model = $this->baseQuery($tenantId)
            ->where('id', $id->value())
            ->first();

        return $model instanceof PlaceModel ? $this->toDomain($model) : null;
    }

    public function findPublishedBySlug(TenantId $tenantId, Slug $slug): ?Place
    {
        $model = $this->baseQuery($tenantId)
            ->where('slug', $slug->value())
            ->where('status', PlaceStatus::Published->value)
            ->first();

        return $model instanceof PlaceModel ? $this->toDomain($model) : null;
    }

    public function findBySlug(TenantId $tenantId, Slug $slug): ?Place
    {
        $model = $this->baseQuery($tenantId)
            ->where('slug', $slug->value())
            ->first();

        return $model instanceof PlaceModel ? $this->toDomain($model) : null;
    }

    /** @return list<Place> */
    public function listForTenant(
        TenantId $tenantId,
        ?PlaceStatus $status = null,
        ?CategoryId $categoryId = null,
        ?bool $featuredOnly = null,
    ): array {
        $query = $this->baseQuery($tenantId);

        if ($status !== null) {
            $query->where('status', $status->value);
        }

        if ($featuredOnly !== null) {
            $query->where('is_featured', $featuredOnly);
        }

        if ($categoryId !== null) {
            $query->whereHas('categories', static function (Builder $categories) use ($tenantId, $categoryId): void {
                $categories
                    ->where('categories.id', $categoryId->value())
                    ->where('categories.tenant_id', $tenantId->value());
            });
        }

        /** @var list<Place> $places */
        $places = $query
            ->orderBy('sort_order')
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (PlaceModel $model): Place => $this->toDomain($model))
            ->values()
            ->all();

        return $places;
    }

    public function save(Place $place): void
    {
        DB::transaction(static function () use ($place): void {
            $categoryIdStrings = array_map(
                static fn (CategoryId $categoryId): string => $categoryId->value(),
                $place->categoryIds,
            );

            if ($categoryIdStrings !== []) {
                /** @var list<string> $validIds */
                $validIds = CategoryModel::query()
                    ->withoutGlobalScope(TenantScope::class)
                    ->where('tenant_id', $place->tenantId->value())
                    ->whereIn('id', $categoryIdStrings)
                    ->pluck('id')
                    ->all();

                $validLookup = array_fill_keys($validIds, true);

                foreach ($place->categoryIds as $categoryId) {
                    if (! isset($validLookup[$categoryId->value()])) {
                        throw CategoryNotFoundException::forId($categoryId);
                    }
                }
            }

            /** @var PlaceModel $model */
            $model = PlaceModel::query()
                ->withoutGlobalScope(TenantScope::class)
                ->updateOrCreate(
                    [
                        'id' => $place->id->value(),
                        'tenant_id' => $place->tenantId->value(),
                    ],
                    [
                        'slug' => $place->slug->value(),
                        'name' => $place->name,
                        'summary' => $place->summary,
                        'description_html' => $place->descriptionHtml,
                        'latitude' => $place->coordinates->latitude(),
                        'longitude' => $place->coordinates->longitude(),
                        'phone' => $place->phone,
                        'address' => $place->address,
                        'website' => $place->website,
                        'opening_hours' => $place->openingHours,
                        'admission_info' => $place->admissionInfo,
                        'wheelchair_accessible' => $place->wheelchairAccessible,
                        'has_parking' => $place->hasParking,
                        'has_audio_guide' => $place->hasAudioGuide,
                        'is_featured' => $place->isFeatured,
                        'status' => $place->status->value,
                        'sort_order' => $place->sortOrder,
                    ],
                );

            $model->categories()->sync($categoryIdStrings);

            $now = now();
            $keepLocales = array_keys($place->translations);

            $deleteQuery = DB::table('place_translations')
                ->where('place_id', $place->id->value());

            if ($keepLocales !== []) {
                $deleteQuery->whereNotIn('locale', $keepLocales);
            }

            $deleteQuery->delete();

            foreach ($place->translations as $translation) {
                DB::table('place_translations')->updateOrInsert(
                    [
                        'place_id' => $place->id->value(),
                        'locale' => $translation->locale,
                    ],
                    [
                        'name' => $translation->name,
                        'summary' => $translation->summary,
                        'description_html' => $translation->descriptionHtml,
                        'updated_at' => $now,
                        'created_at' => $now,
                    ],
                );
            }
        });
    }

    public function delete(TenantId $tenantId, PlaceId $id): void
    {
        PlaceModel::query()
            ->where('tenant_id', $tenantId->value())
            ->where('id', $id->value())
            ->delete();
    }

    /**
     * @return Builder<PlaceModel>
     */
    private function baseQuery(TenantId $tenantId): Builder
    {
        return PlaceModel::query()
            ->where('tenant_id', $tenantId->value())
            ->with([
                'translations',
                'categories' => static function (Relation $relation) use ($tenantId): void {
                    $relation->getQuery()
                        ->where('categories.tenant_id', $tenantId->value())
                        ->orderBy('categories.sort_order')
                        ->orderBy('categories.name')
                        ->orderBy('categories.id');
                },
            ]);
    }

    private function toDomain(PlaceModel $model): Place
    {
        /** @var list<CategoryId> $categoryIds */
        $categoryIds = $model->categories
            ->map(static fn (CategoryModel $category): CategoryId => CategoryId::fromString($category->id))
            ->values()
            ->all();

        /** @var array<string, PlaceTranslation> $translations */
        $translations = [];
        foreach ($model->translations as $row) {
            $translations[$row->locale] = new PlaceTranslation(
                locale: $row->locale,
                name: $row->name,
                summary: $row->summary,
                descriptionHtml: $row->description_html,
            );
        }

        return new Place(
            id: PlaceId::fromString($model->id),
            tenantId: TenantId::fromString($model->tenant_id),
            slug: Slug::fromString($model->slug),
            name: $model->name,
            summary: $model->summary,
            descriptionHtml: $model->description_html,
            coordinates: new Coordinates($model->latitude, $model->longitude),
            phone: $model->phone,
            address: $model->address,
            website: $model->website,
            isFeatured: $model->is_featured,
            status: PlaceStatus::from($model->status),
            sortOrder: $model->sort_order,
            categoryIds: $categoryIds,
            translations: $translations,
            openingHours: $model->opening_hours,
            admissionInfo: $model->admission_info,
            wheelchairAccessible: $model->wheelchair_accessible,
            hasParking: $model->has_parking,
            hasAudioGuide: $model->has_audio_guide,
        );
    }
}
