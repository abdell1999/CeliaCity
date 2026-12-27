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

    public function __construct(
        public CategoryId $id,
        public TenantId $tenantId,
        public Slug $slug,
        string $name,
        ?string $icon = null,
        public int $sortOrder = 0,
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
        $this->icon = $trimmedIcon === '' ? null : $trimmedIcon;
    }
}
