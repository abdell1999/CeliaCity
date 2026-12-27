<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain;

enum PlaceStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';

    public function canTransitionTo(self $next): bool
    {
        if ($this === $next) {
            return true;
        }

        return match ($this) {
            self::Draft => in_array($next, [self::Published, self::Archived], true),
            self::Published => in_array($next, [self::Draft, self::Archived], true),
            self::Archived => $next === self::Draft,
        };
    }
}
