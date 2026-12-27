<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Application;

final readonly class CategoryInput
{
    /**
     * @param  array<string, array{name: string}>  $translations
     */
    public function __construct(
        public string $name,
        public ?string $slug = null,
        public ?string $icon = null,
        public int $sortOrder = 0,
        public array $translations = [],
    ) {}
}
