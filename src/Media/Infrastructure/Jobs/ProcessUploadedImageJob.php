<?php

declare(strict_types=1);

namespace CeliaCity\Media\Infrastructure\Jobs;

use CeliaCity\Media\Domain\MediaId;
use CeliaCity\Media\Domain\MediaKind;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\ImageManager;

final class ProcessUploadedImageJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $tenantId,
        public readonly string $mediaId,
    ) {}

    public function handle(
        TenantRepository $tenants,
        TenantContext $context,
        MediaRepository $media,
    ): void {
        try {
            try {
                $tenantId = TenantId::fromString($this->tenantId);
            } catch (InvalidValueObjectException) {
                return;
            }

            $tenant = $tenants->findById($tenantId);

            if ($tenant === null || ! $tenant->status->isAccessible()) {
                return;
            }

            $context->set($tenant);

            try {
                $mediaId = MediaId::fromString($this->mediaId);
            } catch (InvalidValueObjectException) {
                return;
            }

            $asset = $media->findById($tenant->id, $mediaId);

            if ($asset === null || $asset->kind !== MediaKind::Image) {
                return;
            }

            $disk = Storage::disk($asset->disk);
            $bytes = $disk->get($asset->path);

            if (! is_string($bytes) || $bytes === '') {
                return;
            }

            $maxDimension = $this->readPositiveIntConfig('media.max_dimension', 2400);
            $thumbnailWidth = $this->readPositiveIntConfig('media.thumbnail_width', 640);
            $webpQuality = $this->readPositiveIntConfig('media.webp_quality', 82);

            $images = new ImageManager(new GdDriver);

            // Re-encoding from decoded pixel data strips EXIF/metadata and neutralizes polyglot payloads.
            $mainImage = $images->read($bytes)->scaleDown(width: $maxDimension, height: $maxDimension);
            $encodedMain = $mainImage->toWebp(quality: $webpQuality);
            $mainBytes = $encodedMain->toString();
            $width = $mainImage->width();
            $height = $mainImage->height();

            $thumbImage = $mainImage->scaleDown(width: $thumbnailWidth);
            $encodedThumb = $thumbImage->toWebp(quality: $webpQuality);
            $thumbBytes = $encodedThumb->toString();

            $newPath = sprintf('tenants/%s/media/%s.webp', $tenant->id->value(), $asset->id->value());
            $thumbnailPath = sprintf('tenants/%s/media/%s_thumb.webp', $tenant->id->value(), $asset->id->value());

            $disk->put($newPath, $mainBytes);
            $disk->put($thumbnailPath, $thumbBytes);

            $oldPath = $asset->path;
            $updated = $asset->withProcessedImage(
                path: $newPath,
                thumbnailPath: $thumbnailPath,
                mimeType: 'image/webp',
                sizeBytes: strlen($mainBytes),
                width: $width,
                height: $height,
            );

            $media->save($updated);

            if ($oldPath !== $newPath) {
                $disk->delete($oldPath);
            }
        } finally {
            $context->clear();
        }
    }

    private function readPositiveIntConfig(string $key, int $default): int
    {
        $configured = config($key, $default);

        return is_numeric($configured) && (int) $configured > 0
            ? (int) $configured
            : $default;
    }
}
