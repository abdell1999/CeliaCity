<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Infrastructure\Time;

use CeliaCity\Shared\Application\Clock;
use DateTimeImmutable;
use DateTimeZone;

final readonly class SystemClock implements Clock
{
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('UTC'));
    }
}
