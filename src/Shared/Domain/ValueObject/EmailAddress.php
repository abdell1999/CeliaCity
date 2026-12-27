<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Domain\ValueObject;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use Stringable;

final readonly class EmailAddress implements Stringable
{
    private function __construct(
        private string $value,
    ) {
        if (filter_var($this->value, FILTER_VALIDATE_EMAIL) === false) {
            throw InvalidValueObjectException::because(
                sprintf('Invalid email address: "%s".', $this->value),
            );
        }
    }

    public static function fromString(string $value): self
    {
        return new self(strtolower(trim($value)));
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
