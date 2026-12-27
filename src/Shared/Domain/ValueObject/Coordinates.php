<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Domain\ValueObject;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;

final readonly class Coordinates
{
    public function __construct(
        private float $latitude,
        private float $longitude,
    ) {
        if (! is_finite($this->latitude) || $this->latitude < -90.0 || $this->latitude > 90.0) {
            throw InvalidValueObjectException::because(
                sprintf('Latitude must be a finite number between -90 and 90, got %s.', (string) $this->latitude),
            );
        }

        if (! is_finite($this->longitude) || $this->longitude < -180.0 || $this->longitude > 180.0) {
            throw InvalidValueObjectException::because(
                sprintf('Longitude must be a finite number between -180 and 180, got %s.', (string) $this->longitude),
            );
        }
    }

    public function latitude(): float
    {
        return $this->latitude;
    }

    public function longitude(): float
    {
        return $this->longitude;
    }

    public function equals(self $other): bool
    {
        return $this->latitude === $other->latitude && $this->longitude === $other->longitude;
    }
}
