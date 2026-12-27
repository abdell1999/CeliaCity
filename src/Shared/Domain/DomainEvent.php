<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Domain;

use DateTimeImmutable;

interface DomainEvent
{
    public function occurredAt(): DateTimeImmutable;
}
