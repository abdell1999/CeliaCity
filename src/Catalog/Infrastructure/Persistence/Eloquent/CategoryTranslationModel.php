<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string $category_id
 * @property string $locale
 * @property string $name
 */
final class CategoryTranslationModel extends Model
{
    protected $table = 'category_translations';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $fillable = [
        'category_id',
        'locale',
        'name',
    ];
}
