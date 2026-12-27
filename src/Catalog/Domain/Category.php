<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class Category
{
    public string $name;

    public ?string $icon;

    /** @var array<string, CategoryTranslation> */
    public array $translations;

    /**
     * @param  array<string, CategoryTranslation>  $translations
     */
    public function __construct(
        public CategoryId $id,
        public TenantId $tenantId,
        public Slug $slug,
        string $name,
        ?string $icon = null,
        public int $sortOrder = 0,
        array $translations = [],
    ) {
        $trimmedName = trim($name);

        if ($trimmedName === '') {
            throw InvalidValueObjectException::because('Category name cannot be empty.');
        }

        if (mb_strlen($trimmedName) > 120) {
            throw InvalidValueObjectException::because('Category name cannot exceed 120 characters.');
        }

        $trimmedIcon = $icon !== null ? trim($icon) : null;

        if ($trimmedIcon !== null && mb_strlen($trimmedIcon) > 64) {
            throw InvalidValueObjectException::because('Category icon cannot exceed 64 characters.');
        }

        $this->name = $trimmedName;
        $normalizedTranslations = [];
        foreach ($translations as $translation) {
            $normalizedTranslations[$translation->locale] = $translation;
        }

        $this->icon = $trimmedIcon === '' ? null : $trimmedIcon;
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
            icon: $this->icon,
            sortOrder: $this->sortOrder,
            translations: $this->translations,
        );
    }
}
