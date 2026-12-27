<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain;

use CeliaCity\Catalog\Domain\Exception\InvalidPlaceTransitionException;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class Place
{
    public string $name;

    public string $summary;

    public ?string $phone;

    public ?string $address;

    public ?string $website;

    public ?string $openingHours;

    public ?string $admissionInfo;

    /** @var list<CategoryId> */
    public array $categoryIds;

    /** @var array<string, PlaceTranslation> */
    public array $translations;

    /**
     * @param  list<CategoryId>  $categoryIds
     * @param  array<string, PlaceTranslation>  $translations
     */
    public function __construct(
        public PlaceId $id,
        public TenantId $tenantId,
        public Slug $slug,
        string $name,
        string $summary,
        public string $descriptionHtml,
        public Coordinates $coordinates,
        ?string $phone = null,
        ?string $address = null,
        ?string $website = null,
        public bool $isFeatured = false,
        public PlaceStatus $status = PlaceStatus::Draft,
        public int $sortOrder = 0,
        array $categoryIds = [],
        array $translations = [],
        ?string $openingHours = null,
        ?string $admissionInfo = null,
        public bool $wheelchairAccessible = false,
        public bool $hasParking = false,
        public bool $hasAudioGuide = false,
    ) {
        $trimmedName = trim($name);

        if ($trimmedName === '') {
            throw InvalidValueObjectException::because('Place name cannot be empty.');
        }

        if (mb_strlen($trimmedName) > 180) {
            throw InvalidValueObjectException::because('Place name cannot exceed 180 characters.');
        }

        $trimmedSummary = trim($summary);

        if ($trimmedSummary === '') {
            throw InvalidValueObjectException::because('Place summary cannot be empty.');
        }

        if (mb_strlen($trimmedSummary) > 320) {
            throw InvalidValueObjectException::because('Place summary cannot exceed 320 characters.');
        }

        $normalizedPhone = $this->normalizeOptionalString($phone, 32, 'Place phone');
        $normalizedAddress = $this->normalizeOptionalString($address, 255, 'Place address');
        $normalizedWebsite = $this->normalizeWebsite($website);
        $normalizedOpeningHours = $this->normalizeOptionalString($openingHours, 255, 'Place opening hours');
        $normalizedAdmissionInfo = $this->normalizeOptionalString($admissionInfo, 160, 'Place admission info');

        $uniqueCategoryIds = [];
        $seen = [];

        foreach ($categoryIds as $categoryId) {
            $key = $categoryId->value();

            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $uniqueCategoryIds[] = $categoryId;
            }
        }

        $this->name = $trimmedName;
        $this->summary = $trimmedSummary;
        $this->phone = $normalizedPhone;
        $this->address = $normalizedAddress;
        $this->website = $normalizedWebsite;
        $this->openingHours = $normalizedOpeningHours;
        $this->admissionInfo = $normalizedAdmissionInfo;
        $normalizedTranslations = [];
        foreach ($translations as $translation) {
            $normalizedTranslations[$translation->locale] = $translation;
        }

        $this->categoryIds = $uniqueCategoryIds;
        $this->translations = $normalizedTranslations;
    }

    public function changeStatus(PlaceStatus $target): self
    {
        if (! $this->status->canTransitionTo($target)) {
            throw InvalidPlaceTransitionException::fromTo($this->status, $target);
        }

        if ($this->status === $target) {
            return $this;
        }

        return new self(
            id: $this->id,
            tenantId: $this->tenantId,
            slug: $this->slug,
            name: $this->name,
            summary: $this->summary,
            descriptionHtml: $this->descriptionHtml,
            coordinates: $this->coordinates,
            phone: $this->phone,
            address: $this->address,
            website: $this->website,
            isFeatured: $this->isFeatured,
            status: $target,
            sortOrder: $this->sortOrder,
            categoryIds: $this->categoryIds,
            translations: $this->translations,
            openingHours: $this->openingHours,
            admissionInfo: $this->admissionInfo,
            wheelchairAccessible: $this->wheelchairAccessible,
            hasParking: $this->hasParking,
            hasAudioGuide: $this->hasAudioGuide,
        );
    }

    private function normalizeOptionalString(?string $value, int $maxLength, string $label): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        if (mb_strlen($trimmed) > $maxLength) {
            throw InvalidValueObjectException::because(
                sprintf('%s cannot exceed %d characters.', $label, $maxLength),
            );
        }

        return $trimmed;
    }

    private function normalizeWebsite(?string $website): ?string
    {
        $trimmed = $this->normalizeOptionalString($website, 512, 'Place website');

        if ($trimmed === null) {
            return null;
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL) === false) {
            throw InvalidValueObjectException::because(
                sprintf('Invalid website URL: "%s".', $trimmed),
            );
        }

        $scheme = parse_url($trimmed, PHP_URL_SCHEME);
        $host = parse_url($trimmed, PHP_URL_HOST);

        if (! is_string($scheme) || ! in_array(strtolower($scheme), ['http', 'https'], true) || ! is_string($host) || $host === '') {
            throw InvalidValueObjectException::because(
                sprintf('Website URL must use http or https scheme: "%s".', $trimmed),
            );
        }

        return $trimmed;
    }

    public function localized(string $locale, string $defaultLocale = 'es'): self
    {
        $normalized = strtolower(trim($locale));
        $fallback = strtolower(trim($defaultLocale));

        $translation = $this->translations[$normalized]
            ?? ($normalized !== $fallback ? ($this->translations[$fallback] ?? null) : null);

        if ($translation === null) {
            return $this;
        }

        return new self(
            id: $this->id,
            tenantId: $this->tenantId,
            slug: $this->slug,
            name: $translation->name,
            summary: $translation->summary,
            descriptionHtml: $translation->descriptionHtml,
            coordinates: $this->coordinates,
            phone: $this->phone,
            address: $this->address,
            website: $this->website,
            isFeatured: $this->isFeatured,
            status: $this->status,
            sortOrder: $this->sortOrder,
            categoryIds: $this->categoryIds,
            translations: $this->translations,
            openingHours: $this->openingHours,
            admissionInfo: $this->admissionInfo,
            wheelchairAccessible: $this->wheelchairAccessible,
            hasParking: $this->hasParking,
            hasAudioGuide: $this->hasAudioGuide,
        );
    }
}
