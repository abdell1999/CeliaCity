<?php

declare(strict_types=1);

namespace CeliaCity\Community\Domain;

use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

interface CommentRepository
{
    public function findById(TenantId $tenantId, CommentId $id): ?Comment;

    /**
     * @return list<CommentView>
     */
    public function listApprovedForPlace(TenantId $tenantId, PlaceId $placeId): array;

    /**
     * @return list<CommentView>
     */
    public function listByStatus(TenantId $tenantId, ModerationStatus $status): array;

    public function save(Comment $comment): void;

    public function delete(TenantId $tenantId, CommentId $id): void;
}
