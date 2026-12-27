<?php

declare(strict_types=1);

use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Exception\TenantNotFoundException;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantResolutionInput;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use CeliaCity\Tenancy\Infrastructure\Resolvers\PathTenantResolver;
use CeliaCity\Tenancy\Infrastructure\Resolvers\SingleTenantResolver;
use CeliaCity\Tenancy\Infrastructure\Resolvers\SubdomainTenantResolver;

function makeTenant(string $slug, ?string $customDomain = null): Tenant
{
    return new Tenant(
        id: TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a0010'),
        slug: Slug::fromString($slug),
        customDomain: $customDomain,
        name: ucfirst($slug),
        tagline: 'Guía municipal',
        status: TenantStatus::Active,
        theme: ThemeKey::Editorial,
        settings: new TenantSettings(
            shortDescription: 'Descripción breve',
            longDescription: 'Descripción larga',
            history: 'Historia',
            contactEmail: EmailAddress::fromString('info@'.$slug.'.example'),
            mapCenterLat: 37.3327,
            mapCenterLng: -2.3047,
            mapZoom: 15,
            commentModeration: true,
        ),
    );
}

describe('SubdomainTenantResolver', function (): void {
    it('resolves tenant by valid subdomain', function (): void {
        $macael = makeTenant('macael');
        $repo = Mockery::mock(TenantRepository::class);
        $repo->shouldReceive('findActiveByCustomDomain')
            ->once()
            ->with('macael.celiacity.es')
            ->andReturnNull();
        $repo->shouldReceive('findActiveBySlug')
            ->once()
            ->with(Mockery::on(fn (Slug $s): bool => $s->value() === 'macael'))
            ->andReturn($macael);

        $resolver = new SubdomainTenantResolver($repo, 'celiacity.es', ['www', 'admin', 'api']);

        expect($resolver->resolve(new TenantResolutionInput('macael.celiacity.es', '/')))->toBe($macael);
    });

    it('ignores reserved subdomains, bare domain, nested subdomains, unrelated domains, and malformed subdomains without querying by slug', function (string $host): void {
        $repo = Mockery::mock(TenantRepository::class);
        $repo->shouldReceive('findActiveByCustomDomain')->once()->andReturnNull();
        $repo->shouldNotReceive('findActiveBySlug');

        $resolver = new SubdomainTenantResolver($repo, 'celiacity.es', ['www', 'admin', 'api']);

        expect($resolver->resolve(new TenantResolutionInput($host, '/')))->toBeNull();
    })->with([
        'reserved www' => ['www.celiacity.es'],
        'reserved admin' => ['admin.celiacity.es'],
        'reserved api' => ['api.celiacity.es'],
        'bare base domain' => ['celiacity.es'],
        'multi-level subdomain' => ['a.b.celiacity.es'],
        'unrelated domain' => ['macael.otherdomain.es'],
        'malformed subdomain' => ['bad!sub.celiacity.es'],
    ]);

    it('prioritizes exact custom domain match before subdomain lookup', function (): void {
        $macael = makeTenant('macael', 'turismomacael.example');
        $repo = Mockery::mock(TenantRepository::class);
        $repo->shouldReceive('findActiveByCustomDomain')
            ->once()
            ->with('turismomacael.example')
            ->andReturn($macael);
        $repo->shouldNotReceive('findActiveBySlug');

        $resolver = new SubdomainTenantResolver($repo, 'celiacity.es', ['www']);

        expect($resolver->resolve(new TenantResolutionInput('turismomacael.example', '/guia')))->toBe($macael);
    });
});

describe('PathTenantResolver', function (): void {
    it('resolves tenant by configured path prefix', function (): void {
        $purullena = makeTenant('purullena');
        $repo = Mockery::mock(TenantRepository::class);
        $repo->shouldReceive('findActiveBySlug')
            ->once()
            ->with(Mockery::on(fn (Slug $s): bool => $s->value() === 'purullena'))
            ->andReturn($purullena);

        $resolver = new PathTenantResolver($repo, 't');

        expect($resolver->resolve(new TenantResolutionInput('localhost', '/t/purullena/guia')))->toBe($purullena);
    });

    it('returns null for missing, wrong-prefix, or malformed slug paths without querying repository', function (string $path): void {
        $repo = Mockery::mock(TenantRepository::class);
        $repo->shouldNotReceive('findActiveBySlug');

        $resolver = new PathTenantResolver($repo, 't');

        expect($resolver->resolve(new TenantResolutionInput('localhost', $path)))->toBeNull();
    })->with([
        'root path' => ['/'],
        'prefix only' => ['/t'],
        'wrong prefix' => ['/other/purullena'],
        'malformed slug' => ['/t/BAD!SLUG/guia'],
    ]);
});

describe('SingleTenantResolver', function (): void {
    it('always resolves the configured default slug', function (): void {
        $purullena = makeTenant('purullena');
        $repo = Mockery::mock(TenantRepository::class);
        $repo->shouldReceive('findActiveBySlug')
            ->once()
            ->with(Mockery::on(fn (Slug $s): bool => $s->value() === 'purullena'))
            ->andReturn($purullena);

        $resolver = new SingleTenantResolver($repo, Slug::fromString('purullena'));

        expect($resolver->resolve(new TenantResolutionInput('localhost', '/')))->toBe($purullena);
    });
});

describe('TenantSettings', function (): void {
    it('round-trips toArray and fromArray cleanly', function (): void {
        $original = new TenantSettings(
            shortDescription: 'Pueblo del mármol',
            longDescription: 'Descripción detallada del municipio',
            history: 'Historia local',
            contactEmail: EmailAddress::fromString('info@macael.example'),
            mapCenterLat: 37.3327,
            mapCenterLng: -2.3047,
            mapZoom: 16,
            commentModeration: false,
            seoTitle: 'Turismo Macael',
            seoDescription: 'Guía oficial',
            ownerName: 'Ayuntamiento de Macael',
            logoPath: 'tenants/macael/logo.png',
            faviconPath: 'tenants/macael/favicon.ico',
            coverPath: 'tenants/macael/cover.webp',
            secondaryCoverPath: 'tenants/macael/cover-2.webp',
            featuredPlaceIds: ['place-1', 'place-2'],
        );

        $restored = TenantSettings::fromArray($original->toArray());

        expect($restored->toArray())->toBe($original->toArray())
            ->and($restored->contactEmail->equals($original->contactEmail))->toBeTrue()
            ->and($restored->mapZoom)->toBe(16)
            ->and($restored->commentModeration)->toBeFalse()
            ->and($restored->featuredPlaceIds)->toBe(['place-1', 'place-2']);
    });

    it('rejects invalid coordinates', function (float $lat, float $lng): void {
        expect(fn () => new TenantSettings(
            shortDescription: 'Breve',
            longDescription: 'Larga',
            history: 'Historia',
            contactEmail: EmailAddress::fromString('info@macael.example'),
            mapCenterLat: $lat,
            mapCenterLng: $lng,
        ))->toThrow(InvalidValueObjectException::class);
    })->with([
        'latitude too high' => [91.0, 0.0],
        'latitude too low' => [-91.0, 0.0],
        'longitude too high' => [0.0, 181.0],
        'longitude too low' => [0.0, -181.0],
    ]);

    it('rejects map zoom outside [1, 20]', function (int $zoom): void {
        expect(fn () => new TenantSettings(
            shortDescription: 'Breve',
            longDescription: 'Larga',
            history: 'Historia',
            contactEmail: EmailAddress::fromString('info@macael.example'),
            mapCenterLat: 37.3327,
            mapCenterLng: -2.3047,
            mapZoom: $zoom,
        ))->toThrow(InvalidValueObjectException::class);
    })->with([
        'zero' => [0],
        'negative' => [-5],
        'too high' => [21],
    ]);
});

describe('TenantContext', function (): void {
    it('tracks active tenant lifecycle accurately', function (): void {
        $context = new TenantContext;
        $tenant = makeTenant('macael');

        expect($context->current())->toBeNull()
            ->and($context->id())->toBeNull()
            ->and(fn () => $context->require())->toThrow(TenantNotFoundException::class)
            ->and(fn () => $context->requireId())->toThrow(TenantNotFoundException::class);

        $context->set($tenant);

        expect($context->current())->toBe($tenant)
            ->and($context->require())->toBe($tenant)
            ->and($context->id()?->equals($tenant->id))->toBeTrue()
            ->and($context->requireId()->equals($tenant->id))->toBeTrue();

        $context->clear();

        expect($context->current())->toBeNull()
            ->and($context->id())->toBeNull()
            ->and(fn () => $context->require())->toThrow(TenantNotFoundException::class);
    });
});
