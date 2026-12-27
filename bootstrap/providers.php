<?php

declare(strict_types=1);

use App\Providers\AppServiceProvider;
use App\Providers\SharedServiceProvider;
use App\Providers\TenancyServiceProvider;

return [
    AppServiceProvider::class,
    SharedServiceProvider::class,
    TenancyServiceProvider::class,
];
