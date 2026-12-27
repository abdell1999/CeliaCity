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
 * @property string $description_html
 * @property float $latitude
 * @property float $longitude
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $website
 * @property bool $is_featured
 * @property string $status
 * @property int $sort_order
 * @property-read Collection<int, CategoryModel> $categories
 * @property-read Collection<int, PlaceTranslationModel> $translations
 */
final class PlaceModel extends Model
{
    use BelongsToTenant;

    protected $table = 'places';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'id',
        'tenant_id',
        'slug',
        'name',
        'summary',
        'description_html',
        'latitude',
        'longitude',
        'phone',
        'address',
        'website',
        'is_featured',
        'status',
        'sort_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsToMany<CategoryModel, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(CategoryModel::class, 'category_place', 'place_id', 'category_id');
    }

    /**
     * @return HasMany<PlaceTranslationModel, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(PlaceTranslationModel::class, 'place_id', 'id');
    }
}
