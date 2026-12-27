<?php

declare(strict_types=1);

namespace CeliaCity\Contact\Infrastructure\Mail;

use CeliaCity\Contact\Domain\ContactMessage;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\HtmlString;

final class ContactMessageMail extends Mailable
{
    public function __construct(
        public readonly ContactMessage $contactMessage,
        public readonly EmailAddress $recipient,
        public readonly string $tenantName,
    ) {}

    public function envelope(): Envelope
    {
        $safeTenantName = trim(str_replace(["\r", "\n"], ' ', $this->tenantName));

        return new Envelope(
            to: [new Address($this->recipient->value())],
            replyTo: [new Address($this->contactMessage->email->value(), $this->contactMessage->name)],
            subject: sprintf('[%s] %s', $safeTenantName, $this->contactMessage->subject),
        );
    }

    public function content(): Content
    {
        return new Content(
            with: [
                'contactMessage' => $this->contactMessage,
                'recipient' => $this->recipient,
                'tenantName' => $this->tenantName,
            ],
        );
    }

    /**
     * Send strictly plain-text content to avoid Blade/HTML XSS in email clients.
     *
     * @return array<string, HtmlString>
     */
    protected function buildView(): array
    {
        return [
            'text' => new HtmlString($this->plainTextBody()),
        ];
    }

    public function plainTextBody(): string
    {
        return implode("\n", [
            sprintf('Portal: %s', $this->tenantName),
            sprintf('De: %s <%s>', $this->contactMessage->name, $this->contactMessage->email->value()),
            sprintf('Asunto: %s', $this->contactMessage->subject),
            sprintf('Fecha: %s', $this->contactMessage->createdAt->format(DATE_ATOM)),
            '',
            $this->contactMessage->body,
        ]);
    }
}
