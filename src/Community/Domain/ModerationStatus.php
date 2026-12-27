<?php

declare(strict_types=1);

namespace CeliaCity\Community\Domain;

enum ModerationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
