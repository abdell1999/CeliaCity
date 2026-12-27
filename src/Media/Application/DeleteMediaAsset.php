<?php

declare(strict_types=1);

namespace CeliaCity\Media\Application;

use CeliaCity\Media\Domain\Exception\MediaNotFoundException;
use CeliaCity\Media\Domain\MediaId;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Media\Domain\MediaStorage;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class DeleteMediaAsset
{
    public function __construct(
        private MediaRepository $media,
        private MediaStorage $storage,
    ) {}

    public function execute(TenantId $tenantId, MediaId $id): void
    {
        $asset = $this->media->findById($tenantId, $id);

        if ($asset === null) {
            throw MediaNotFoundException::forId($id);
        }

        $this->media->delete($tenantId, $id);

        $this->storage->delete($asset->disk, $asset->path);

        if ($asset->thumbnailPath !== null) {
            $this->storage->delete($asset->disk, $asset->thumbnailPath);
        }
    }
}
