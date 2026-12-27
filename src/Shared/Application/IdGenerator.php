<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Application;

interface IdGenerator
{
    public function next(): string;
}
