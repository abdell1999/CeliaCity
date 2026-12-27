<?php

declare(strict_types=1);

namespace CeliaCity\Media\Infrastructure\Persistence\Eloquent;

use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Infrastructure\Persistence\Eloquent\PlaceModel;
use CeliaCity\Media\Domain\MediaAsset;
use CeliaCity\Media\Domain\MediaId;
use CeliaCity\Media\Domain\MediaKind;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\TenantScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class EloquentMediaRepository implements MediaRepository
{
    public function findById(TenantId $tenantId, MediaId $id): ?MediaAsset
    {
        $model = $this->baseQuery($tenantId)
            ->where('id', $id->value())
            ->first();

        return $model instanceof MediaAssetModel ? $this->toDomain($model) : null;
    }

    /** @return list<MediaAsset> */
    public function listForTenant(TenantId $tenantId, ?MediaKind $kind = null): array
    {
        $query = $this->baseQuery($tenantId);

        if ($kind !== null) {
            $query->where('kind', $kind->value);
        }

        /** @var list<MediaAsset> $assets */
        $assets = $query
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (MediaAssetModel $model): MediaAsset => $this->toDomain($model))
            ->values()
            ->all();

        return $assets;
    }

    /** @return list<MediaAsset> */
    public function listForPlace(TenantId $tenantId, PlaceId $placeId): array
    {
        /** @var list<MediaAsset> $assets */
        $assets = $this->baseQuery($tenantId)
            ->where('place_id', $placeId->value())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (MediaAssetModel $model): MediaAsset => $this->toDomain($model))
            ->values()
            ->all();

        return $assets;
    }

    public function save(MediaAsset $asset): void
    {
        DB::transaction(static function () use ($asset): void {
            if ($asset->placeId !== null) {
                $placeExists = PlaceModel::query()
                    ->withoutGlobalScope(TenantScope::class)
                    ->where('tenant_id', $asset->tenantId->value())
                    ->where('id', $asset->placeId->value())
                    ->exists();

                if (! $placeExists) {
                    throw PlaceNotFoundException::forId($asset->placeId);
                }
            }

            MediaAssetModel::query()
                ->withoutGlobalScope(TenantScope::class)
                ->updateOrCreate(
                    [
                        'id' => $asset->id->value(),
                        'tenant_id' => $asset->tenantId->value(),
                    ],
                    [
                        'place_id' => $asset->placeId?->value(),
                        'disk' => $asset->disk,
                        'path' => $asset->path,
                        'thumbnail_path' => $asset->thumbnailPath,
                        'original_name' => $asset->originalName,
                        'mime_type' => $asset->mimeType,
                        'size_bytes' => $asset->sizeBytes,
                        'width' => $asset->width,
                        'height' => $asset->height,
                        'alt_text' => $asset->altText,
                        'kind' => $asset->kind->value,
                        'sort_order' => $asset->sortOrder,
                    ],
                );
        });
    }

    public function delete(TenantId $tenantId, MediaId $id): void
    {
        MediaAssetModel::query()
            ->where('tenant_id', $tenantId->value())
            ->where('id', $id->value())
            ->delete();
    }

    /**
     * @return Builder<MediaAssetModel>
     */
    private function baseQuery(TenantId $tenantId): Builder
    {
        return MediaAssetModel::query()
            ->where('tenant_id', $tenantId->value());
    }

    private function toDomain(MediaAssetModel $model): MediaAsset
    {
        return new MediaAsset(
            id: MediaId::fromString($model->id),
            tenantId: TenantId::fromString($model->tenant_id),
            placeId: $model->place_id !== null ? PlaceId::fromString($model->place_id) : null,
            disk: $model->disk,
            path: $model->path,
            thumbnailPath: $model->thumbnail_path,
            originalName: $model->original_name,
            mimeType: $model->mime_type,
            sizeBytes: $model->size_bytes,
            width: $model->width,
            height: $model->height,
            altText: $model->alt_text,
            kind: MediaKind::from($model->kind),
            sortOrder: $model->sort_order,
        );
    }
}
