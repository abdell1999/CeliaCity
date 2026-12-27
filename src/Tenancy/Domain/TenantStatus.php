<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Domain;

enum TenantStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Archived = 'archived';

    public function isAccessible(): bool
    {
        return $this === self::Active;
    }
}
