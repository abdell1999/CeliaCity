<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Application;

use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class ChangePlaceStatus
{
    public function __construct(
        private PlaceRepository $places,
    ) {}

    public function execute(TenantId $tenantId, PlaceId $id, PlaceStatus $target): Place
    {
        $existing = $this->places->findById($tenantId, $id);

        if ($existing === null) {
            throw PlaceNotFoundException::forId($id);
        }

        $updated = $existing->changeStatus($target);

        if ($updated !== $existing) {
            $this->places->save($updated);
        }

        return $updated;
    }
}
