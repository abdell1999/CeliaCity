<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Infrastructure\Persistence\Eloquent;

use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\BelongsToTenant;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $tenant_id
 * @property string $slug
 * @property string $name
 * @property string $summary
 * @property string $difficulty
 * @property int $duration_minutes
 * @property float $distance_km
 * @property bool $is_published
 * @property int $sort_order
 * @property-read Collection<int, PlaceModel> $places
 * @property-read Collection<int, ItineraryTranslationModel> $translations
 */
final class ItineraryModel extends Model
{
    use BelongsToTenant;

    protected $table = 'itineraries';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'id',
        'tenant_id',
        'slug',
        'name',
        'summary',
        'difficulty',
        'duration_minutes',
        'distance_km',
        'is_published',
        'sort_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'distance_km' => 'float',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsToMany<PlaceModel, $this>
     */
    public function places(): BelongsToMany
    {
        return $this->belongsToMany(PlaceModel::class, 'itinerary_place', 'itinerary_id', 'place_id')
            ->withPivot('position')
            ->orderByPivot('position');
    }

    /**
     * @return HasMany<ItineraryTranslationModel, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(ItineraryTranslationModel::class, 'itinerary_id', 'id');
    }
}
