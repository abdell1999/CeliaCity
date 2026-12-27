<?php

declare(strict_types=1);

namespace CeliaCity\Media\Infrastructure\Storage;

use CeliaCity\Media\Domain\MediaStorage;
use Illuminate\Support\Facades\Storage;

final class FlysystemMediaStorage implements MediaStorage
{
    public function delete(string $disk, string $path): void
    {
        Storage::disk($disk)->delete($path);
    }

    public function exists(string $disk, string $path): bool
    {
        return Storage::disk($disk)->exists($path);
    }
}
