<?php

declare(strict_types=1);

namespace App\Providers;

use CeliaCity\Shared\Application\Clock;
use CeliaCity\Shared\Application\HtmlSanitizer;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Application\TransactionManager;
use CeliaCity\Shared\Infrastructure\Database\DatabaseTransactionManager;
use CeliaCity\Shared\Infrastructure\Id\StrUuidV7Generator;
use CeliaCity\Shared\Infrastructure\Security\SymfonyHtmlSanitizer;
use CeliaCity\Shared\Infrastructure\Time\SystemClock;
use Illuminate\Support\ServiceProvider;

final class SharedServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(IdGenerator::class, StrUuidV7Generator::class);
        $this->app->singleton(Clock::class, SystemClock::class);
        $this->app->singleton(HtmlSanitizer::class, SymfonyHtmlSanitizer::class);
        $this->app->singleton(TransactionManager::class, DatabaseTransactionManager::class);
    }
}
