<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLogger;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class TenantController extends Controller
{
    public function __construct(
        private readonly TenantRepository $tenants,
        private readonly IdGenerator $ids,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $items = array_map(
            static fn (Tenant $tenant): array => [
                'id' => $tenant->id->value(),
                'slug' => $tenant->slug->value(),
                'customDomain' => $tenant->customDomain,
                'name' => $tenant->name,
                'tagline' => $tenant->tagline,
                'status' => $tenant->status->value,
                'theme' => $tenant->theme->value,
                'defaultLocale' => $tenant->settings->defaultLocale,
                'contactEmail' => $tenant->settings->contactEmail->value(),
                'mapCenterLat' => $tenant->settings->mapCenterLat,
                'mapCenterLng' => $tenant->settings->mapCenterLng,
                'publicUrl' => self::publicTenantUrl($tenant),
            ],
            $this->tenants->all(),
        );

        return Inertia::render('SuperAdmin/Tenants/Index', [
            'tenants' => $items,
            'themes' => array_map(static fn (ThemeKey $t): string => $t->value, ThemeKey::cases()),
            'statuses' => array_map(static fn (TenantStatus $s): string => $s->value, TenantStatus::cases()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:80'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'customDomain' => ['nullable', 'string', 'max:255'],
            'theme' => ['required', Rule::enum(ThemeKey::class)],
            'contactEmail' => ['required', 'email', 'max:255'],
            'mapCenterLat' => ['required', 'numeric', 'between:-90,90'],
            'mapCenterLng' => ['required', 'numeric', 'between:-180,180'],
            'defaultLocale' => ['nullable', Rule::in(TenantSettings::SUPPORTED_LOCALES)],
        ]);

        $slug = Slug::fromString($this->str($validated['slug'] ?? null));
        if ($this->tenants->findBySlug($slug) !== null) {
            throw ValidationException::withMessages([
                'slug' => 'Ya existe un municipio con ese slug.',
            ]);
        }

        $themeRaw = $this->str($validated['theme'] ?? null);
        $defaultLocale = $this->nullableStr($validated['defaultLocale'] ?? null) ?? 'es';

        $tenant = new Tenant(
            id: TenantId::fromString($this->ids->next()),
            slug: $slug,
            customDomain: $this->nullableStr($validated['customDomain'] ?? null),
            name: $this->str($validated['name'] ?? null),
            tagline: $this->nullableStr($validated['tagline'] ?? null),
            status: TenantStatus::Active,
            theme: ThemeKey::from($themeRaw),
            settings: new TenantSettings(
                shortDescription: '',
                longDescription: '',
                history: '',
                contactEmail: EmailAddress::fromString($this->str($validated['contactEmail'] ?? null)),
                mapCenterLat: $this->num($validated['mapCenterLat'] ?? 0),
                mapCenterLng: $this->num($validated['mapCenterLng'] ?? 0),
                defaultLocale: $defaultLocale,
            ),
        );

        $this->tenants->save($tenant);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'tenant.created',
            'tenant',
            $tenant->id->value(),
            $tenant->name,
            ['theme' => $tenant->theme->value, 'status' => $tenant->status->value],
        );

        return redirect()
            ->back()
            ->with('success', 'Municipio creado correctamente.');
    }

    public function update(Request $request): RedirectResponse
    {
        $rawId = $request->route('tenantId');
        if (! is_string($rawId) || $rawId === '') {
            abort(404);
        }

        try {
            $tenantId = TenantId::fromString($rawId);
        } catch (InvalidValueObjectException) {
            abort(404);
        }

        $existing = $this->tenants->findById($tenantId);
        if ($existing === null) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'customDomain' => ['nullable', 'string', 'max:255'],
            'theme' => ['required', Rule::enum(ThemeKey::class)],
            'status' => ['required', Rule::enum(TenantStatus::class)],
        ]);

        $updated = new Tenant(
            id: $existing->id,
            slug: $existing->slug,
            customDomain: $this->nullableStr($validated['customDomain'] ?? null),
            name: $this->str($validated['name'] ?? null),
            tagline: $this->nullableStr($validated['tagline'] ?? null),
            status: TenantStatus::from($this->str($validated['status'] ?? null)),
            theme: ThemeKey::from($this->str($validated['theme'] ?? null)),
            settings: $existing->settings,
        );

        $this->tenants->save($updated);
        $actor = $request->user();
        $this->audit->record(
            $updated->id,
            $actor instanceof User ? $actor : null,
            'tenant.updated',
            'tenant',
            $updated->id->value(),
            $updated->name,
            ['theme' => $updated->theme->value, 'status' => $updated->status->value],
        );

        return redirect()
            ->back()
            ->with('success', 'Municipio actualizado correctamente.');
    }

    private static function publicTenantUrl(Tenant $tenant): string
    {
        $mode = config('tenancy.mode', 'path');
        if ($mode === 'single') {
            return url('/');
        }
        if ($mode === 'subdomain') {
            $base = config('tenancy.base_domain', 'celiacity.localhost');
            $domain = is_string($base) ? $base : 'celiacity.localhost';

            return sprintf('http://%s.%s', $tenant->slug->value(), $domain);
        }

        $prefix = config('tenancy.path_prefix', 't');
        $prefixStr = is_string($prefix) ? trim($prefix, '/') : 't';

        return url(sprintf('/%s/%s', $prefixStr, $tenant->slug->value()));
    }

    private function str(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    private function nullableStr(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function num(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }
}
