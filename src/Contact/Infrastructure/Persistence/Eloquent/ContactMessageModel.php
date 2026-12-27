<?php

declare(strict_types=1);

namespace CeliaCity\Contact\Infrastructure\Persistence\Eloquent;

use Carbon\CarbonImmutable;
use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $tenant_id
 * @property string $name
 * @property string $email
 * @property string $subject
 * @property string $body
 * @property CarbonImmutable $created_at
 */
final class ContactMessageModel extends Model
{
    use BelongsToTenant;

    protected $table = 'contact_messages';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = [
        'id',
        'tenant_id',
        'name',
        'email',
        'subject',
        'body',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'created_at' => 'immutable_datetime',
        ];
    }
}
