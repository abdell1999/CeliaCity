<?php

declare(strict_types=1);

namespace CeliaCity\Media\Domain;

use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

interface MediaRepository
{
    public function findById(TenantId $tenantId, MediaId $id): ?MediaAsset;

    /**
     * @return list<MediaAsset>
     */
    public function listForTenant(TenantId $tenantId, ?MediaKind $kind = null): array;

    /**
     * @return list<MediaAsset>
     */
    public function listForPlace(TenantId $tenantId, PlaceId $placeId): array;

    public function save(MediaAsset $asset): void;

    public function delete(TenantId $tenantId, MediaId $id): void;
}
