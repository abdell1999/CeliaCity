<?php

declare(strict_types=1);

namespace CeliaCity\Media\Domain\Exception;

use CeliaCity\Media\Domain\MediaId;
use CeliaCity\Shared\Domain\Exception\DomainException;

final class MediaNotFoundException extends DomainException
{
    public static function forId(MediaId $id): self
    {
        return new self(sprintf('Media asset "%s" was not found.', $id->value()));
    }
}
