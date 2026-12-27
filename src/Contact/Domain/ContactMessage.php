<?php

declare(strict_types=1);

namespace CeliaCity\Contact\Domain;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use DateTimeImmutable;

final readonly class ContactMessage
{
    public const int MAX_NAME_LENGTH = 120;

    public const int MAX_SUBJECT_LENGTH = 180;

    public const int MAX_BODY_LENGTH = 5000;

    public string $name;

    public string $subject;

    public string $body;

    public function __construct(
        public ContactMessageId $id,
        public TenantId $tenantId,
        string $name,
        public EmailAddress $email,
        string $subject,
        string $body,
        public DateTimeImmutable $createdAt,
    ) {
        $this->name = $this->validateSingleLineHeaderField($name, 'name', self::MAX_NAME_LENGTH);
        $this->subject = $this->validateSingleLineHeaderField($subject, 'subject', self::MAX_SUBJECT_LENGTH);
        $this->body = $this->validateBody($body);
    }

    private function validateSingleLineHeaderField(string $value, string $field, int $maxLength): string
    {
        if (str_contains($value, "\r") || str_contains($value, "\n")) {
            throw InvalidValueObjectException::because(
                sprintf('Contact %s cannot contain newline characters.', $field),
            );
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            throw InvalidValueObjectException::because(
                sprintf('Contact %s cannot be empty.', $field),
            );
        }

        if (mb_strlen($trimmed) > $maxLength) {
            throw InvalidValueObjectException::because(
                sprintf('Contact %s cannot exceed %d characters.', $field, $maxLength),
            );
        }

        return $trimmed;
    }

    private function validateBody(string $body): string
    {
        $trimmed = trim($body);

        if ($trimmed === '') {
            throw InvalidValueObjectException::because('Contact body cannot be empty.');
        }

        if (mb_strlen($trimmed) > self::MAX_BODY_LENGTH) {
            throw InvalidValueObjectException::because(
                sprintf('Contact body cannot exceed %d characters.', self::MAX_BODY_LENGTH),
            );
        }

        return $trimmed;
    }
}
