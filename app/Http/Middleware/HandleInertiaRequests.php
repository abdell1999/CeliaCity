<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use CeliaCity\Identity\Domain\MembershipRepository;
use CeliaCity\Identity\Domain\UserId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly MembershipRepository $memberships,
    ) {}

    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'tenancyMode' => $this->stringConfig('tenancy.mode', 'path'),
            'tenant' => fn (): ?array => $this->sharedTenant(),
            'pinnedAnnouncement' => fn (): ?array => $this->sharedPinnedAnnouncement(),
            'auth' => fn (): array => $this->sharedAuth($request),
            'flash' => [
                'success' => fn (): mixed => $request->hasSession() ? $request->session()->get('success') : null,
                'error' => fn (): mixed => $request->hasSession() ? $request->session()->get('error') : null,
            ],
            'mapConfig' => [
                'tileUrl' => $this->stringConfig('map.tile_url', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
                'tileAttribution' => $this->stringConfig('map.tile_attribution', '&copy; OpenStreetMap contributors'),
            ],
        ];
    }

    /** @return array<string, mixed>|null */
    private function sharedTenant(): ?array
    {
        $tenant = $this->tenantContext->current();

        if (! $tenant instanceof Tenant) {
            return null;
        }

        return [
            'id' => $tenant->id->value(),
            'slug' => $tenant->slug->value(),
            'name' => $tenant->name,
            'tagline' => $tenant->tagline,
            'theme' => $tenant->theme->value,
            'settings' => [
                'shortDescription' => $tenant->settings->shortDescription,
                'longDescription' => $tenant->settings->longDescription,
                'history' => $tenant->settings->history,
                'contactEmail' => $tenant->settings->contactEmail->value(),
                'mapCenterLat' => $tenant->settings->mapCenterLat,
                'mapCenterLng' => $tenant->settings->mapCenterLng,
                'mapZoom' => $tenant->settings->mapZoom,
                'commentModeration' => $tenant->settings->commentModeration,
                'seoTitle' => $tenant->settings->seoTitle,
                'seoDescription' => $tenant->settings->seoDescription,
                'ownerName' => $tenant->settings->ownerName,
                'logoPath' => $tenant->settings->logoPath,
                'faviconPath' => $tenant->settings->faviconPath,
                'coverPath' => $tenant->settings->coverPath,
                'secondaryCoverPath' => $tenant->settings->secondaryCoverPath,
                'featuredPlaceIds' => $tenant->settings->featuredPlaceIds,
                'defaultLocale' => $tenant->settings->defaultLocale,
                'enabledLocales' => $tenant->settings->enabledLocales,
            ],
        ];
    }

    /** @return array{user: array<string, mixed>|null} */
    private function sharedAuth(Request $request): array
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return ['user' => null];
        }

        $tenant = $this->tenantContext->current();
        $tenantRole = $tenant instanceof Tenant
            ? $this->memberships->roleFor($tenant->id, UserId::fromString($user->id))?->value
            : null;

        return [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatarPath' => $user->avatar_path,
                'isSuperAdmin' => $user->is_super_admin,
                'tenantRole' => $tenantRole,
            ],
        ];
    }

    private function stringConfig(string $key, string $default): string
    {
        $value = config($key, $default);

        return is_string($value) ? $value : $default;
    }

    /** @return array{id: string, title: string, severity: string}|null */
    private function sharedPinnedAnnouncement(): ?array
    {
        $tenant = $this->tenantContext->current();
        if (! $tenant instanceof Tenant) {
            return null;
        }

        $row = DB::table('announcements')
            ->where('tenant_id', $tenant->id->value())
            ->where('is_published', true)
            ->where('is_pinned', true)
            ->where(static function ($q): void {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('created_at')
            ->first(['id', 'title', 'severity']);

        if ($row === null) {
            return null;
        }

        return [
            'id' => is_string($row->id ?? null) ? $row->id : '',
            'title' => is_string($row->title ?? null) ? $row->title : '',
            'severity' => is_string($row->severity ?? null) ? $row->severity : 'info',
        ];
    }
}
