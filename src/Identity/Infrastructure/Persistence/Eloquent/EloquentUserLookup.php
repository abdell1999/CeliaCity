<?php

declare(strict_types=1);

namespace CeliaCity\Identity\Infrastructure\Persistence\Eloquent;

use App\Models\User;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Identity\Domain\UserLookup;

final class EloquentUserLookup implements UserLookup
{
    public function exists(UserId $userId): bool
    {
        return User::query()->whereKey($userId->value())->exists();
    }
}
