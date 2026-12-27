<?php

declare(strict_types=1);

namespace CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $slug
 * @property string|null $custom_domain
 * @property string $name
 * @property string|null $tagline
 * @property string $status
 * @property string $theme
 * @property array<string, mixed> $settings
 */
final class TenantModel extends Model
{
    protected $table = 'tenants';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'id',
        'slug',
        'custom_domain',
        'name',
        'tagline',
        'status',
        'theme',
        'settings',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }
}
