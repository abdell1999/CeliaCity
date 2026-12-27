<?php

declare(strict_types=1);

namespace CeliaCity\Media\Infrastructure\Upload;

use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Media\Application\RegisterMediaAsset;
use CeliaCity\Media\Application\RegisterMediaAssetInput;
use CeliaCity\Media\Domain\MediaAsset;
use CeliaCity\Media\Domain\MediaKind;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

final readonly class SecureImageUploader
{
    /** @var array<string, string> */
    private const array MIME_EXTENSION_MAP = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/avif' => 'avif',
    ];

    public function __construct(
        private RegisterMediaAsset $registerMedia,
        private IdGenerator $ids,
    ) {}

    public function upload(
        UploadedFile $file,
        TenantId $tenantId,
        string $altText,
        ?PlaceId $placeId = null,
    ): MediaAsset {
        if (! $file->isValid()) {
            throw InvalidValueObjectException::because('Uploaded image file is invalid.');
        }

        $realPath = $file->getRealPath();

        if (! is_string($realPath) || $realPath === '' || ! is_file($realPath)) {
            throw InvalidValueObjectException::because('Uploaded image file is unreadable.');
        }

        $maxBytes = $this->maxImageBytes();
        $sizeBytes = filesize($realPath);

        if (! is_int($sizeBytes) || $sizeBytes <= 0) {
            throw InvalidValueObjectException::because('Uploaded image file cannot be empty.');
        }

        if ($sizeBytes > $maxBytes) {
            throw InvalidValueObjectException::because('Uploaded image exceeds the maximum allowed size.');
        }

        $allowedMimes = $this->allowedImageMimes();
        $detectedMime = $this->detectRealMime($realPath);

        if (! in_array($detectedMime, $allowedMimes, true)) {
            throw InvalidValueObjectException::because('Uploaded file MIME type is not allowed.');
        }

        $imageInfo = @getimagesize($realPath);

        if (! is_array($imageInfo)) {
            throw InvalidValueObjectException::because('Uploaded file is not a valid image.');
        }

        $width = $imageInfo[0];
        $height = $imageInfo[1];
        $infoMime = strtolower(trim($imageInfo['mime']));

        if ($width <= 0 || $height <= 0 || ! in_array($infoMime, $allowedMimes, true) || $infoMime !== $detectedMime) {
            throw InvalidValueObjectException::because('Uploaded file failed image integrity verification.');
        }

        $extension = self::MIME_EXTENSION_MAP[$detectedMime] ?? null;

        if ($extension === null) {
            throw InvalidValueObjectException::because('Uploaded image format is unsupported.');
        }

        $originalName = $this->sanitizeOriginalName($file->getClientOriginalName(), $extension);
        $disk = $this->disk();
        $directory = sprintf('tenants/%s/media', $tenantId->value());
        $filename = sprintf('%s.%s', $this->ids->next(), $extension);

        $storedPath = Storage::disk($disk)->putFileAs($directory, $file, $filename);

        if (! is_string($storedPath) || $storedPath === '') {
            throw InvalidValueObjectException::because('Uploaded image could not be stored.');
        }

        try {
            return $this->registerMedia->execute($tenantId, new RegisterMediaAssetInput(
                placeId: $placeId?->value(),
                disk: $disk,
                path: $storedPath,
                thumbnailPath: null,
                originalName: $originalName,
                mimeType: $detectedMime,
                sizeBytes: $sizeBytes,
                width: $width,
                height: $height,
                altText: $altText,
                kind: MediaKind::Image,
            ));
        } catch (Throwable $exception) {
            Storage::disk($disk)->delete($storedPath);

            throw $exception;
        }
    }

    private function detectRealMime(string $realPath): string
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($realPath);

        if (! is_string($mime) || $mime === '') {
            throw InvalidValueObjectException::because('Unable to inspect uploaded file MIME type.');
        }

        return strtolower(trim($mime));
    }

    private function sanitizeOriginalName(string $clientName, string $fallbackExtension): string
    {
        $normalized = str_replace('\\', '/', $clientName);
        $base = basename($normalized);
        $stripped = preg_replace('/[\x00-\x1F\x7F]/', '', $base);
        $sanitized = is_string($stripped) ? $stripped : '';
        $sanitized = str_replace(['/', '\\'], '', $sanitized);
        $sanitized = trim($sanitized);
        $sanitized = mb_substr($sanitized, 0, 255);

        if ($sanitized === '' || $sanitized === '.' || $sanitized === '..') {
            return 'upload.'.$fallbackExtension;
        }

        return $sanitized;
    }

    private function disk(): string
    {
        $configured = config('media.disk', 'public');

        return is_string($configured) && trim($configured) !== '' ? trim($configured) : 'public';
    }

    private function maxImageBytes(): int
    {
        $configured = config('media.max_image_bytes', 8 * 1024 * 1024);

        return is_numeric($configured) && (int) $configured > 0
            ? (int) $configured
            : 8 * 1024 * 1024;
    }

    /**
     * @return list<string>
     */
    private function allowedImageMimes(): array
    {
        $configured = config('media.allowed_image_mimes', array_keys(self::MIME_EXTENSION_MAP));

        if (! is_array($configured)) {
            return array_keys(self::MIME_EXTENSION_MAP);
        }

        $mimes = [];

        foreach ($configured as $mime) {
            if (is_string($mime) && trim($mime) !== '') {
                $mimes[] = strtolower(trim($mime));
            }
        }

        return $mimes;
    }
}
