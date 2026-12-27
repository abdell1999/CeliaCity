<?php

declare(strict_types=1);

namespace App\Providers;

use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Media\Domain\MediaStorage;
use CeliaCity\Media\Infrastructure\Persistence\Eloquent\EloquentMediaRepository;
use CeliaCity\Media\Infrastructure\Storage\FlysystemMediaStorage;
use Illuminate\Support\ServiceProvider;

final class MediaServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MediaRepository::class, EloquentMediaRepository::class);
        $this->app->bind(MediaStorage::class, FlysystemMediaStorage::class);
    }
}
