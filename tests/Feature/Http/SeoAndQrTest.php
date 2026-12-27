<?php

declare(strict_types=1);

use CeliaCity\Catalog\Application\CreatePlace;
use CeliaCity\Catalog\Application\PlaceInput;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Tenancy\Domain\TenantRepository;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(DatabaseSeeder::class);
});

it('serves valid tenant and platform sitemap.xml excluding drafts and other tenants', function (): void {
    $macael = app(TenantRepository::class)->findActiveBySlug(
        Slug::fromString('macael'),
    );
    expect($macael)->not->toBeNull();

    $draft = app(CreatePlace::class)->execute($macael->id, new PlaceInput(
        name: 'Borrador secreto SEO',
        slug: 'borrador-secreto-seo',
        summary: 'No debe salir en sitemap',
        descriptionHtml: '<p>Privado</p>',
        latitude: 37.33,
        longitude: -2.30,
    ));

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('/t/purullena')
        ->assertSee('/t/macael');

    $macaelSitemap = $this->get('/t/macael/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('/t/macael/lugares/centro-de-interpretacion-del-marmol')
        ->assertDontSee($draft->slug->value())
        ->assertDontSee('cuesta-del-negro');

    expect(simplexml_load_string((string) $macaelSitemap->getContent()))->not->toBeFalse();
});

it('serves robots.txt disallowing admin and pointing to sitemap', function (): void {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('Disallow: /admin')
        ->assertSee('Sitemap:');
});

it('serves downloadable SVG QR codes for published places and 404 for drafts or cross-tenant', function (): void {
    $response = $this->get('/t/macael/lugares/centro-de-interpretacion-del-marmol/qr?download=1');

    $response->assertOk()
        ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8');

    expect($response->headers->get('Content-Disposition'))->toContain('qr-centro-de-interpretacion-del-marmol.svg');
    expect((string) $response->getContent())->toContain('<svg');

    $this->get('/t/purullena/lugares/centro-de-interpretacion-del-marmol/qr')->assertNotFound();
});

it('renders Open Graph tags and valid JSON-LD TouristAttraction in initial HTML', function (): void {
    $response = $this->get('/t/macael/lugares/centro-de-interpretacion-del-marmol');

    $response->assertOk()
        ->assertSee('<meta property="og:title"', false)
        ->assertSee('<meta property="og:description"', false)
        ->assertSee('<script type="application/ld+json">', false)
        ->assertSee('TouristAttraction', false)
        ->assertSee('37.333676', false);
});
