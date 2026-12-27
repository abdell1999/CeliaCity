<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;

final readonly class PlaceTranslation
{
    private const string LOCALE_PATTERN = '/\A[a-z]{2}(?:-[a-z]{2})?\z/';

    public string $locale;

    public string $name;

    public string $summary;

    public function __construct(
        string $locale,
        string $name,
        string $summary,
        public string $descriptionHtml,
    ) {
        $normalizedLocale = strtolower(trim($locale));
        if (preg_match(self::LOCALE_PATTERN, $normalizedLocale) !== 1) {
            throw InvalidValueObjectException::because(sprintf('Invalid translation locale "%s".', $locale));
        }

        $trimmedName = trim($name);
        if ($trimmedName === '') {
            throw InvalidValueObjectException::because(sprintf('Place translation name for "%s" cannot be empty.', $normalizedLocale));
        }
        if (mb_strlen($trimmedName) > 180) {
            throw InvalidValueObjectException::because(sprintf('Place translation name for "%s" cannot exceed 180 characters.', $normalizedLocale));
        }

        $trimmedSummary = trim($summary);
        if ($trimmedSummary === '') {
            throw InvalidValueObjectException::because(sprintf('Place translation summary for "%s" cannot be empty.', $normalizedLocale));
        }
        if (mb_strlen($trimmedSummary) > 320) {
            throw InvalidValueObjectException::because(sprintf('Place translation summary for "%s" cannot exceed 320 characters.', $normalizedLocale));
        }

        $this->locale = $normalizedLocale;
        $this->name = $trimmedName;
        $this->summary = $trimmedSummary;
    }
}
