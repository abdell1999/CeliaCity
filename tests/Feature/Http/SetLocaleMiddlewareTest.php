<?php

declare(strict_types=1);

use App\Http\Middleware\SetLocaleMiddleware;

it('sets locale from unencrypted cc_locale cookie and renders html lang', function (): void {
    $response = $this->withUnencryptedCookie(SetLocaleMiddleware::COOKIE_NAME, 'en')
        ->get('/');

    $response->assertOk();
    expect(app()->getLocale())->toBe('en');
    expect($response->getContent())->toContain('<html lang="en" dir="ltr">');
});

it('sets RTL direction on SSR when Arabic locale is active', function (): void {
    $response = $this->withUnencryptedCookie(SetLocaleMiddleware::COOKIE_NAME, 'ar')
        ->get('/');

    $response->assertOk();
    expect(app()->getLocale())->toBe('ar');
    expect($response->getContent())->toContain('<html lang="ar" dir="rtl">');
});

it('falls back to Accept-Language when cookie is missing or invalid', function (): void {
    $response = $this->withUnencryptedCookie(SetLocaleMiddleware::COOKIE_NAME, 'invalid-lang')
        ->withHeader('Accept-Language', 'en-US,en;q=0.9,es;q=0.8')
        ->get('/');

    $response->assertOk();
    expect(app()->getLocale())->toBe('en');
});

it('defaults to Spanish when no cookie or supported Accept-Language matches', function (): void {
    $response = $this->withHeader('Accept-Language', 'de-DE,de;q=0.9')
        ->get('/');

    $response->assertOk();
    expect(app()->getLocale())->toBe('es');
    expect($response->getContent())->toContain('<html lang="es" dir="ltr">');
});
