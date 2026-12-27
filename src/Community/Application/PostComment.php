<?php

declare(strict_types=1);

namespace CeliaCity\Community\Application;

use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Community\Domain\Comment;
use CeliaCity\Community\Domain\CommentId;
use CeliaCity\Community\Domain\CommentRepository;
use CeliaCity\Community\Domain\ModerationStatus;
use CeliaCity\Community\Domain\Rating;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Application\Clock;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class PostComment
{
    public function __construct(
        private IdGenerator $ids,
        private Clock $clock,
        private PlaceRepository $places,
        private CommentRepository $comments,
    ) {}

    public function execute(
        TenantId $tenantId,
        PlaceId $placeId,
        UserId $userId,
        Rating $rating,
        string $body,
        bool $requiresModeration,
    ): Comment {
        $place = $this->places->findById($tenantId, $placeId);

        if ($place === null || $place->status !== PlaceStatus::Published) {
            throw PlaceNotFoundException::forId($placeId);
        }

        $comment = new Comment(
            id: CommentId::fromString($this->ids->next()),
            tenantId: $tenantId,
            placeId: $placeId,
            userId: $userId,
            rating: $rating,
            body: $body,
            status: $requiresModeration ? ModerationStatus::Pending : ModerationStatus::Approved,
            moderatedBy: null,
            moderatedAt: null,
            createdAt: $this->clock->now(),
        );

        $this->comments->save($comment);

        return $comment;
    }
}
