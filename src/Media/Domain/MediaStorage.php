<?php

declare(strict_types=1);

namespace CeliaCity\Media\Domain;

interface MediaStorage
{
    public function delete(string $disk, string $path): void;

    public function exists(string $disk, string $path): bool;
}
