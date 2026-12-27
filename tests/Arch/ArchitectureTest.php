<?php

declare(strict_types=1);

// Pest's arch finder throws DirectoryNotFoundException when a wildcard namespace
// resolves to no existing directories. Once any module creates src/*/Application,
// these checks activate automatically.
$hasApplicationLayer = (glob(__DIR__.'/../../src/*/Application', GLOB_ONLYDIR) ?: []) !== [];

arch('domain layer stays framework-agnostic')
    ->expect('CeliaCity\*\Domain')
    ->not->toUse([
        'Illuminate',
        'Inertia',
        'Laravel',
        'Symfony\Component\HttpFoundation',
    ]);

arch('domain never depends on infrastructure')
    ->expect('CeliaCity\*\Domain')
    ->not->toUse('CeliaCity\*\Infrastructure');

arch('domain never depends on application')
    ->skip(! $hasApplicationLayer, 'No src/*/Application directories exist yet.')
    ->expect('CeliaCity\*\Domain')
    ->not->toUse('CeliaCity\*\Application');

arch('application never depends on infrastructure')
    ->skip(! $hasApplicationLayer, 'No src/*/Application directories exist yet.')
    ->expect('CeliaCity\*\Application')
    ->not->toUse('CeliaCity\*\Infrastructure');

arch('strict types declared across src')
    ->expect('CeliaCity')
    ->toUseStrictTypes();
