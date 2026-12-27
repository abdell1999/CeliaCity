<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Domain\ValueObject;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use Stringable;

readonly class EntityId implements Stringable
{
    private const string UUID_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/i';

    final protected function __construct(
        private string $value,
    ) {
        if (preg_match(self::UUID_PATTERN, $this->value) !== 1) {
            throw InvalidValueObjectException::because(
                sprintf('Invalid UUID value: "%s".', $this->value),
            );
        }
    }

    public static function fromString(string $value): static
    {
        return new static(strtolower(trim($value)));
    }

    public function value(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this::class === $other::class && $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
