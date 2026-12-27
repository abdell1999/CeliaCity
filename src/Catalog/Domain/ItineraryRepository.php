<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

interface ItineraryRepository
{
    public function findById(TenantId $tenantId, ItineraryId $id): ?Itinerary;

    public function findBySlug(TenantId $tenantId, Slug $slug, bool $publishedOnly = false): ?Itinerary;

    /** @return list<Itinerary> */
    public function listForTenant(TenantId $tenantId, bool $publishedOnly = false): array;

    public function save(Itinerary $itinerary): void;

    public function delete(TenantId $tenantId, ItineraryId $id): void;
}
