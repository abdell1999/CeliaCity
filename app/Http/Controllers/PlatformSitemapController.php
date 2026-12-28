<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use CeliaCity\Tenancy\Domain\TenantRepository;
use Illuminate\Http\Response;

final class PlatformSitemapController extends Controller
{
    public function __construct(
        private readonly TenantRepository $tenants,
    ) {}

    public function sitemap(): Response
    {
        $urls = [
            url('/'),
            url('/legal/aviso-legal'),
            url('/legal/privacidad'),
            url('/legal/cookies'),
        ];
        $mode = (string) config('tenancy.mode', 'path');
        $prefix = trim((string) config('tenancy.path_prefix', 't'), '/');
        $baseDomain = (string) config('tenancy.base_domain', 'celiacity.localhost');

        foreach ($this->tenants->allActive() as $tenant) {
            $slug = $tenant->slug->value();
            if ($mode === 'subdomain') {
                $scheme = request()->getScheme();
                $urls[] = "{$scheme}://{$slug}.{$baseDomain}/sitemap.xml";
            } elseif ($mode === 'single') {
                $urls[] = url('/sitemap.xml');
            } else {
                $urls[] = url("/{$prefix}/{$slug}");
                $urls[] = url("/{$prefix}/{$slug}/guia");
                $urls[] = url("/{$prefix}/{$slug}/rutas");
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $url) {
            $escaped = htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $xml .= "    <url><loc>{$escaped}</loc></url>\n";
        }

        $xml .= '</urlset>'."\n";

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }

    public function robots(): Response
    {
        $sitemapUrl = url('/sitemap.xml');

        $content = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /t/*/admin',
            'Disallow: /superadmin',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /perfil',
            '',
            "Sitemap: {$sitemapUrl}",
            '',
        ]);

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
