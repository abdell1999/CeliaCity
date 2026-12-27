<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;

final readonly class TenantSettings
{
    /** @param list<string> $featuredPlaceIds */
    public function __construct(
        public string $shortDescription,
        public string $longDescription,
        public string $history,
        public EmailAddress $contactEmail,
        public float $mapCenterLat,
        public float $mapCenterLng,
        public int $mapZoom = 15,
        public bool $commentModeration = true,
        public ?string $seoTitle = null,
        public ?string $seoDescription = null,
        public ?string $ownerName = null,
        public ?string $logoPath = null,
        public ?string $faviconPath = null,
        public ?string $coverPath = null,
        public ?string $secondaryCoverPath = null,
        public array $featuredPlaceIds = [],
    ) {
        new Coordinates($mapCenterLat, $mapCenterLng);

        if ($mapZoom < 1 || $mapZoom > 20) {
            throw InvalidValueObjectException::because('Map zoom must be between 1 and 20.');
        }
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'shortDescription' => $this->shortDescription,
            'longDescription' => $this->longDescription,
            'history' => $this->history,
            'contactEmail' => $this->contactEmail->value(),
            'mapCenterLat' => $this->mapCenterLat,
            'mapCenterLng' => $this->mapCenterLng,
            'mapZoom' => $this->mapZoom,
            'commentModeration' => $this->commentModeration,
            'seoTitle' => $this->seoTitle,
            'seoDescription' => $this->seoDescription,
            'ownerName' => $this->ownerName,
            'logoPath' => $this->logoPath,
            'faviconPath' => $this->faviconPath,
            'coverPath' => $this->coverPath,
            'secondaryCoverPath' => $this->secondaryCoverPath,
            'featuredPlaceIds' => $this->featuredPlaceIds,
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            shortDescription: self::stringValue($data, 'shortDescription'),
            longDescription: self::stringValue($data, 'longDescription'),
            history: self::stringValue($data, 'history'),
            contactEmail: EmailAddress::fromString(self::stringValue($data, 'contactEmail')),
            mapCenterLat: self::floatValue($data, 'mapCenterLat'),
            mapCenterLng: self::floatValue($data, 'mapCenterLng'),
            mapZoom: self::intValue($data, 'mapZoom', 15),
            commentModeration: self::boolValue($data, 'commentModeration', true),
            seoTitle: self::nullableStringValue($data, 'seoTitle'),
            seoDescription: self::nullableStringValue($data, 'seoDescription'),
            ownerName: self::nullableStringValue($data, 'ownerName'),
            logoPath: self::nullableStringValue($data, 'logoPath'),
            faviconPath: self::nullableStringValue($data, 'faviconPath'),
            coverPath: self::nullableStringValue($data, 'coverPath'),
            secondaryCoverPath: self::nullableStringValue($data, 'secondaryCoverPath'),
            featuredPlaceIds: self::stringListValue($data, 'featuredPlaceIds'),
        );
    }

    /** @param array<string, mixed> $data */
    private static function stringValue(array $data, string $key, string $default = ''): string
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return $default;
        }

        if (! is_string($data[$key])) {
            throw InvalidValueObjectException::because(sprintf('Tenant setting "%s" must be a string.', $key));
        }

        return $data[$key];
    }

    /** @param array<string, mixed> $data */
    private static function nullableStringValue(array $data, string $key): ?string
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return null;
        }

        if (! is_string($data[$key])) {
            throw InvalidValueObjectException::because(sprintf('Tenant setting "%s" must be a string or null.', $key));
        }

        return $data[$key];
    }

    /** @param array<string, mixed> $data */
    private static function floatValue(array $data, string $key, float $default = 0.0): float
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return $default;
        }

        if (! is_int($data[$key]) && ! is_float($data[$key])) {
            throw InvalidValueObjectException::because(sprintf('Tenant setting "%s" must be numeric.', $key));
        }

        return (float) $data[$key];
    }

    /** @param array<string, mixed> $data */
    private static function intValue(array $data, string $key, int $default): int
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return $default;
        }

        if (! is_int($data[$key])) {
            throw InvalidValueObjectException::because(sprintf('Tenant setting "%s" must be an integer.', $key));
        }

        return $data[$key];
    }

    /** @param array<string, mixed> $data */
    private static function boolValue(array $data, string $key, bool $default): bool
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return $default;
        }

        if (! is_bool($data[$key])) {
            throw InvalidValueObjectException::because(sprintf('Tenant setting "%s" must be a boolean.', $key));
        }

        return $data[$key];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private static function stringListValue(array $data, string $key): array
    {
        if (! array_key_exists($key, $data) || $data[$key] === null) {
            return [];
        }

        if (! is_array($data[$key])) {
            throw InvalidValueObjectException::because(sprintf('Tenant setting "%s" must be a list of strings.', $key));
        }

        $result = [];

        foreach ($data[$key] as $item) {
            if (! is_string($item)) {
                throw InvalidValueObjectException::because(sprintf('Tenant setting "%s" must contain only strings.', $key));
            }

            $result[] = $item;
        }

        return $result;
    }
}
