<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain;

final readonly class TenantResolutionInput
{
    public function __construct(
        public string $host,
        public string $path,
    ) {}
}
