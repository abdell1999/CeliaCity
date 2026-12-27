<?php

declare(strict_types=1);

namespace CeliaCity\Community\Domain\Exception;

use CeliaCity\Community\Domain\CommentId;
use CeliaCity\Shared\Domain\Exception\DomainException;

final class UnauthorizedCommentActionException extends DomainException
{
    public static function forUpdate(CommentId $id): self
    {
        return new self(sprintf('User is not authorized to update comment "%s".', $id->value()));
    }

    public static function forDelete(CommentId $id): self
    {
        return new self(sprintf('User is not authorized to delete comment "%s".', $id->value()));
    }
}
