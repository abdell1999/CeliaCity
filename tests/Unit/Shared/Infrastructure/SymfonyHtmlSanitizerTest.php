<?php

declare(strict_types=1);

use CeliaCity\Shared\Application\HtmlSanitizer;
use CeliaCity\Shared\Infrastructure\Security\SymfonyHtmlSanitizer;

it('implements the Shared Application HtmlSanitizer port', function (): void {
    $sanitizer = new SymfonyHtmlSanitizer;

    expect($sanitizer)->toBeInstanceOf(HtmlSanitizer::class);
});

it('strips script, style, iframe, event handlers, and javascript URIs', function (): void {
    $sanitizer = new SymfonyHtmlSanitizer;

    $dirty = <<<'HTML'
        <p onerror="alert(1)" onclick="steal()">Texto seguro</p>
        <script>alert('xss')</script>
        <style>body { display: none; }</style>
        <iframe src="https://evil.example/embed"></iframe>
        <a href="javascript:alert('xss')" onmouseover="evil()">Enlace malicioso</a>
        <img src="x" onerror="alert(1)">
        HTML;

    $clean = $sanitizer->sanitize($dirty);

    expect($clean)
        ->toContain('<p>Texto seguro</p>')
        ->not->toContain('<script')
        ->not->toContain("alert('xss')")
        ->not->toContain('<style')
        ->not->toContain('display: none')
        ->not->toContain('<iframe')
        ->not->toContain('onerror')
        ->not->toContain('onclick')
        ->not->toContain('onmouseover')
        ->not->toContain('javascript:')
        ->not->toContain('<img');
});

it('allows safe formatting tags and enforces rel on https and http links', function (): void {
    $sanitizer = new SymfonyHtmlSanitizer;

    $html = <<<'HTML'
        <h2>Historia</h2>
        <p>Un lugar <strong>imprescindible</strong> y <em>único</em>.</p>
        <a href="https://celiacity.example/guia" title="Guía" rel="opener">Visitar</a>
        <a href="http://ayuntamiento.example">Web municipal</a>
        HTML;

    $clean = $sanitizer->sanitize($html);

    expect($clean)
        ->toContain('<h2>Historia</h2>')
        ->toContain('<p>Un lugar <strong>imprescindible</strong> y <em>único</em>.</p>')
        ->toContain('href="https://celiacity.example/guia"')
        ->toContain('title="Guía"')
        ->toContain('rel="noopener noreferrer nofollow"')
        ->not->toContain('rel="opener"')
        ->toContain('href="http://ayuntamiento.example"');
});
