<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain\Exception;

use CeliaCity\Shared\Domain\Exception\DomainException;
use CeliaCity\Shared\Domain\ValueObject\Slug;

final class DuplicateSlugException extends DomainException
{
    public static function forCategory(Slug $slug): self
    {
        return new self(sprintf('A category with slug "%s" already exists for this tenant.', $slug->value()));
    }

    public static function forPlace(Slug $slug): self
    {
        return new self(sprintf('A place with slug "%s" already exists for this tenant.', $slug->value()));
    }
}
