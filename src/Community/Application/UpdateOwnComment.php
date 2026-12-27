<?php

declare(strict_types=1);

namespace CeliaCity\Community\Application;

use CeliaCity\Community\Domain\Comment;
use CeliaCity\Community\Domain\CommentId;
use CeliaCity\Community\Domain\CommentRepository;
use CeliaCity\Community\Domain\Exception\CommentNotFoundException;
use CeliaCity\Community\Domain\Exception\UnauthorizedCommentActionException;
use CeliaCity\Community\Domain\Rating;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class UpdateOwnComment
{
    public function __construct(
        private CommentRepository $comments,
    ) {}

    public function execute(
        TenantId $tenantId,
        CommentId $commentId,
        UserId $actorId,
        string $body,
        Rating $rating,
        bool $requiresReModeration,
    ): Comment {
        $comment = $this->comments->findById($tenantId, $commentId);

        if ($comment === null) {
            throw CommentNotFoundException::forId($commentId);
        }

        if (! $comment->isOwnedBy($actorId)) {
            throw UnauthorizedCommentActionException::forUpdate($commentId);
        }

        $updated = $comment->editBody($body, $rating, $requiresReModeration);

        $this->comments->save($updated);

        return $updated;
    }
}
