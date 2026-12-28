<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Presenters\CatalogPresenter;
use App\Models\User;
use App\Support\AuditLogger;
use CeliaCity\Catalog\Application\ListPlaces;
use CeliaCity\Catalog\Domain\Itinerary;
use CeliaCity\Catalog\Domain\ItineraryDifficulty;
use CeliaCity\Catalog\Domain\ItineraryId;
use CeliaCity\Catalog\Domain\ItineraryRepository;
use CeliaCity\Catalog\Domain\ItineraryTranslation;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

final class AdminItineraryController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly IdGenerator $ids,
        private readonly ItineraryRepository $itineraries,
        private readonly ListPlaces $listPlaces,
        private readonly CatalogPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $tenant = $this->tenantContext->require();
        $items = $this->itineraries->listForTenant($tenant->id);
        $places = $this->listPlaces->execute($tenant->id);

        return Inertia::render('Admin/Itineraries/Index', [
            'itineraries' => array_map(
                static fn (Itinerary $itinerary): array => [
                    'id' => $itinerary->id->value(),
                    'slug' => $itinerary->slug->value(),
                    'name' => $itinerary->name,
                    'summary' => $itinerary->summary,
                    'difficulty' => $itinerary->difficulty->value,
                    'durationMinutes' => $itinerary->durationMinutes,
                    'distanceKm' => $itinerary->distanceKm,
                    'isPublished' => $itinerary->isPublished,
                    'sortOrder' => $itinerary->sortOrder,
                    'placeIds' => array_map(
                        static fn (PlaceId $placeId): string => $placeId->value(),
                        $itinerary->placeIds,
                    ),
                    'translations' => array_map(
                        static fn (ItineraryTranslation $tr): array => [
                            'name' => $tr->name,
                            'summary' => $tr->summary,
                        ],
                        $itinerary->translations,
                    ),
                ],
                $items,
            ),
            'places' => array_map(
                fn (Place $place): array => $this->presenter->placeSummary($place),
                $places,
            ),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $itinerary = $this->buildItinerary(
            ItineraryId::fromString($this->ids->next()),
            $tenant->id,
            $request,
        );

        $this->itineraries->save($itinerary);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'itinerary.created',
            'itinerary',
            $itinerary->id->value(),
            $itinerary->name,
        );

        return redirect()
            ->back()
            ->with('success', 'Ruta creada correctamente.');
    }

    public function update(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $id = $this->parseItineraryId($request, 'itineraryId');

        if ($this->itineraries->findById($tenant->id, $id) === null) {
            abort(404);
        }

        $itinerary = $this->buildItinerary($id, $tenant->id, $request);
        $this->itineraries->save($itinerary);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'itinerary.updated',
            'itinerary',
            $itinerary->id->value(),
            $itinerary->name,
        );

        return redirect()
            ->back()
            ->with('success', 'Ruta actualizada correctamente.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $id = $this->parseItineraryId($request, 'itineraryId');

        $existing = $this->itineraries->findById($tenant->id, $id);
        $this->itineraries->delete($tenant->id, $id);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'itinerary.deleted',
            'itinerary',
            $id->value(),
            $existing->name ?? $id->value(),
        );

        return redirect()
            ->back()
            ->with('success', 'Ruta eliminada correctamente.');
    }

    private function buildItinerary(
        ItineraryId $id,
        TenantId $tenantId,
        Request $request,
    ): Itinerary {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'slug' => ['nullable', 'string', 'max:160'],
            'summary' => ['required', 'string', 'max:320'],
            'difficulty' => ['required', Rule::enum(ItineraryDifficulty::class)],
            'durationMinutes' => ['required', 'integer', 'between:1,1440'],
            'distanceKm' => ['required', 'numeric', 'between:0,500'],
            'isPublished' => ['nullable', 'boolean'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
            'placeIds' => ['nullable', 'array'],
            'placeIds.*' => ['required', 'uuid'],
            'translations' => ['nullable', 'array'],
            'translations.*.name' => ['nullable', 'string', 'max:180', 'required_with:translations.*.summary'],
            'translations.*.summary' => ['nullable', 'string', 'max:320', 'required_with:translations.*.name'],
        ]);

        $name = is_string($validated['name'] ?? null) ? $validated['name'] : '';
        $slugRaw = is_string($validated['slug'] ?? null) ? trim($validated['slug']) : '';
        $slug = $slugRaw !== '' ? Slug::fromString($slugRaw) : Slug::fromText($name);
        $difficultyRaw = is_string($validated['difficulty'] ?? null) ? $validated['difficulty'] : ItineraryDifficulty::Easy->value;

        /** @var list<PlaceId> $placeIds */
        $placeIds = [];
        $rawPlaceIds = $validated['placeIds'] ?? [];
        if (is_array($rawPlaceIds)) {
            foreach ($rawPlaceIds as $rawId) {
                if (is_string($rawId)) {
                    $placeIds[] = PlaceId::fromString($rawId);
                }
            }
        }

        return new Itinerary(
            id: $id,
            tenantId: $tenantId,
            slug: $slug,
            name: $name,
            summary: is_string($validated['summary'] ?? null) ? $validated['summary'] : '',
            difficulty: ItineraryDifficulty::from($difficultyRaw),
            durationMinutes: is_numeric($validated['durationMinutes'] ?? null) ? (int) $validated['durationMinutes'] : 60,
            distanceKm: is_numeric($validated['distanceKm'] ?? null) ? (float) $validated['distanceKm'] : 1.0,
            isPublished: $request->boolean('isPublished', true),
            sortOrder: is_numeric($validated['sortOrder'] ?? null) ? (int) $validated['sortOrder'] : 0,
            placeIds: $placeIds,
            translations: $this->extractTranslations($validated['translations'] ?? null),
        );
    }

    private function parseItineraryId(Request $request, string $name): ItineraryId
    {
        $raw = $request->route($name);

        if (! is_string($raw) || $raw === '') {
            abort(404);
        }

        try {
            return ItineraryId::fromString($raw);
        } catch (InvalidValueObjectException) {
            abort(404);
        }
    }

    /**
     * @return array<string, ItineraryTranslation>
     */
    private function extractTranslations(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $result = [];
        foreach ($raw as $locale => $entry) {
            if (! is_string($locale) || ! in_array($locale, TenantSettings::SUPPORTED_LOCALES, true) || ! is_array($entry)) {
                continue;
            }
            $name = is_string($entry['name'] ?? null) ? trim($entry['name']) : '';
            $summary = is_string($entry['summary'] ?? null) ? trim($entry['summary']) : '';
            if ($name === '' && $summary === '') {
                continue;
            }
            $result[$locale] = new ItineraryTranslation($locale, $name, $summary);
        }

        return $result;
    }
}
