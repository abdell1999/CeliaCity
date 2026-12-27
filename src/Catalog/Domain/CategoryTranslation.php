<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;

final readonly class CategoryTranslation
{
    private const string LOCALE_PATTERN = '/\A[a-z]{2}(?:-[a-z]{2})?\z/';

    public string $locale;

    public string $name;

    public function __construct(
        string $locale,
        string $name,
    ) {
        $normalizedLocale = strtolower(trim($locale));
        if (preg_match(self::LOCALE_PATTERN, $normalizedLocale) !== 1) {
            throw InvalidValueObjectException::because(sprintf('Invalid translation locale "%s".', $locale));
        }

        $trimmedName = trim($name);
        if ($trimmedName === '') {
            throw InvalidValueObjectException::because(sprintf('Category translation name for "%s" cannot be empty.', $normalizedLocale));
        }
        if (mb_strlen($trimmedName) > 120) {
            throw InvalidValueObjectException::because(sprintf('Category translation name for "%s" cannot exceed 120 characters.', $normalizedLocale));
        }

        $this->locale = $normalizedLocale;
        $this->name = $trimmedName;
    }
}
