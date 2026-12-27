<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Infrastructure\Id;

use CeliaCity\Shared\Application\IdGenerator;
use Illuminate\Support\Str;

final readonly class StrUuidV7Generator implements IdGenerator
{
    public function next(): string
    {
        return Str::uuid7()->toString();
    }
}
