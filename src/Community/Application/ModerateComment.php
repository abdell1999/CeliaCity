<?php

declare(strict_types=1);

namespace CeliaCity\Community\Application;

use CeliaCity\Community\Domain\Comment;
use CeliaCity\Community\Domain\CommentId;
use CeliaCity\Community\Domain\CommentRepository;
use CeliaCity\Community\Domain\Exception\CommentNotFoundException;
use CeliaCity\Community\Domain\ModerationStatus;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Application\Clock;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class ModerateComment
{
    public function __construct(
        private Clock $clock,
        private CommentRepository $comments,
    ) {}

    public function execute(
        TenantId $tenantId,
        CommentId $commentId,
        UserId $moderatorId,
        ModerationStatus $decision,
    ): Comment {
        $comment = $this->comments->findById($tenantId, $commentId);

        if ($comment === null) {
            throw CommentNotFoundException::forId($commentId);
        }

        $now = $this->clock->now();

        $moderated = match ($decision) {
            ModerationStatus::Approved => $comment->approve($moderatorId, $now),
            ModerationStatus::Rejected => $comment->reject($moderatorId, $now),
            ModerationStatus::Pending => throw InvalidValueObjectException::because(
                'Moderation decision must be approved or rejected.',
            ),
        };

        $this->comments->save($moderated);

        return $moderated;
    }
}
