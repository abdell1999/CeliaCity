<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

interface PlaceRepository
{
    public function findById(TenantId $tenantId, PlaceId $id): ?Place;

    public function findPublishedBySlug(TenantId $tenantId, Slug $slug): ?Place;

    public function findBySlug(TenantId $tenantId, Slug $slug): ?Place;

    /**
     * @return list<Place>
     */
    public function listForTenant(
        TenantId $tenantId,
        ?PlaceStatus $status = null,
        ?CategoryId $categoryId = null,
        ?bool $featuredOnly = null,
    ): array;

    public function save(Place $place): void;

    public function delete(TenantId $tenantId, PlaceId $id): void;
}
