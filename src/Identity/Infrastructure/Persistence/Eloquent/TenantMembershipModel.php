<?php

declare(strict_types=1);

namespace CeliaCity\Identity\Infrastructure\Persistence\Eloquent;

use CeliaCity\Identity\Domain\TenantRole;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $tenant_id
 * @property string $user_id
 * @property TenantRole $role
 */
final class TenantMembershipModel extends Model
{
    protected $table = 'tenant_memberships';

    public $incrementing = false;

    protected $primaryKey = null;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'tenant_id',
        'user_id',
        'role',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'role' => TenantRole::class,
        ];
    }
}
