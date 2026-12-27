<?php

declare(strict_types=1);

namespace CeliaCity\Community\Domain\Exception;

use CeliaCity\Community\Domain\CommentId;
use CeliaCity\Shared\Domain\Exception\DomainException;

final class CommentNotFoundException extends DomainException
{
    public static function forId(CommentId $id): self
    {
        return new self(sprintf('Comment "%s" was not found.', $id->value()));
    }
}
