<?php

declare(strict_types=1);

namespace CeliaCity\Media\Domain;

enum MediaKind: string
{
    case Image = 'image';
    case Video = 'video';

    public function mimePrefix(): string
    {
        return match ($this) {
            self::Image => 'image/',
            self::Video => 'video/',
        };
    }
}
