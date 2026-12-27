<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Presenters\CatalogPresenter;
use App\Models\User;
use App\Support\AuditLogger;
use CeliaCity\Catalog\Application\ListPlaces;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\ThemeKey;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class AdminSettingsController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly TenantRepository $tenants,
        private readonly ListPlaces $listPlaces,
        private readonly CatalogPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {}

    public function edit(): Response
    {
        $tenant = $this->tenantContext->require();

        $places = array_map(
            fn (Place $place): array => $this->presenter->placeSummary($place),
            $this->listPlaces->execute($tenant->id),
        );

        return Inertia::render('Admin/Settings/Edit', [
            'tenant' => [
                'id' => $tenant->id->value(),
                'slug' => $tenant->slug->value(),
                'name' => $tenant->name,
                'tagline' => $tenant->tagline,
                'theme' => $tenant->theme->value,
                'settings' => $tenant->settings->toArray(),
            ],
            'themes' => array_map(
                static fn (ThemeKey $theme): string => $theme->value,
                ThemeKey::cases(),
            ),
            'places' => $places,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'theme' => ['required', Rule::enum(ThemeKey::class)],
            'shortDescription' => ['nullable', 'string', 'max:500'],
            'longDescription' => ['nullable', 'string', 'max:20000'],
            'history' => ['nullable', 'string', 'max:20000'],
            'contactEmail' => ['required', 'email', 'max:255'],
            'mapCenterLat' => ['required', 'numeric', 'between:-90,90'],
            'mapCenterLng' => ['required', 'numeric', 'between:-180,180'],
            'mapZoom' => ['required', 'integer', 'between:1,20'],
            'commentModeration' => ['required', 'boolean'],
            'seoTitle' => ['nullable', 'string', 'max:255'],
            'seoDescription' => ['nullable', 'string', 'max:500'],
            'ownerName' => ['nullable', 'string', 'max:180'],
            'featuredPlaceIds' => ['nullable', 'array'],
            'featuredPlaceIds.*' => ['required', 'uuid'],
            'defaultLocale' => ['nullable', Rule::in(TenantSettings::SUPPORTED_LOCALES)],
            'enabledLocales' => ['nullable', 'array', 'min:1'],
            'enabledLocales.*' => ['required', Rule::in(TenantSettings::SUPPORTED_LOCALES)],
        ]);

        $featuredPlaceIds = $this->validateFeaturedPlaceIds(
            $tenant,
            $validated['featuredPlaceIds'] ?? [],
        );

        $themeRaw = is_string($validated['theme'] ?? null) ? $validated['theme'] : $tenant->theme->value;
        $contactEmailRaw = is_string($validated['contactEmail'] ?? null) ? $validated['contactEmail'] : '';

        $settings = new TenantSettings(
            shortDescription: $this->stringValue($validated['shortDescription'] ?? null),
            longDescription: $this->stringValue($validated['longDescription'] ?? null),
            history: $this->stringValue($validated['history'] ?? null),
            contactEmail: EmailAddress::fromString($contactEmailRaw),
            mapCenterLat: $this->floatValue($validated['mapCenterLat'] ?? null),
            mapCenterLng: $this->floatValue($validated['mapCenterLng'] ?? null),
            mapZoom: $this->intValue($validated['mapZoom'] ?? 15),
            commentModeration: $request->boolean('commentModeration'),
            seoTitle: $this->nullableStringValue($validated['seoTitle'] ?? null),
            seoDescription: $this->nullableStringValue($validated['seoDescription'] ?? null),
            ownerName: $this->nullableStringValue($validated['ownerName'] ?? null),
            logoPath: $tenant->settings->logoPath,
            faviconPath: $tenant->settings->faviconPath,
            coverPath: $tenant->settings->coverPath,
            secondaryCoverPath: $tenant->settings->secondaryCoverPath,
            featuredPlaceIds: $featuredPlaceIds,
            defaultLocale: $this->nullableStringValue($validated['defaultLocale'] ?? null) ?? $tenant->settings->defaultLocale,
            enabledLocales: $this->extractStringList($validated['enabledLocales'] ?? null, $tenant->settings->enabledLocales),
        );

        $updated = new Tenant(
            id: $tenant->id,
            slug: $tenant->slug,
            customDomain: $tenant->customDomain,
            name: $this->stringValue($validated['name'] ?? null),
            tagline: $this->nullableStringValue($validated['tagline'] ?? null),
            status: $tenant->status,
            theme: ThemeKey::from($themeRaw),
            settings: $settings,
        );

        $this->tenants->save($updated);
        $this->tenantContext->set($updated);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'settings.updated',
            'settings',
            $tenant->id->value(),
            $updated->name,
            [
                'theme' => $updated->theme->value,
                'defaultLocale' => $updated->settings->defaultLocale,
                'enabledLocales' => $updated->settings->enabledLocales,
            ],
        );

        return redirect()
            ->back()
            ->with('success', 'Ajustes actualizados correctamente.');
    }

    /**
     * @return list<string>
     */
    private function validateFeaturedPlaceIds(Tenant $tenant, mixed $rawIds): array
    {
        if (! is_array($rawIds) || $rawIds === []) {
            return [];
        }

        $tenantPlaceIds = array_fill_keys(
            array_map(
                static fn (Place $place): string => $place->id->value(),
                $this->listPlaces->execute($tenant->id),
            ),
            true,
        );

        /** @var list<string> $result */
        $result = [];
        /** @var array<string, true> $seen */
        $seen = [];

        foreach ($rawIds as $placeId) {
            if (! is_string($placeId)) {
                continue;
            }

            if (! isset($tenantPlaceIds[$placeId])) {
                throw ValidationException::withMessages([
                    'featuredPlaceIds' => 'Uno o más lugares destacados no pertenecen a esta ciudad.',
                ]);
            }

            if (! isset($seen[$placeId])) {
                $seen[$placeId] = true;
                $result[] = $placeId;
            }
        }

        return $result;
    }

    private function stringValue(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }

    private function nullableStringValue(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function floatValue(mixed $value): float
    {
        return is_numeric($value) ? (float) $value : 0.0;
    }

    private function intValue(mixed $value): int
    {
        return is_numeric($value) ? (int) $value : 15;
    }

    /**
     * @param  list<string>  $fallback
     * @return list<string>
     */
    private function extractStringList(mixed $value, array $fallback): array
    {
        if (! is_array($value) || $value === []) {
            return $fallback;
        }

        $result = [];
        foreach ($value as $item) {
            if (is_string($item)) {
                $result[] = $item;
            }
        }

        return $result === [] ? $fallback : $result;
    }
}
