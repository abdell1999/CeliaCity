<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Application;

use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class GetPlaceBySlug
{
    public function __construct(
        private PlaceRepository $places,
    ) {}

    public function execute(TenantId $tenantId, Slug $slug, bool $publishedOnly = true): Place
    {
        $place = $publishedOnly
            ? $this->places->findPublishedBySlug($tenantId, $slug)
            : $this->places->findBySlug($tenantId, $slug);

        if ($place === null) {
            throw PlaceNotFoundException::forSlug($slug);
        }

        return $place;
    }
}
