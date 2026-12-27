<?php

declare(strict_types=1);

namespace CeliaCity\Contact\Domain;

use CeliaCity\Shared\Domain\ValueObject\EmailAddress;

interface ContactMailer
{
    public function send(ContactMessage $message, EmailAddress $recipient, string $tenantName): void;
}
