<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $email = $request->input('email');
            $normalizedEmail = is_string($email) ? strtolower(trim($email)) : '';

            return Limit::perMinute(5)->by($normalizedEmail.'|'.($request->ip() ?? 'unknown'));
        });

        RateLimiter::for('register', function (Request $request): Limit {
            return Limit::perHour(5)->by($request->ip() ?? 'unknown');
        });

        RateLimiter::for('comments', function (Request $request): Limit {
            $userId = $request->user()?->getAuthIdentifier();
            $key = is_string($userId) || is_int($userId) ? (string) $userId : ($request->ip() ?? 'unknown');

            return Limit::perMinute(10)->by($key);
        });

        RateLimiter::for('contact', function (Request $request): Limit {
            return Limit::perMinutes(10, 5)->by($request->ip() ?? 'unknown');
        });

        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->ip() ?? 'unknown');
        });

        RateLimiter::for('uploads', function (Request $request): Limit {
            $userId = $request->user()?->getAuthIdentifier();
            $key = is_string($userId) || is_int($userId) ? (string) $userId : ($request->ip() ?? 'unknown');

            return Limit::perMinute(20)->by($key);
        });
    }
}
