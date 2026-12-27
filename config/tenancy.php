<?php

declare(strict_types=1);

return [
    'mode' => env('TENANCY_MODE', 'path'),

    'base_domain' => env('TENANCY_BASE_DOMAIN', 'celiacity.localhost'),

    'default_slug' => env('TENANCY_DEFAULT_SLUG', 'purullena'),

    'path_prefix' => env('TENANCY_PATH_PREFIX', 't'),

    'reserved_subdomains' => [
        'www',
        'app',
        'admin',
        'api',
        'assets',
        'cdn',
        'mail',
    ],
];
