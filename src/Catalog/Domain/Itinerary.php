<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class Itinerary
{
    public string $name;

    public string $summary;

    /** @var list<PlaceId> */
    public array $placeIds;

    /** @var array<string, ItineraryTranslation> */
    public array $translations;

    /**
     * @param  list<PlaceId>  $placeIds
     * @param  array<string, ItineraryTranslation>  $translations
     */
    public function __construct(
        public ItineraryId $id,
        public TenantId $tenantId,
        public Slug $slug,
        string $name,
        string $summary,
        public ItineraryDifficulty $difficulty = ItineraryDifficulty::Easy,
        public int $durationMinutes = 60,
        public float $distanceKm = 1.0,
        public bool $isPublished = true,
        public int $sortOrder = 0,
        array $placeIds = [],
        array $translations = [],
    ) {
        $trimmedName = trim($name);
        if ($trimmedName === '' || mb_strlen($trimmedName) > 180) {
            throw InvalidValueObjectException::because('Itinerary name must be between 1 and 180 characters.');
        }

        $trimmedSummary = trim($summary);
        if ($trimmedSummary === '' || mb_strlen($trimmedSummary) > 320) {
            throw InvalidValueObjectException::because('Itinerary summary must be between 1 and 320 characters.');
        }

        if ($durationMinutes < 1 || $durationMinutes > 1440) {
            throw InvalidValueObjectException::because('Itinerary duration must be between 1 and 1440 minutes.');
        }

        if ($distanceKm < 0.0 || $distanceKm > 500.0) {
            throw InvalidValueObjectException::because('Itinerary distance must be between 0 and 500 km.');
        }

        $uniquePlaceIds = [];
        $seen = [];
        foreach ($placeIds as $placeId) {
            $key = $placeId->value();
            if (! isset($seen[$key])) {
                $seen[$key] = true;
                $uniquePlaceIds[] = $placeId;
            }
        }

        $this->name = $trimmedName;
        $this->summary = $trimmedSummary;
        $normalizedTranslations = [];
        foreach ($translations as $translation) {
            $normalizedTranslations[$translation->locale] = $translation;
        }

        $this->placeIds = $uniquePlaceIds;
        $this->translations = $normalizedTranslations;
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
            difficulty: $this->difficulty,
            durationMinutes: $this->durationMinutes,
            distanceKm: $this->distanceKm,
            isPublished: $this->isPublished,
            sortOrder: $this->sortOrder,
            placeIds: $this->placeIds,
            translations: $this->translations,
        );
    }
}
