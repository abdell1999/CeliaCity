<?php

declare(strict_types=1);

use CeliaCity\Contact\Application\SendContactMessage;
use CeliaCity\Contact\Application\SendContactMessageInput;
use CeliaCity\Contact\Domain\ContactMailer;
use CeliaCity\Contact\Domain\ContactMessage;
use CeliaCity\Contact\Domain\ContactMessageId;
use CeliaCity\Contact\Domain\ContactMessageRepository;
use CeliaCity\Shared\Application\Clock;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;

function makeContactTenant(string $id = '01950f4c-8d12-7b22-a3e1-5d09f34a0001'): Tenant
{
    return new Tenant(
        id: TenantId::fromString($id),
        slug: Slug::fromString('purullena'),
        customDomain: null,
        name: 'Purullena',
        tagline: 'Portal de Purullena',
        status: TenantStatus::Active,
        theme: ThemeKey::Editorial,
        settings: new TenantSettings(
            shortDescription: 'Descripción breve',
            longDescription: 'Descripción larga',
            history: 'Historia municipal',
            contactEmail: EmailAddress::fromString('ayuntamiento@purullena.example'),
            mapCenterLat: 37.3478,
            mapCenterLng: -3.1825,
            mapZoom: 15,
            commentModeration: true,
        ),
    );
}

function makeContactMessage(
    string $name = 'María López',
    string $email = 'maria@visitor.example',
    string $subject = 'Horario de la oficina de turismo',
    string $body = '¿Qué horario tienen los domingos?',
): ContactMessage {
    return new ContactMessage(
        id: ContactMessageId::fromString('01950f4c-8d12-7b22-a3e1-9d09f34a0001'),
        tenantId: TenantId::fromString('01950f4c-8d12-7b22-a3e1-5d09f34a0001'),
        name: $name,
        email: EmailAddress::fromString($email),
        subject: $subject,
        body: $body,
        createdAt: new DateTimeImmutable('2026-12-27T10:00:00+00:00'),
    );
}

function makeContactFixedClock(string $iso): Clock
{
    return new class($iso) implements Clock
    {
        public function __construct(private string $iso) {}

        public function now(): DateTimeImmutable
        {
            return new DateTimeImmutable($this->iso);
        }
    };
}

function makeContactFixedIdGenerator(string $id): IdGenerator
{
    return new class($id) implements IdGenerator
    {
        public function __construct(private string $id) {}

        public function next(): string
        {
            return $this->id;
        }
    };
}

describe('ContactMessage domain invariants', function (): void {
    it('trims valid fields, preserves multiline body, and accepts exact length limits', function (): void {
        $message = makeContactMessage(
            name: '  María López  ',
            subject: '  Consulta general  ',
            body: "  Primera línea\nSegunda línea  ",
        );

        expect($message->name)->toBe('María López')
            ->and($message->subject)->toBe('Consulta general')
            ->and($message->body)->toBe("Primera línea\nSegunda línea");

        $atLimits = makeContactMessage(
            name: str_repeat('a', ContactMessage::MAX_NAME_LENGTH),
            subject: str_repeat('b', ContactMessage::MAX_SUBJECT_LENGTH),
            body: str_repeat('c', ContactMessage::MAX_BODY_LENGTH),
        );

        expect(mb_strlen($atLimits->name))->toBe(120)
            ->and(mb_strlen($atLimits->subject))->toBe(180)
            ->and(mb_strlen($atLimits->body))->toBe(5000);
    });

    it('rejects empty or whitespace-only name, subject, and body', function (string $field, string $value): void {
        expect(fn () => match ($field) {
            'name' => makeContactMessage(name: $value),
            'subject' => makeContactMessage(subject: $value),
            'body' => makeContactMessage(body: $value),
        })->toThrow(InvalidValueObjectException::class);
    })->with([
        ['name', ''],
        ['name', '   '],
        ['subject', ''],
        ['subject', '   '],
        ['body', ''],
        ['body', "   \n\t  "],
    ]);

    it('rejects fields exceeding maximum lengths', function (): void {
        expect(fn () => makeContactMessage(name: str_repeat('a', ContactMessage::MAX_NAME_LENGTH + 1)))
            ->toThrow(InvalidValueObjectException::class);
        expect(fn () => makeContactMessage(subject: str_repeat('b', ContactMessage::MAX_SUBJECT_LENGTH + 1)))
            ->toThrow(InvalidValueObjectException::class);
        expect(fn () => makeContactMessage(body: str_repeat('c', ContactMessage::MAX_BODY_LENGTH + 1)))
            ->toThrow(InvalidValueObjectException::class);
    });

    it('rejects CR/LF header injection in name and subject', function (string $payload): void {
        expect(fn () => makeContactMessage(name: $payload))
            ->toThrow(InvalidValueObjectException::class);
        expect(fn () => makeContactMessage(subject: $payload))
            ->toThrow(InvalidValueObjectException::class);
    })->with([
        "Evil\r\nBcc: victim@example.com",
        "Evil\nBcc: victim@example.com",
        "Evil\rBcc: victim@example.com",
        "Trailing\r\n",
        "Trailing\n",
        "Trailing\r",
    ]);
});

describe('SendContactMessage use case', function (): void {
    it('saves the message and delivers it strictly to the tenant contact email', function (): void {
        $tenant = makeContactTenant();

        $repo = new class implements ContactMessageRepository
        {
            /** @var list<ContactMessage> */
            public array $saved = [];

            public function save(ContactMessage $message): void
            {
                $this->saved[] = $message;
            }

            public function listForTenant(TenantId $tenantId): array
            {
                return array_values(array_filter(
                    $this->saved,
                    static fn (ContactMessage $m): bool => $m->tenantId->equals($tenantId),
                ));
            }
        };

        $mailer = new class implements ContactMailer
        {
            /** @var list<array{message: ContactMessage, recipient: EmailAddress, tenantName: string}> */
            public array $sent = [];

            public function send(ContactMessage $message, EmailAddress $recipient, string $tenantName): void
            {
                $this->sent[] = [
                    'message' => $message,
                    'recipient' => $recipient,
                    'tenantName' => $tenantName,
                ];
            }
        };

        $clock = makeContactFixedClock('2026-12-27T14:30:00+00:00');
        $useCase = new SendContactMessage(
            makeContactFixedIdGenerator('01950f4c-8d12-7b22-a3e1-9d09f34a0010'),
            $clock,
            $repo,
            $mailer,
        );

        $input = new SendContactMessageInput(
            name: '  Carlos Ruiz  ',
            email: '  Carlos@Visitor.Example  ',
            subject: '  Visita guiada  ',
            body: '  Queremos reservar para el sábado.  ',
        );

        $result = $useCase->execute($tenant, $input);

        expect($repo->saved)->toHaveCount(1)
            ->and($result->id->value())->toBe('01950f4c-8d12-7b22-a3e1-9d09f34a0010')
            ->and($result->tenantId->equals($tenant->id))->toBeTrue()
            ->and($result->name)->toBe('Carlos Ruiz')
            ->and($result->email->value())->toBe('carlos@visitor.example')
            ->and($result->subject)->toBe('Visita guiada')
            ->and($result->body)->toBe('Queremos reservar para el sábado.')
            ->and($result->createdAt)->toEqual($clock->now());

        expect($mailer->sent)->toHaveCount(1)
            ->and($mailer->sent[0]['message'])->toBe($result)
            ->and($mailer->sent[0]['recipient']->equals($tenant->settings->contactEmail))->toBeTrue()
            ->and($mailer->sent[0]['recipient']->equals($result->email))->toBeFalse()
            ->and($mailer->sent[0]['tenantName'])->toBe('Purullena');
    });

    it('throws before saving or sending when sender email is invalid', function (): void {
        $tenant = makeContactTenant();

        $repo = new class implements ContactMessageRepository
        {
            public bool $saved = false;

            public function save(ContactMessage $message): void
            {
                $this->saved = true;
            }

            public function listForTenant(TenantId $tenantId): array
            {
                return [];
            }
        };

        $mailer = new class implements ContactMailer
        {
            public bool $sent = false;

            public function send(ContactMessage $message, EmailAddress $recipient, string $tenantName): void
            {
                $this->sent = true;
            }
        };

        $useCase = new SendContactMessage(
            makeContactFixedIdGenerator('01950f4c-8d12-7b22-a3e1-9d09f34a0099'),
            makeContactFixedClock('2026-12-27T14:30:00+00:00'),
            $repo,
            $mailer,
        );

        expect(fn () => $useCase->execute($tenant, new SendContactMessageInput(
            name: 'Attacker',
            email: 'not-an-email',
            subject: 'Hello',
            body: 'Body',
        )))->toThrow(InvalidValueObjectException::class);

        expect($repo->saved)->toBeFalse()
            ->and($mailer->sent)->toBeFalse();
    });
});
