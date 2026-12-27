<?php

declare(strict_types=1);

namespace App\Providers;

use CeliaCity\Contact\Domain\ContactMailer;
use CeliaCity\Contact\Domain\ContactMessageRepository;
use CeliaCity\Contact\Infrastructure\Mail\LaravelContactMailer;
use CeliaCity\Contact\Infrastructure\Persistence\Eloquent\EloquentContactMessageRepository;
use Illuminate\Support\ServiceProvider;

final class ContactServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ContactMessageRepository::class, EloquentContactMessageRepository::class);
        $this->app->bind(ContactMailer::class, LaravelContactMailer::class);
    }
}
