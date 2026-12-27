<?php

declare(strict_types=1);

namespace CeliaCity\Identity\Domain;

enum TenantRole: string
{
    case TenantAdmin = 'tenant_admin';
    case Editor = 'editor';
    case Member = 'member';

    public function canManageContent(): bool
    {
        return $this === self::TenantAdmin || $this === self::Editor;
    }

    public function canManageTenant(): bool
    {
        return $this === self::TenantAdmin;
    }

    public function canModerateComments(): bool
    {
        return $this === self::TenantAdmin || $this === self::Editor;
    }
}
