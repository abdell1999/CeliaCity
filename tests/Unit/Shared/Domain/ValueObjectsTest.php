<?php

declare(strict_types=1);

use CeliaCity\Shared\Domain\Exception\DomainException;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

describe('TenantId', function (): void {
    it('creates a normalized lowercase TenantId from a valid UUID', function (): void {
        $raw = '  550E8400-E29B-41D4-A716-446655440000  ';
        $expected = '550e8400-e29b-41d4-a716-446655440000';

        $id = TenantId::fromString($raw);
        $same = TenantId::fromString($expected);
        $other = TenantId::fromString('6ba7b810-9dad-11d1-80b4-00c04fd430c8');

        expect($id->value())->toBe($expected)
            ->and((string) $id)->toBe($expected)
            ->and($id->equals($same))->toBeTrue()
            ->and($id->equals($other))->toBeFalse();
    });

    it('rejects invalid UUID strings', function (string $invalid): void {
        expect(fn () => TenantId::fromString($invalid))
            ->toThrow(InvalidValueObjectException::class);
    })->with([
        'empty' => [''],
        'whitespace' => ['   '],
        'not a uuid' => ['tenant-123'],
        'too short' => ['550e8400-e29b-41d4-a716-44665544000'],
        'non-hex character' => ['550e8400-e29b-41d4-a716-44665544000g'],
        'missing hyphens' => ['550e8400e29b41d4a716446655440000'],
    ]);

    it('throws an InvalidValueObjectException that extends DomainException', function (): void {
        expect(fn () => TenantId::fromString('invalid'))
            ->toThrow(DomainException::class);
    });
});

describe('Slug', function (): void {
    it('normalizes Spanish accents and punctuation from text', function (string $text, string $expected): void {
        $slug = Slug::fromText($text);

        expect($slug->value())->toBe($expected)
            ->and((string) $slug)->toBe($expected);
    })->with([
        'accents and punctuation' => ['Iglesia Parroquial de San Martín!', 'iglesia-parroquial-de-san-martin'],
        'tilde n' => ['Peña de los Enamorados', 'pena-de-los-enamorados'],
        'diaeresis u' => ['Pingüino', 'pinguino'],
        'all Spanish diacritics' => ['áéíóúüñ ÁÉÍÓÚÜÑ', 'aeiouun-aeiouun'],
        'literal apostrophe' => ["L'Hospitalet", 'l-hospitalet'],
        'extra whitespace and dashes' => ['  Museo --- de Antequera...  ', 'museo-de-antequera'],
        'numbers preserved' => ['Ruta 4x4 Sierra Norte', 'ruta-4x4-sierra-norte'],
    ]);

    it('validates and compares slugs created from string', function (): void {
        $slug = Slug::fromString('san-martin-2');
        $same = Slug::fromString('san-martin-2');
        $other = Slug::fromString('santa-maria');

        expect($slug->value())->toBe('san-martin-2')
            ->and((string) $slug)->toBe('san-martin-2')
            ->and($slug->equals($same))->toBeTrue()
            ->and($slug->equals($other))->toBeFalse();
    });

    it('rejects empty or symbol-only input for fromText', function (string $input): void {
        expect(fn () => Slug::fromText($input))
            ->toThrow(InvalidValueObjectException::class);
    })->with([
        'empty' => [''],
        'whitespace only' => ['   '],
        'symbols only' => ['!@#$%^&*()---...'],
    ]);

    it('rejects invalid strings for fromString', function (string $input): void {
        expect(fn () => Slug::fromString($input))
            ->toThrow(InvalidValueObjectException::class);
    })->with([
        'empty' => [''],
        'uppercase' => ['San-Martin'],
        'spaces' => ['san martin'],
        'leading hyphen' => ['-san-martin'],
        'trailing hyphen' => ['san-martin-'],
        'double hyphen' => ['san--martin'],
        'accented' => ['san-martín'],
        'underscore' => ['san_martin'],
        'trailing newline' => ["san-martin\n"],
    ]);
});

describe('EmailAddress', function (): void {
    it('trims, lowercases, and validates email addresses', function (): void {
        $email = EmailAddress::fromString('  Info@CeliaCity.ES  ');
        $same = EmailAddress::fromString('info@celiacity.es');
        $other = EmailAddress::fromString('admin@celiacity.es');

        expect($email->value())->toBe('info@celiacity.es')
            ->and((string) $email)->toBe('info@celiacity.es')
            ->and($email->equals($same))->toBeTrue()
            ->and($email->equals($other))->toBeFalse();
    });

    it('rejects invalid email addresses', function (string $invalid): void {
        expect(fn () => EmailAddress::fromString($invalid))
            ->toThrow(InvalidValueObjectException::class);
    })->with([
        'empty' => [''],
        'whitespace' => ['   '],
        'missing at' => ['info.celiacity.es'],
        'missing domain' => ['info@'],
        'missing local part' => ['@celiacity.es'],
        'internal space' => ['info @celiacity.es'],
        'missing tld' => ['info@localhost'],
    ]);
});

describe('Coordinates', function (): void {
    it('stores valid coordinates including exact bounds and compares equality', function (float $lat, float $lng): void {
        $coordinates = new Coordinates($lat, $lng);
        $same = new Coordinates($lat, $lng);
        $different = new Coordinates(0.0, 1.0);

        expect($coordinates->latitude())->toBe($lat)
            ->and($coordinates->longitude())->toBe($lng)
            ->and($coordinates->equals($same))->toBeTrue()
            ->and($coordinates->equals($different))->toBeFalse();
    })->with([
        'antequera' => [37.0185, -4.5608],
        'origin' => [0.0, 0.0],
        'south-west bound' => [-90.0, -180.0],
        'north-east bound' => [90.0, 180.0],
    ]);

    it('rejects out-of-range coordinates', function (float $lat, float $lng): void {
        expect(fn () => new Coordinates($lat, $lng))
            ->toThrow(InvalidValueObjectException::class);
    })->with([
        [91.0, 0.0],
        [-91.0, 0.0],
        [0.0, 181.0],
        [0.0, -181.0],
    ]);

    it('rejects non-finite coordinates', function (float $lat, float $lng): void {
        expect(fn () => new Coordinates($lat, $lng))
            ->toThrow(InvalidValueObjectException::class);
    })->with([
        'lat NaN' => [NAN, 0.0],
        'lng NaN' => [0.0, NAN],
        'lat INF' => [INF, 0.0],
        'lat -INF' => [-INF, 0.0],
        'lng INF' => [0.0, INF],
        'lng -INF' => [0.0, -INF],
    ]);
});
