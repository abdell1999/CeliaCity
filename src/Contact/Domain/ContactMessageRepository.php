<?php

declare(strict_types=1);

namespace CeliaCity\Contact\Domain;

use CeliaCity\Shared\Domain\ValueObject\TenantId;

interface ContactMessageRepository
{
    public function save(ContactMessage $message): void;

    /**
     * @return list<ContactMessage>
     */
    public function listForTenant(TenantId $tenantId): array;
}
