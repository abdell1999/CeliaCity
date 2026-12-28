<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;

final readonly class ItineraryTranslation
{
    private const string LOCALE_PATTERN = '/\A[a-z]{2}(?:-[a-z]{2})?\z/';

    public string $locale;

    public string $name;

    public string $summary;

    public function __construct(
        string $locale,
        string $name,
        string $summary,
    ) {
        $normalizedLocale = strtolower(trim($locale));
        if (preg_match(self::LOCALE_PATTERN, $normalizedLocale) !== 1) {
            throw InvalidValueObjectException::because(sprintf('Invalid translation locale "%s".', $locale));
        }

        $trimmedName = trim($name);
        if ($trimmedName === '' || mb_strlen($trimmedName) > 180) {
            throw InvalidValueObjectException::because(sprintf('Itinerary translation name for "%s" must be between 1 and 180 characters.', $normalizedLocale));
        }

        $trimmedSummary = trim($summary);
        if ($trimmedSummary === '' || mb_strlen($trimmedSummary) > 320) {
            throw InvalidValueObjectException::because(sprintf('Itinerary translation summary for "%s" must be between 1 and 320 characters.', $normalizedLocale));
        }

        $this->locale = $normalizedLocale;
        $this->name = $trimmedName;
        $this->summary = $trimmedSummary;
    }
}
