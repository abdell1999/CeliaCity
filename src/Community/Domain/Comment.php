<?php

declare(strict_types=1);

namespace CeliaCity\Community\Domain;

use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use DateTimeImmutable;

final readonly class Comment
{
    public const int MAX_BODY_LENGTH = 2000;

    public string $body;

    public function __construct(
        public CommentId $id,
        public TenantId $tenantId,
        public PlaceId $placeId,
        public UserId $userId,
        public Rating $rating,
        string $body,
        public ModerationStatus $status,
        public ?UserId $moderatedBy,
        public ?DateTimeImmutable $moderatedAt,
        public DateTimeImmutable $createdAt,
    ) {
        $this->body = $this->validateBody($body);
    }

    public function editBody(string $body, Rating $rating, bool $requiresReModeration): self
    {
        return new self(
            id: $this->id,
            tenantId: $this->tenantId,
            placeId: $this->placeId,
            userId: $this->userId,
            rating: $rating,
            body: $body,
            status: $requiresReModeration ? ModerationStatus::Pending : $this->status,
            moderatedBy: $requiresReModeration ? null : $this->moderatedBy,
            moderatedAt: $requiresReModeration ? null : $this->moderatedAt,
            createdAt: $this->createdAt,
        );
    }

    public function approve(UserId $moderatorId, DateTimeImmutable $at): self
    {
        return new self(
            id: $this->id,
            tenantId: $this->tenantId,
            placeId: $this->placeId,
            userId: $this->userId,
            rating: $this->rating,
            body: $this->body,
            status: ModerationStatus::Approved,
            moderatedBy: $moderatorId,
            moderatedAt: $at,
            createdAt: $this->createdAt,
        );
    }

    public function reject(UserId $moderatorId, DateTimeImmutable $at): self
    {
        return new self(
            id: $this->id,
            tenantId: $this->tenantId,
            placeId: $this->placeId,
            userId: $this->userId,
            rating: $this->rating,
            body: $this->body,
            status: ModerationStatus::Rejected,
            moderatedBy: $moderatorId,
            moderatedAt: $at,
            createdAt: $this->createdAt,
        );
    }

    public function isOwnedBy(UserId $userId): bool
    {
        return $this->userId->equals($userId);
    }

    private function validateBody(string $body): string
    {
        $trimmed = trim($body);

        if ($trimmed === '') {
            throw InvalidValueObjectException::because('Comment body cannot be empty.');
        }

        if (mb_strlen($trimmed) > self::MAX_BODY_LENGTH) {
            throw InvalidValueObjectException::because(
                sprintf('Comment body cannot exceed %d characters.', self::MAX_BODY_LENGTH),
            );
        }

        return $trimmed;
    }
}
