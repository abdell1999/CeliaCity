<?php

declare(strict_types=1);

namespace CeliaCity\Community\Application;

use CeliaCity\Community\Domain\CommentRepository;
use CeliaCity\Community\Domain\CommentView;
use CeliaCity\Community\Domain\ModerationStatus;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class ListModerationQueue
{
    public function __construct(
        private CommentRepository $comments,
    ) {}

    /**
     * @return list<CommentView>
     */
    public function execute(
        TenantId $tenantId,
        ModerationStatus $status = ModerationStatus::Pending,
    ): array {
        return $this->comments->listByStatus($tenantId, $status);
    }
}
