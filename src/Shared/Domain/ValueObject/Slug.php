<?php

declare(strict_types=1);

namespace CeliaCity\Shared\Domain\ValueObject;

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use Stringable;
use Transliterator;

final readonly class Slug implements Stringable
{
    private const string PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*\z/';

    private function __construct(
        private string $value,
    ) {
        if (preg_match(self::PATTERN, $this->value) !== 1) {
            throw InvalidValueObjectException::because(
                sprintf('Invalid slug value: "%s".', $this->value),
            );
        }
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public static function fromText(string $text): self
    {
        $trimmed = trim($text);

        if ($trimmed === '') {
            throw InvalidValueObjectException::because('Slug text cannot be empty.');
        }

        $transliterator = Transliterator::create('Any-Latin; Latin-ASCII');

        if ($transliterator !== null) {
            $transliterated = $transliterator->transliterate($trimmed);

            if ($transliterated === false) {
                throw InvalidValueObjectException::because(
                    sprintf('Unable to transliterate slug text: "%s".', $text),
                );
            }

            $normalized = strtolower($transliterated);
        } else {
            $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $trimmed);

            if ($transliterated === false) {
                throw InvalidValueObjectException::because(
                    sprintf('Unable to transliterate slug text: "%s".', $text),
                );
            }

            $normalized = strtolower($transliterated);
            $normalized = preg_replace('/[\'`^~"]+/', '', $normalized) ?? '';
        }

        $normalized = preg_replace('/[^a-z0-9]+/', '-', $normalized) ?? '';
        $normalized = trim($normalized, '-');

        if ($normalized === '') {
            throw InvalidValueObjectException::because(
                sprintf('Slug text "%s" does not contain any usable characters.', $text),
            );
        }

        return new self($normalized);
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
