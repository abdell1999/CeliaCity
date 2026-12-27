<?php

declare(strict_types=1);

use CeliaCity\Contact\Application\SendContactMessage;
use CeliaCity\Contact\Application\SendContactMessageInput;
use CeliaCity\Contact\Domain\ContactMessage;
use CeliaCity\Contact\Domain\ContactMessageId;
use CeliaCity\Contact\Domain\ContactMessageRepository;
use CeliaCity\Contact\Infrastructure\Mail\ContactMessageMail;
use CeliaCity\Contact\Infrastructure\Persistence\Eloquent\ContactMessageModel;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Mail;

function createContactTestTenant(string $id, string $slug): Tenant
{
    $tenant = new Tenant(
        id: TenantId::fromString($id),
        slug: Slug::fromString($slug),
        customDomain: null,
        name: ucfirst($slug),
        tagline: 'Portal de '.ucfirst($slug),
        status: TenantStatus::Active,
        theme: ThemeKey::Editorial,
        settings: new TenantSettings(
            shortDescription: 'Descripción breve',
            longDescription: 'Descripción larga',
            history: 'Historia municipal',
            contactEmail: EmailAddress::fromString('ayuntamiento@'.$slug.'.example'),
            mapCenterLat: 37.3478,
            mapCenterLng: -3.1825,
            mapZoom: 15,
            commentModeration: true,
        ),
    );

    app(TenantRepository::class)->save($tenant);

    return $tenant;
}

afterEach(function (): void {
    app(TenantContext::class)->clear();
});

describe('Contact Eloquent persistence, isolation, and mail delivery', function (): void {
    it('round-trips contact messages in PostgreSQL ordered newest-first', function (): void {
        $repo = app(ContactMessageRepository::class);
        $purullena = createContactTestTenant('01950f4c-8d12-7b22-a3e1-5d09f34b0101', 'purullena');

        $older = new ContactMessage(
            id: ContactMessageId::fromString('01950f4c-8d12-7b22-a3e1-9d09f34b0101'),
            tenantId: $purullena->id,
            name: 'Ana García',
            email: EmailAddress::fromString('ana@visitor.example'),
            subject: 'Primera consulta',
            body: 'Mensaje antiguo.',
            createdAt: new DateTimeImmutable('2026-12-27 09:00:00'),
        );
        $newer = new ContactMessage(
            id: ContactMessageId::fromString('01950f4c-8d12-7b22-a3e1-9d09f34b0102'),
            tenantId: $purullena->id,
            name: 'Luis Pérez',
            email: EmailAddress::fromString('luis@visitor.example'),
            subject: 'Segunda consulta',
            body: 'Mensaje reciente.',
            createdAt: new DateTimeImmutable('2026-12-27 11:30:00'),
        );

        $repo->save($older);
        $repo->save($newer);

        $messages = $repo->listForTenant($purullena->id);

        expect($messages)->toHaveCount(2)
            ->and($messages[0]->id->equals($newer->id))->toBeTrue()
            ->and($messages[0]->tenantId->equals($purullena->id))->toBeTrue()
            ->and($messages[0]->name)->toBe('Luis Pérez')
            ->and($messages[0]->email->value())->toBe('luis@visitor.example')
            ->and($messages[0]->subject)->toBe('Segunda consulta')
            ->and($messages[0]->body)->toBe('Mensaje reciente.')
            ->and($messages[0]->createdAt->format('Y-m-d H:i:s'))->toBe('2026-12-27 11:30:00')
            ->and($messages[1]->id->equals($older->id))->toBeTrue();
    });

    it('isolates listForTenant across tenants and prevents colliding ID overwrites', function (): void {
        $repo = app(ContactMessageRepository::class);
        $purullena = createContactTestTenant('01950f4c-8d12-7b22-a3e1-5d09f34b0201', 'purullena');
        $macael = createContactTestTenant('01950f4c-8d12-7b22-a3e1-5d09f34b0202', 'macael');

        $macaelMessage = new ContactMessage(
            id: ContactMessageId::fromString('01950f4c-8d12-7b22-a3e1-9d09f34b0201'),
            tenantId: $macael->id,
            name: 'Vecino Macael',
            email: EmailAddress::fromString('vecino@macael.example'),
            subject: 'Original Macael',
            body: 'Contenido original.',
            createdAt: new DateTimeImmutable('2026-12-27 10:00:00'),
        );
        $repo->save($macaelMessage);

        expect($repo->listForTenant($purullena->id))->toBe([])
            ->and($repo->listForTenant($macael->id))->toHaveCount(1);

        $forgedOverwrite = new ContactMessage(
            id: $macaelMessage->id,
            tenantId: $purullena->id,
            name: 'Atacante',
            email: EmailAddress::fromString('atacante@evil.example'),
            subject: 'Secuestrado',
            body: 'Intento de sobrescritura.',
            createdAt: new DateTimeImmutable('2026-12-27 10:05:00'),
        );

        expect(fn () => $repo->save($forgedOverwrite))->toThrow(QueryException::class);
        expect($repo->listForTenant($macael->id)[0]->subject)->toBe('Original Macael');
    });

    it('applies BelongsToTenant scope and auto-fills tenant_id from TenantContext', function (): void {
        $purullena = createContactTestTenant('01950f4c-8d12-7b22-a3e1-5d09f34b0301', 'purullena');
        $macael = createContactTestTenant('01950f4c-8d12-7b22-a3e1-5d09f34b0302', 'macael');
        $context = app(TenantContext::class);

        $context->set($purullena);
        $pRow = ContactMessageModel::query()->create([
            'id' => '01950f4c-8d12-7b22-a3e1-9d09f34b0301',
            'name' => 'Purullena Sender',
            'email' => 'p@visitor.example',
            'subject' => 'Purullena Subject',
            'body' => 'Purullena Body',
            'created_at' => new DateTimeImmutable('2026-12-27 10:00:00'),
        ]);

        $context->set($macael);
        ContactMessageModel::query()->create([
            'id' => '01950f4c-8d12-7b22-a3e1-9d09f34b0302',
            'name' => 'Macael Sender',
            'email' => 'm@visitor.example',
            'subject' => 'Macael Subject',
            'body' => 'Macael Body',
            'created_at' => new DateTimeImmutable('2026-12-27 10:00:00'),
        ]);

        $context->set($purullena);
        $scoped = ContactMessageModel::query()->get();

        expect($pRow->tenant_id)->toBe($purullena->id->value())
            ->and($scoped)->toHaveCount(1)
            ->and($scoped[0]->subject)->toBe('Purullena Subject');
    });

    it('sends ContactMessageMail to tenant contactEmail with sender as replyTo and plain-text body', function (): void {
        Mail::fake();

        $purullena = createContactTestTenant('01950f4c-8d12-7b22-a3e1-5d09f34b0401', 'purullena');
        $senderEmail = 'visitante@externo.example';
        $xssPayload = '<script>alert("xss")</script> Hola';

        $saved = app(SendContactMessage::class)->execute(
            $purullena,
            new SendContactMessageInput(
                name: 'Elena Torres',
                email: $senderEmail,
                subject: 'Duda sobre rutas',
                body: $xssPayload,
            ),
        );

        expect(app(ContactMessageRepository::class)->listForTenant($purullena->id))
            ->toHaveCount(1);

        Mail::assertSent(ContactMessageMail::class, 1);

        Mail::assertSent(ContactMessageMail::class, function (ContactMessageMail $mail) use ($purullena, $senderEmail, $saved, $xssPayload): bool {
            expect($mail->hasTo($purullena->settings->contactEmail->value()))->toBeTrue()
                ->and($mail->hasTo($senderEmail))->toBeFalse()
                ->and($mail->hasReplyTo($senderEmail, 'Elena Torres'))->toBeTrue()
                ->and($mail->hasSubject('[Purullena] Duda sobre rutas'))->toBeTrue()
                ->and($mail->contactMessage->id->equals($saved->id))->toBeTrue();

            $mail->assertSeeInText('Elena Torres');
            $mail->assertSeeInText($senderEmail);
            $mail->assertSeeInText($xssPayload);

            return true;
        });

        Mail::assertNotSent(ContactMessageMail::class, fn (ContactMessageMail $mail): bool => $mail->hasTo($senderEmail));
    });
});
