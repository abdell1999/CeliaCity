<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $itinerary_id
 * @property string $locale
 * @property string $name
 * @property string $summary
 */
final class ItineraryTranslationModel extends Model
{
    protected $table = 'itinerary_translations';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'itinerary_id',
        'locale',
        'name',
        'summary',
    ];
}
