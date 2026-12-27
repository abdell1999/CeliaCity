<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain\Exception;

use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Shared\Domain\Exception\DomainException;
use CeliaCity\Shared\Domain\ValueObject\Slug;

final class PlaceNotFoundException extends DomainException
{
    public static function forId(PlaceId $id): self
    {
        return new self(sprintf('Place "%s" was not found.', $id->value()));
    }

    public static function forSlug(Slug $slug): self
    {
        return new self(sprintf('Place with slug "%s" was not found.', $slug->value()));
    }
}
