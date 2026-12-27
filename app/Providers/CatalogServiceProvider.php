<?php

declare(strict_types=1);

namespace App\Providers;

use CeliaCity\Catalog\Domain\CategoryRepository;
use CeliaCity\Catalog\Domain\ItineraryRepository;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Infrastructure\Persistence\Eloquent\EloquentCategoryRepository;
use CeliaCity\Catalog\Infrastructure\Persistence\Eloquent\EloquentItineraryRepository;
use CeliaCity\Catalog\Infrastructure\Persistence\Eloquent\EloquentPlaceRepository;
use Illuminate\Support\ServiceProvider;

final class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CategoryRepository::class, EloquentCategoryRepository::class);
        $this->app->bind(PlaceRepository::class, EloquentPlaceRepository::class);
        $this->app->bind(ItineraryRepository::class, EloquentItineraryRepository::class);
    }
}
