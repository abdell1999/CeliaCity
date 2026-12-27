<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetLocaleMiddleware
{
    public const COOKIE_NAME = 'cc_locale';

    /** @var list<string> */
    private const SUPPORTED = ['es', 'en', 'ar'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        app()->setLocale($locale);

        return $next($request);
    }

    private function resolveLocale(Request $request): string
    {
        $cookie = $request->cookie(self::COOKIE_NAME);

        if (is_string($cookie)) {
            $normalized = strtolower(trim($cookie));
            if (in_array($normalized, self::SUPPORTED, true)) {
                return $normalized;
            }
        }

        $preferred = $request->getPreferredLanguage(self::SUPPORTED);

        return is_string($preferred) && in_array($preferred, self::SUPPORTED, true)
            ? $preferred
            : 'es';
    }
}
