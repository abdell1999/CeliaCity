<?php

declare(strict_types=1);

namespace CeliaCity\Community\Infrastructure\Persistence\Eloquent;

use Carbon\CarbonImmutable;
use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $tenant_id
 * @property string $place_id
 * @property string $user_id
 * @property int $rating
 * @property string $body
 * @property string $status
 * @property string|null $moderated_by
 * @property CarbonImmutable|null $moderated_at
 * @property CarbonImmutable $created_at
 */
final class CommentModel extends Model
{
    use BelongsToTenant;

    protected $table = 'comments';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'id',
        'tenant_id',
        'place_id',
        'user_id',
        'rating',
        'body',
        'status',
        'moderated_by',
        'moderated_at',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'moderated_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }
}
