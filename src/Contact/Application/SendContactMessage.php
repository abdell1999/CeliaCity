<?php

declare(strict_types=1);

namespace CeliaCity\Contact\Application;

use CeliaCity\Contact\Domain\ContactMailer;
use CeliaCity\Contact\Domain\ContactMessage;
use CeliaCity\Contact\Domain\ContactMessageId;
use CeliaCity\Contact\Domain\ContactMessageRepository;
use CeliaCity\Shared\Application\Clock;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Tenancy\Domain\Tenant;

final readonly class SendContactMessage
{
    public function __construct(
        private IdGenerator $ids,
        private Clock $clock,
        private ContactMessageRepository $messages,
        private ContactMailer $mailer,
    ) {}

    public function execute(Tenant $tenant, SendContactMessageInput $input): ContactMessage
    {
        $message = new ContactMessage(
            id: ContactMessageId::fromString($this->ids->next()),
            tenantId: $tenant->id,
            name: $input->name,
            email: EmailAddress::fromString($input->email),
            subject: $input->subject,
            body: $input->body,
            createdAt: $this->clock->now(),
        );

        $this->messages->save($message);

        // Recipient is always derived from the tenant's configured contact email,
        // never from user-supplied input, preventing mail spoofing and open relay abuse.
        $this->mailer->send($message, $tenant->settings->contactEmail, $tenant->name);

        return $message;
    }
}
