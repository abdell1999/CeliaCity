<?php

declare(strict_types=1);

namespace CeliaCity\Media\Application;

use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Media\Domain\MediaAsset;
use CeliaCity\Media\Domain\MediaId;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class RegisterMediaAsset
{
    public function __construct(
        private IdGenerator $ids,
        private MediaRepository $media,
        private PlaceRepository $places,
    ) {}

    public function execute(TenantId $tenantId, RegisterMediaAssetInput $input): MediaAsset
    {
        $placeId = null;

        if ($input->placeId !== null) {
            $placeId = PlaceId::fromString($input->placeId);

            if ($this->places->findById($tenantId, $placeId) === null) {
                throw PlaceNotFoundException::forId($placeId);
            }
        }

        $asset = new MediaAsset(
            id: MediaId::fromString($this->ids->next()),
            tenantId: $tenantId,
            placeId: $placeId,
            disk: $input->disk,
            path: $input->path,
            thumbnailPath: $input->thumbnailPath,
            originalName: $input->originalName,
            mimeType: $input->mimeType,
            sizeBytes: $input->sizeBytes,
            width: $input->width,
            height: $input->height,
            altText: $input->altText,
            kind: $input->kind,
            sortOrder: $input->sortOrder,
        );

        $this->media->save($asset);

        return $asset;
    }
}
