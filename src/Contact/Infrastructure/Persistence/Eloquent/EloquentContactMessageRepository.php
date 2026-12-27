<?php

declare(strict_types=1);

namespace CeliaCity\Contact\Infrastructure\Persistence\Eloquent;

use CeliaCity\Contact\Domain\ContactMessage;
use CeliaCity\Contact\Domain\ContactMessageId;
use CeliaCity\Contact\Domain\ContactMessageRepository;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Infrastructure\Persistence\Eloquent\TenantScope;

final class EloquentContactMessageRepository implements ContactMessageRepository
{
    public function save(ContactMessage $message): void
    {
        ContactMessageModel::query()
            ->withoutGlobalScope(TenantScope::class)
            ->updateOrCreate(
                [
                    'id' => $message->id->value(),
                    'tenant_id' => $message->tenantId->value(),
                ],
                [
                    'name' => $message->name,
                    'email' => $message->email->value(),
                    'subject' => $message->subject,
                    'body' => $message->body,
                    'created_at' => $message->createdAt,
                ],
            );
    }

    /**
     * @return list<ContactMessage>
     */
    public function listForTenant(TenantId $tenantId): array
    {
        $models = ContactMessageModel::query()
            ->where('tenant_id', $tenantId->value())
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $messages = [];
        foreach ($models as $model) {
            $messages[] = $this->toDomain($model);
        }

        return $messages;
    }

    private function toDomain(ContactMessageModel $model): ContactMessage
    {
        return new ContactMessage(
            id: ContactMessageId::fromString($model->id),
            tenantId: TenantId::fromString($model->tenant_id),
            name: $model->name,
            email: EmailAddress::fromString($model->email),
            subject: $model->subject,
            body: $model->body,
            createdAt: $model->created_at,
        );
    }
}
