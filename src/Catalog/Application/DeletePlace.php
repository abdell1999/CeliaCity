<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Application;

use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class DeletePlace
{
    public function __construct(
        private PlaceRepository $places,
    ) {}

    public function execute(TenantId $tenantId, PlaceId $id): void
    {
        if ($this->places->findById($tenantId, $id) === null) {
            throw PlaceNotFoundException::forId($id);
        }

        $this->places->delete($tenantId, $id);
    }
}
