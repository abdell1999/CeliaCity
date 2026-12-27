<?php

declare(strict_types=1);

namespace CeliaCity\Community\Application;

use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Community\Domain\CommentRepository;
use CeliaCity\Community\Domain\CommentView;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class ListApprovedCommentsForPlace
{
    public function __construct(
        private CommentRepository $comments,
    ) {}

    /**
     * @return list<CommentView>
     */
    public function execute(TenantId $tenantId, PlaceId $placeId): array
    {
        return $this->comments->listApprovedForPlace($tenantId, $placeId);
    }
}
