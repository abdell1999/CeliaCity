<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">
        <script src="/theme-init.js"></script>

        <title inertia>{{ config('app.name', 'CeliaCity') }}</title>

        @vite(['resources/js/app.ts'])
        @inertiaHead
    </head>
    <body class="antialiased min-h-screen bg-[var(--cc-bg)] text-[var(--cc-ink)]">
        @inertia
    </body>
</html>
