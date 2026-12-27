<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Application;

use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class ListPlaces
{
    public function __construct(
        private PlaceRepository $places,
    ) {}

    /**
     * @return list<Place>
     */
    public function execute(
        TenantId $tenantId,
        ?PlaceStatus $status = null,
        ?CategoryId $categoryId = null,
        ?bool $featuredOnly = null,
    ): array {
        return $this->places->listForTenant($tenantId, $status, $categoryId, $featuredOnly);
    }
}
