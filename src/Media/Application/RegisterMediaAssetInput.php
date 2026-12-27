<?php

declare(strict_types=1);

namespace CeliaCity\Media\Application;

use CeliaCity\Media\Domain\MediaKind;

final readonly class RegisterMediaAssetInput
{
    public function __construct(
        public ?string $placeId,
        public string $disk,
        public string $path,
        public ?string $thumbnailPath,
        public string $originalName,
        public string $mimeType,
        public int $sizeBytes,
        public ?int $width,
        public ?int $height,
        public string $altText,
        public MediaKind $kind,
        public int $sortOrder = 0,
    ) {}
}
