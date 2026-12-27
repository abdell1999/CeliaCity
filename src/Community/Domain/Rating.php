<?php

declare(strict_types=1);

namespace CeliaCity\Community\Domain;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;

final readonly class Rating
{
    public const int MIN = 1;

    public const int MAX = 5;

    public function __construct(
        private int $value,
    ) {
        if ($this->value < self::MIN || $this->value > self::MAX) {
            throw InvalidValueObjectException::because(
                sprintf('Rating must be between %d and %d, got %d.', self::MIN, self::MAX, $this->value),
            );
        }
    }

    public static function fromInt(int $value): self
    {
        return new self($value);
    }

    public function value(): int
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}
