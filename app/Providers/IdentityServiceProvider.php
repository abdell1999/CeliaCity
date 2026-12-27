<?php

declare(strict_types=1);

namespace App\Providers;

use CeliaCity\Identity\Domain\MembershipRepository;
use CeliaCity\Identity\Domain\UserLookup;
use CeliaCity\Identity\Infrastructure\Persistence\Eloquent\EloquentMembershipRepository;
use CeliaCity\Identity\Infrastructure\Persistence\Eloquent\EloquentUserLookup;
use Illuminate\Support\ServiceProvider;

final class IdentityServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MembershipRepository::class, EloquentMembershipRepository::class);
        $this->app->bind(UserLookup::class, EloquentUserLookup::class);
    }
}
