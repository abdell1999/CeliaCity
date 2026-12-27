<?php

declare(strict_types=1);

namespace CeliaCity\Identity\Domain;

use CeliaCity\Shared\Domain\ValueObject\EmailAddress;

final readonly class MemberSummary
{
    public function __construct(
        public UserId $userId,
        public string $name,
        public EmailAddress $email,
        public ?string $avatarPath,
        public TenantRole $role,
    ) {}
}
