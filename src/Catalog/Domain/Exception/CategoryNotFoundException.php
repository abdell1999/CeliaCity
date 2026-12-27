<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Domain\Exception;

use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Shared\Domain\Exception\DomainException;

final class CategoryNotFoundException extends DomainException
{
    public static function forId(CategoryId $id): self
    {
        return new self(sprintf('Category "%s" was not found.', $id->value()));
    }
}
