<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Application;

final readonly class PlaceInput
{
    /**
     * @param  list<string>  $categoryIds
     * @param  array<string, array{name: string, summary: string, descriptionHtml: string}>  $translations
     */
    public function __construct(
        public string $name,
        public ?string $slug,
        public string $summary,
        public string $descriptionHtml,
        public float $latitude,
        public float $longitude,
        public ?string $phone = null,
        public ?string $address = null,
        public ?string $website = null,
        public bool $isFeatured = false,
        public int $sortOrder = 0,
        public array $categoryIds = [],
        public array $translations = [],
        public ?string $openingHours = null,
        public ?string $admissionInfo = null,
        public bool $wheelchairAccessible = false,
        public bool $hasParking = false,
        public bool $hasAudioGuide = false,
    ) {}
}
