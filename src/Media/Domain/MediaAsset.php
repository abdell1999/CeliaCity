<?php

declare(strict_types=1);

namespace CeliaCity\Media\Domain;

use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class MediaAsset
{
    public string $disk;

    public string $path;

    public ?string $thumbnailPath;

    public string $originalName;

    public string $mimeType;

    public string $altText;

    public function __construct(
        public MediaId $id,
        public TenantId $tenantId,
        public ?PlaceId $placeId,
        string $disk,
        string $path,
        ?string $thumbnailPath,
        string $originalName,
        string $mimeType,
        public int $sizeBytes,
        public ?int $width,
        public ?int $height,
        string $altText,
        public MediaKind $kind,
        public int $sortOrder = 0,
    ) {
        $this->disk = $this->validateDisk($disk);
        $this->path = $this->validateRelativePath($path, 'Media path');
        $this->thumbnailPath = $thumbnailPath !== null && trim($thumbnailPath) !== ''
            ? $this->validateRelativePath($thumbnailPath, 'Media thumbnail path')
            : null;
        $this->originalName = $this->validateOriginalName($originalName);
        $this->mimeType = $this->validateMimeType($mimeType, $kind);
        $this->altText = $this->validateAltText($altText);

        if ($sizeBytes < 0) {
            throw InvalidValueObjectException::because('Media size cannot be negative.');
        }

        if ($width !== null && $width <= 0) {
            throw InvalidValueObjectException::because('Media width must be positive.');
        }

        if ($height !== null && $height <= 0) {
            throw InvalidValueObjectException::because('Media height must be positive.');
        }
    }

    public function attachToPlace(PlaceId $placeId, int $sortOrder): self
    {
        return new self(
            id: $this->id,
            tenantId: $this->tenantId,
            placeId: $placeId,
            disk: $this->disk,
            path: $this->path,
            thumbnailPath: $this->thumbnailPath,
            originalName: $this->originalName,
            mimeType: $this->mimeType,
            sizeBytes: $this->sizeBytes,
            width: $this->width,
            height: $this->height,
            altText: $this->altText,
            kind: $this->kind,
            sortOrder: $sortOrder,
        );
    }

    public function detachFromPlace(): self
    {
        return new self(
            id: $this->id,
            tenantId: $this->tenantId,
            placeId: null,
            disk: $this->disk,
            path: $this->path,
            thumbnailPath: $this->thumbnailPath,
            originalName: $this->originalName,
            mimeType: $this->mimeType,
            sizeBytes: $this->sizeBytes,
            width: $this->width,
            height: $this->height,
            altText: $this->altText,
            kind: $this->kind,
            sortOrder: $this->sortOrder,
        );
    }

    public function withSortOrder(int $sortOrder): self
    {
        return new self(
            id: $this->id,
            tenantId: $this->tenantId,
            placeId: $this->placeId,
            disk: $this->disk,
            path: $this->path,
            thumbnailPath: $this->thumbnailPath,
            originalName: $this->originalName,
            mimeType: $this->mimeType,
            sizeBytes: $this->sizeBytes,
            width: $this->width,
            height: $this->height,
            altText: $this->altText,
            kind: $this->kind,
            sortOrder: $sortOrder,
        );
    }

    public function withAltText(string $altText): self
    {
        return new self(
            id: $this->id,
            tenantId: $this->tenantId,
            placeId: $this->placeId,
            disk: $this->disk,
            path: $this->path,
            thumbnailPath: $this->thumbnailPath,
            originalName: $this->originalName,
            mimeType: $this->mimeType,
            sizeBytes: $this->sizeBytes,
            width: $this->width,
            height: $this->height,
            altText: $altText,
            kind: $this->kind,
            sortOrder: $this->sortOrder,
        );
    }

    public function withProcessedImage(
        string $path,
        string $thumbnailPath,
        string $mimeType,
        int $sizeBytes,
        int $width,
        int $height,
    ): self {
        return new self(
            id: $this->id,
            tenantId: $this->tenantId,
            placeId: $this->placeId,
            disk: $this->disk,
            path: $path,
            thumbnailPath: $thumbnailPath,
            originalName: $this->originalName,
            mimeType: $mimeType,
            sizeBytes: $sizeBytes,
            width: $width,
            height: $height,
            altText: $this->altText,
            kind: $this->kind,
            sortOrder: $this->sortOrder,
        );
    }

    private function validateDisk(string $disk): string
    {
        $trimmed = trim($disk);

        if ($trimmed === '') {
            throw InvalidValueObjectException::because('Media disk cannot be empty.');
        }

        if (mb_strlen($trimmed) > 32) {
            throw InvalidValueObjectException::because('Media disk cannot exceed 32 characters.');
        }

        return $trimmed;
    }

    private function validateRelativePath(string $path, string $label): string
    {
        $trimmed = trim($path);

        if ($trimmed === '') {
            throw InvalidValueObjectException::because(sprintf('%s cannot be empty.', $label));
        }

        if (mb_strlen($trimmed) > 512) {
            throw InvalidValueObjectException::because(sprintf('%s cannot exceed 512 characters.', $label));
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            throw InvalidValueObjectException::because(sprintf('%s cannot contain control characters.', $label));
        }

        if (str_starts_with($trimmed, '/') || str_starts_with($trimmed, '\\')) {
            throw InvalidValueObjectException::because(sprintf('%s must be a relative path.', $label));
        }

        if (str_contains($trimmed, '..')) {
            throw InvalidValueObjectException::because(sprintf('%s cannot contain path traversal segments.', $label));
        }

        return $trimmed;
    }

    private function validateOriginalName(string $originalName): string
    {
        $trimmed = trim($originalName);

        if ($trimmed === '') {
            throw InvalidValueObjectException::because('Media original name cannot be empty.');
        }

        if (mb_strlen($trimmed) > 255) {
            throw InvalidValueObjectException::because('Media original name cannot exceed 255 characters.');
        }

        if (preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            throw InvalidValueObjectException::because('Media original name cannot contain control characters.');
        }

        if (str_contains($trimmed, '/') || str_contains($trimmed, '\\')) {
            throw InvalidValueObjectException::because('Media original name must be a basename without directory separators.');
        }

        if ($trimmed === '.' || $trimmed === '..') {
            throw InvalidValueObjectException::because('Media original name is invalid.');
        }

        return $trimmed;
    }

    private function validateMimeType(string $mimeType, MediaKind $kind): string
    {
        $normalized = strtolower(trim($mimeType));

        if ($normalized === '') {
            throw InvalidValueObjectException::because('Media MIME type cannot be empty.');
        }

        if (mb_strlen($normalized) > 64) {
            throw InvalidValueObjectException::because('Media MIME type cannot exceed 64 characters.');
        }

        $expectedPrefix = $kind->mimePrefix();

        if (! str_starts_with($normalized, $expectedPrefix) || strlen($normalized) <= strlen($expectedPrefix)) {
            throw InvalidValueObjectException::because(
                sprintf('MIME type "%s" is incompatible with media kind "%s".', $normalized, $kind->value),
            );
        }

        return $normalized;
    }

    private function validateAltText(string $altText): string
    {
        $trimmed = trim($altText);

        if (mb_strlen($trimmed) > 255) {
            throw InvalidValueObjectException::because('Media alt text cannot exceed 255 characters.');
        }

        return $trimmed;
    }
}
