<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <meta name="theme-color" content="#0f172a">
        <link rel="manifest" href="/manifest.webmanifest">
        <link rel="icon" type="image/svg+xml" href="/icons/celiacity-icon.svg">
        <script src="/theme-init.js"></script>
        <script src="/pwa-register.js" defer></script>

        <title inertia>{{ config('app.name', 'CeliaCity') }}</title>

        @isset($seo)
            <meta name="description" content="{{ $seo['description'] }}">
            <meta property="og:type" content="article">
            <meta property="og:title" content="{{ $seo['title'] }}">
            <meta property="og:description" content="{{ $seo['description'] }}">
            <meta property="og:url" content="{{ $seo['url'] }}">
            @if(!empty($seo['image']))
                <meta property="og:image" content="{{ $seo['image'] }}">
            @endif
            <meta name="twitter:card" content="{{ !empty($seo['image']) ? 'summary_large_image' : 'summary' }}">
            <script type="application/ld+json">{!! $seo['jsonLd'] !!}</script>
        @endisset

        @vite(['resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="antialiased min-h-screen bg-[var(--cc-bg)] text-[var(--cc-ink)]">
        @inertia
    </body>
</html>
