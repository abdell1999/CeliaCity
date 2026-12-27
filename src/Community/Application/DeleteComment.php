<?php

declare(strict_types=1);

namespace CeliaCity\Community\Application;

use CeliaCity\Community\Domain\CommentId;
use CeliaCity\Community\Domain\CommentRepository;
use CeliaCity\Community\Domain\Exception\CommentNotFoundException;
use CeliaCity\Community\Domain\Exception\UnauthorizedCommentActionException;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class DeleteComment
{
    public function __construct(
        private CommentRepository $comments,
    ) {}

    public function execute(
        TenantId $tenantId,
        CommentId $commentId,
        UserId $actorId,
        bool $canModerate = false,
    ): void {
        $comment = $this->comments->findById($tenantId, $commentId);

        if ($comment === null) {
            throw CommentNotFoundException::forId($commentId);
        }

        if (! $comment->isOwnedBy($actorId) && ! $canModerate) {
            throw UnauthorizedCommentActionException::forDelete($commentId);
        }

        $this->comments->delete($tenantId, $commentId);
    }
}
