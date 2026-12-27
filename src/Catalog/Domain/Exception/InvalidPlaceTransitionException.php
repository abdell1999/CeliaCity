<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain\Exception;

use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Shared\Domain\Exception\DomainException;

final class InvalidPlaceTransitionException extends DomainException
{
    public static function fromTo(PlaceStatus $from, PlaceStatus $to): self
    {
        return new self(sprintf(
            'Cannot transition place status from "%s" to "%s".',
            $from->value,
            $to->value,
        ));
    }
}
