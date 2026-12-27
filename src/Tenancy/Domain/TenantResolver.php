<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain;

interface TenantResolver
{
    public function resolve(TenantResolutionInput $input): ?Tenant;
}
