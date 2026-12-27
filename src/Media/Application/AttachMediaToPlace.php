<?php

declare(strict_types=1);

namespace CeliaCity\Media\Application;

use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Media\Domain\Exception\MediaNotFoundException;
use CeliaCity\Media\Domain\MediaAsset;
use CeliaCity\Media\Domain\MediaId;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class AttachMediaToPlace
{
    public function __construct(
        private MediaRepository $media,
        private PlaceRepository $places,
    ) {}

    public function execute(
        TenantId $tenantId,
        MediaId $mediaId,
        PlaceId $placeId,
        int $sortOrder = 0,
    ): MediaAsset {
        $asset = $this->media->findById($tenantId, $mediaId);

        if ($asset === null) {
            throw MediaNotFoundException::forId($mediaId);
        }

        if ($this->places->findById($tenantId, $placeId) === null) {
            throw PlaceNotFoundException::forId($placeId);
        }

        $updated = $asset->attachToPlace($placeId, $sortOrder);

        $this->media->save($updated);

        return $updated;
    }
}
