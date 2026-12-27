<?php

declare(strict_types=1);

namespace CeliaCity\Identity\Domain;

interface UserLookup
{
    public function exists(UserId $userId): bool;
}
