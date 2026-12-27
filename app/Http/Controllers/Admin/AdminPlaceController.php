<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Presenters\CatalogPresenter;
use App\Models\User;
use App\Support\AuditLogger;
use CeliaCity\Catalog\Application\ChangePlaceStatus;
use CeliaCity\Catalog\Application\CreatePlace;
use CeliaCity\Catalog\Application\DeletePlace;
use CeliaCity\Catalog\Application\ListCategories;
use CeliaCity\Catalog\Application\ListPlaces;
use CeliaCity\Catalog\Application\PlaceInput;
use CeliaCity\Catalog\Application\UpdatePlace;
use CeliaCity\Catalog\Domain\Category;
use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Media\Domain\MediaAsset;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class AdminPlaceController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly ListPlaces $listPlaces,
        private readonly ListCategories $listCategories,
        private readonly PlaceRepository $places,
        private readonly MediaRepository $media,
        private readonly CreatePlace $createPlace,
        private readonly UpdatePlace $updatePlace,
        private readonly ChangePlaceStatus $changePlaceStatus,
        private readonly DeletePlace $deletePlace,
        private readonly CatalogPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $tenant = $this->tenantContext->require();
        $coverUrls = $this->presenter->coverUrlsByPlace($this->media->listForTenant($tenant->id));

        $places = array_map(
            fn (Place $place): array => $this->presenter->placeSummary(
                $place,
                $coverUrls[$place->id->value()] ?? null,
            ),
            $this->listPlaces->execute($tenant->id),
        );

        $categories = array_map(
            fn (Category $category): array => $this->presenter->category($category),
            $this->listCategories->execute($tenant->id),
        );

        return Inertia::render('Admin/Places/Index', [
            'places' => $places,
            'categories' => $categories,
        ]);
    }

    public function create(): Response
    {
        $tenant = $this->tenantContext->require();

        $categories = array_map(
            fn (Category $category): array => $this->presenter->category($category),
            $this->listCategories->execute($tenant->id),
        );

        return Inertia::render('Admin/Places/Form', [
            'place' => null,
            'categories' => $categories,
            'mediaAssets' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $input = $this->validatePlaceInput($request);

        $created = $this->createPlace->execute($tenant->id, $input);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'place.created',
            'place',
            $created->id->value(),
            $created->name,
            ['locales' => array_keys($input->translations)],
        );

        return redirect()
            ->route('admin.places.index')
            ->with('success', 'Lugar creado correctamente.');
    }

    public function edit(Request $request): Response
    {
        $tenant = $this->tenantContext->require();
        $placeId = $this->parsePlaceId($request, 'placeId');

        $place = $this->places->findById($tenant->id, $placeId);

        if ($place === null) {
            throw PlaceNotFoundException::forId($placeId);
        }

        $allCategories = $this->listCategories->execute($tenant->id);
        $categoryLookup = array_fill_keys(
            array_map(static fn (CategoryId $id): string => $id->value(), $place->categoryIds),
            true,
        );

        $placeCategories = array_values(array_map(
            fn (Category $category): array => $this->presenter->category($category),
            array_filter(
                $allCategories,
                static fn (Category $category): bool => isset($categoryLookup[$category->id->value()]),
            ),
        ));

        $categories = array_map(
            fn (Category $category): array => $this->presenter->category($category),
            $allCategories,
        );

        $mediaAssets = array_map(
            fn (MediaAsset $asset): array => $this->presenter->mediaAsset($asset),
            $this->media->listForPlace($tenant->id, $place->id),
        );

        return Inertia::render('Admin/Places/Form', [
            'place' => [
                ...$this->presenter->placeDetail($place, $mediaAssets, $placeCategories),
                'translations' => $this->presenter->placeTranslations($place),
            ],
            'categories' => $categories,
            'mediaAssets' => $mediaAssets,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $placeId = $this->parsePlaceId($request, 'placeId');
        $input = $this->validatePlaceInput($request);

        $updated = $this->updatePlace->execute($tenant->id, $placeId, $input);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'place.updated',
            'place',
            $updated->id->value(),
            $updated->name,
            ['locales' => array_keys($input->translations)],
        );

        return redirect()
            ->back()
            ->with('success', 'Lugar actualizado correctamente.');
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $placeId = $this->parsePlaceId($request, 'placeId');

        $validated = $request->validate([
            'status' => ['required', Rule::enum(PlaceStatus::class)],
        ]);

        $statusValue = is_string($validated['status'] ?? null) ? $validated['status'] : '';
        $status = PlaceStatus::from($statusValue);

        $changed = $this->changePlaceStatus->execute($tenant->id, $placeId, $status);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'place.status_changed',
            'place',
            $changed->id->value(),
            $changed->name,
            ['status' => $changed->status->value],
        );

        return redirect()
            ->back()
            ->with('success', 'Estado del lugar actualizado correctamente.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $placeId = $this->parsePlaceId($request, 'placeId');

        $existing = $this->places->findById($tenant->id, $placeId);
        $this->deletePlace->execute($tenant->id, $placeId);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'place.deleted',
            'place',
            $placeId->value(),
            $existing->name ?? $placeId->value(),
        );

        return redirect()
            ->route('admin.places.index')
            ->with('success', 'Lugar eliminado correctamente.');
    }

    private function validatePlaceInput(Request $request): PlaceInput
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:180'],
            'summary' => ['required', 'string', 'max:320'],
            'descriptionHtml' => ['nullable', 'string', 'max:50000'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'phone' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'url:http,https', 'max:512'],
            'openingHours' => ['nullable', 'string', 'max:255'],
            'admissionInfo' => ['nullable', 'string', 'max:160'],
            'wheelchairAccessible' => ['nullable', 'boolean'],
            'hasParking' => ['nullable', 'boolean'],
            'hasAudioGuide' => ['nullable', 'boolean'],
            'isFeatured' => ['nullable', 'boolean'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
            'categoryIds' => ['nullable', 'array'],
            'categoryIds.*' => ['required', 'uuid'],
            'translations' => ['nullable', 'array'],
            'translations.*.name' => ['nullable', 'string', 'max:180', 'required_with:translations.*.summary'],
            'translations.*.summary' => ['nullable', 'string', 'max:320', 'required_with:translations.*.name'],
            'translations.*.descriptionHtml' => ['nullable', 'string', 'max:50000'],
        ]);

        /** @var list<string> $categoryIds */
        $categoryIds = [];
        $rawCategoryIds = $validated['categoryIds'] ?? [];

        if (is_array($rawCategoryIds)) {
            foreach ($rawCategoryIds as $categoryId) {
                if (is_string($categoryId)) {
                    $categoryIds[] = $categoryId;
                }
            }
        }

        return new PlaceInput(
            name: $this->stringValue($validated['name'] ?? null),
            slug: $this->nullableStringValue($validated['slug'] ?? null),
            summary: $this->stringValue($validated['summary'] ?? null),
            descriptionHtml: $this->stringValue($validated['descriptionHtml'] ?? null),
            latitude: $this->floatValue($validated['latitude'] ?? null),
            longitude: $this->floatValue($validated['longitude'] ?? null),
            phone: $this->nullableStringValue($validated['phone'] ?? null),
            address: $this->nullableStringValue($validated['address'] ?? null),
            website: $this->nullableStringValue($validated['website'] ?? null),
            isFeatured: $request->boolean('isFeatured'),
            sortOrder: $this->intValue($validated['sortOrder'] ?? 0),
            categoryIds: $categoryIds,
            translations: $this->extractPlaceTranslations($validated['translations'] ?? null),
            openingHours: $this->nullableStringValue($validated['openingHours'] ?? null),
            admissionInfo: $this->nullableStringValue($validated['admissionInfo'] ?? null),
            wheelchairAccessible: $request->boolean('wheelchairAccessible'),
            hasParking: $request->boolean('hasParking'),
            hasAudioGuide: $request->boolean('hasAudioGuide'),
        );
    }

    private function parsePlaceId(Request $request, string $name): PlaceId
    {
        $raw = $request->route($name);

        if (! is_string($raw) || $raw === '') {
            abort(404);
        }

        try {
            return PlaceId::fromString($raw);
        } catch (InvalidValueObjectException) {
            abort(404);
        }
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
        return is_numeric($value) ? (int) $value : 0;
    }

    /**
     * @return array<string, array{name: string, summary: string, descriptionHtml: string}>
     */
    private function extractPlaceTranslations(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $result = [];
        foreach ($raw as $locale => $entry) {
            if (! is_string($locale) || ! in_array($locale, TenantSettings::SUPPORTED_LOCALES, true) || ! is_array($entry)) {
                continue;
            }

            $name = $this->stringValue($entry['name'] ?? null);
            $summary = $this->stringValue($entry['summary'] ?? null);
            $descriptionHtml = $this->stringValue($entry['descriptionHtml'] ?? null);

            if (trim($name) === '' && trim($summary) === '') {
                continue;
            }

            $result[$locale] = [
                'name' => $name,
                'summary' => $summary,
                'descriptionHtml' => $descriptionHtml,
            ];
        }

        return $result;
    }
}
