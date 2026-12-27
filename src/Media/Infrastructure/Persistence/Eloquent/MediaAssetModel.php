<?php

declare(strict_types=1);

namespace CeliaCity\Media\Infrastructure\Persistence\Eloquent;

use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $tenant_id
 * @property string|null $place_id
 * @property string $disk
 * @property string $path
 * @property string|null $thumbnail_path
 * @property string $original_name
 * @property string $mime_type
 * @property int $size_bytes
 * @property int|null $width
 * @property int|null $height
 * @property string $alt_text
 * @property string $kind
 * @property int $sort_order
 */
final class MediaAssetModel extends Model
{
    use BelongsToTenant;

    protected $table = 'media_assets';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'id',
        'tenant_id',
        'place_id',
        'disk',
        'path',
        'thumbnail_path',
        'original_name',
        'mime_type',
        'size_bytes',
        'width',
        'height',
        'alt_text',
        'kind',
        'sort_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
