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
 * @property string|null $icon
 * @property int $sort_order
 * @property-read Collection<int, PlaceModel> $places
 * @property-read Collection<int, CategoryTranslationModel> $translations
 */
final class CategoryModel extends Model
{
    use BelongsToTenant;

    protected $table = 'categories';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'id',
        'tenant_id',
        'slug',
        'name',
        'icon',
        'sort_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsToMany<PlaceModel, $this>
     */
    public function places(): BelongsToMany
    {
        return $this->belongsToMany(PlaceModel::class, 'category_place', 'category_id', 'place_id');
    }

    /**
     * @return HasMany<CategoryTranslationModel, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(CategoryTranslationModel::class, 'category_id', 'id');
    }
}
