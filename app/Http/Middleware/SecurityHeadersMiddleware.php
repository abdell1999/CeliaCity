<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class SecurityHeadersMiddleware
{
    private const array VITE_DEV_HTTP_ORIGINS = [
        'http://localhost:5173',
        'http://127.0.0.1:5173',
    ];

    private const array VITE_DEV_CONNECT_ORIGINS = [
        'http://localhost:5173',
        'ws://localhost:5173',
        'http://127.0.0.1:5173',
        'ws://127.0.0.1:5173',
    ];

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(self)');
        $response->headers->set('Content-Security-Policy', $this->contentSecurityPolicy());

        return $response;
    }

    private function contentSecurityPolicy(): string
    {
        $tileOrigin = $this->tileOrigin();
        $imgSources = ["'self'", 'data:', 'blob:'];
        if ($tileOrigin !== '') {
            $imgSources[] = $tileOrigin;
        }

        if (app()->environment('local')) {
            $viteHttp = implode(' ', self::VITE_DEV_HTTP_ORIGINS);
            $viteConnect = implode(' ', self::VITE_DEV_CONNECT_ORIGINS);

            return implode('; ', [
                "default-src 'self'",
                'img-src '.implode(' ', $imgSources).' '.$viteHttp,
                "font-src 'self' data: ".$viteHttp,
                "style-src 'self' 'unsafe-inline' ".$viteHttp,
                "script-src 'self' 'unsafe-inline' ".$viteHttp,
                "connect-src 'self' ".$viteConnect,
                "frame-ancestors 'none'",
                "base-uri 'self'",
                "form-action 'self'",
            ]);
        }

        return implode('; ', [
            "default-src 'self'",
            'img-src '.implode(' ', $imgSources),
            "font-src 'self' data:",
            "style-src 'self' 'unsafe-inline'",
            "script-src 'self'",
            "connect-src 'self'",
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
        ]);
    }

    private function tileOrigin(): string
    {
        $tileUrl = config('map.tile_url', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png');

        if (! is_string($tileUrl) || $tileUrl === '') {
            return '';
        }

        $parts = parse_url($tileUrl);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            return '';
        }

        $origin = $parts['scheme'].'://'.$parts['host'];

        if (isset($parts['port'])) {
            $origin .= ':'.$parts['port'];
        }

        return $origin;
    }
}
