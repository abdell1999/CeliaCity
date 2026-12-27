<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain;

use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class Tenant
{
    public function __construct(
        public TenantId $id,
        public Slug $slug,
        public ?string $customDomain,
        public string $name,
        public ?string $tagline,
        public TenantStatus $status,
        public ThemeKey $theme,
        public TenantSettings $settings,
    ) {}
}
