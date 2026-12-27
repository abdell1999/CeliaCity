<?php

declare(strict_types=1);

namespace CeliaCity\Contact\Infrastructure\Mail;

use CeliaCity\Contact\Domain\ContactMailer;
use CeliaCity\Contact\Domain\ContactMessage;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use Illuminate\Support\Facades\Mail;

final class LaravelContactMailer implements ContactMailer
{
    public function send(ContactMessage $message, EmailAddress $recipient, string $tenantName): void
    {
        Mail::to($recipient->value())->send(
            new ContactMessageMail($message, $recipient, $tenantName),
        );
    }
}
