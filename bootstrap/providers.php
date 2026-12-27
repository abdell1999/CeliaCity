<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Providers\CatalogServiceProvider;
use App\Providers\CommunityServiceProvider;
use App\Providers\IdentityServiceProvider;
use App\Providers\MediaServiceProvider;
use App\Providers\SharedServiceProvider;
use App\Providers\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    CatalogServiceProvider::class,
    CommunityServiceProvider::class,
    IdentityServiceProvider::class,
    MediaServiceProvider::class,
    SharedServiceProvider::class,
    TenancyServiceProvider::class,
];
