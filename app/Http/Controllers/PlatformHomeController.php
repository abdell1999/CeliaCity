<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Presenters\CatalogPresenter;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use Inertia\Inertia;
use Inertia\Response;

final class PlatformHomeController extends Controller
{
    public function __construct(
        private readonly TenantRepository $tenants,
        private readonly CatalogPresenter $presenter,
    ) {}

    public function __invoke(): Response
    {
        $mode = config('tenancy.mode', 'path');
        $modeString = is_string($mode) ? $mode : 'path';

        $tenants = array_map(
            fn (Tenant $tenant): array => [
                'slug' => $tenant->slug->value(),
                'name' => $tenant->name,
                'tagline' => $tenant->tagline,
                'theme' => $tenant->theme->value,
                'url' => $this->tenantUrl($tenant, $modeString),
                'shortDescription' => $tenant->settings->shortDescription,
                'coverUrl' => $tenant->settings->coverPath !== null && $tenant->settings->coverPath !== ''
                    ? $this->presenter->storageUrl('public', $tenant->settings->coverPath)
                    : null,
            ],
            $this->tenants->allActive(),
        );

        return Inertia::render('Platform/Home', [
            'tenants' => $tenants,
        ]);
    }

    private function tenantUrl(Tenant $tenant, string $mode): string
    {
        return match ($mode) {
            'subdomain' => route('tenant.home', ['tenant' => $tenant->slug->value()]),
            'single' => route('tenant.home', absolute: false),
            default => route('tenant.home', ['tenant' => $tenant->slug->value()], absolute: false),
        };
    }
}
