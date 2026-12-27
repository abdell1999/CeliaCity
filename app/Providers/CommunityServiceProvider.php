<?php

declare(strict_types=1);

namespace App\Providers;

use CeliaCity\Community\Domain\CommentRepository;
use CeliaCity\Community\Infrastructure\Persistence\Eloquent\EloquentCommentRepository;
use Illuminate\Support\ServiceProvider;

final class CommunityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CommentRepository::class, EloquentCommentRepository::class);
    }
}
