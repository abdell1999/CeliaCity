<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $place_id
 * @property string $locale
 * @property string $name
 * @property string $summary
 * @property string $description_html
 */
final class PlaceTranslationModel extends Model
{
    protected $table = 'place_translations';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'place_id',
        'locale',
        'name',
        'summary',
        'description_html',
    ];
}
