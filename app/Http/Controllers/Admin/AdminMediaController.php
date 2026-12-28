<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Presenters\CatalogPresenter;
use App\Models\User;
use App\Support\AuditLogger;
use CeliaCity\Catalog\Application\ListPlaces;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Media\Application\AttachMediaToPlace;
use CeliaCity\Media\Application\DeleteMediaAsset;
use CeliaCity\Media\Application\ReorderPlaceMedia;
use CeliaCity\Media\Domain\MediaAsset;
use CeliaCity\Media\Domain\MediaId;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Media\Infrastructure\Jobs\ProcessUploadedImageJob;
use CeliaCity\Media\Infrastructure\Upload\SecureImageUploader;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

final class AdminMediaController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly MediaRepository $media,
        private readonly ListPlaces $listPlaces,
        private readonly SecureImageUploader $uploader,
        private readonly AttachMediaToPlace $attachMedia,
        private readonly ReorderPlaceMedia $reorderMedia,
        private readonly DeleteMediaAsset $deleteMedia,
        private readonly CatalogPresenter $presenter,
        private readonly AuditLogger $audit,
    ) {}

    public function index(): Response
    {
        $tenant = $this->tenantContext->require();

        $mediaAssets = array_map(
            fn (MediaAsset $asset): array => $this->presenter->mediaAsset($asset),
            $this->media->listForTenant($tenant->id),
        );

        $places = array_map(
            fn (Place $place): array => $this->presenter->placeSummary($place),
            $this->listPlaces->execute($tenant->id),
        );

        return Inertia::render('Admin/Media/Index', [
            'mediaAssets' => $mediaAssets,
            'places' => $places,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();

        $validated = $request->validate([
            'image' => ['required', 'file'],
            'altText' => ['required', 'string', 'max:255'],
            'placeId' => ['nullable', 'uuid'],
        ]);

        $file = $request->file('image');

        if (! $file instanceof UploadedFile) {
            abort(422, 'Archivo de imagen inválido.');
        }

        $altText = is_string($validated['altText'] ?? null) ? $validated['altText'] : '';
        $placeIdRaw = $validated['placeId'] ?? null;
        $placeId = is_string($placeIdRaw) && $placeIdRaw !== ''
            ? PlaceId::fromString($placeIdRaw)
            : null;

        $asset = $this->uploader->upload($file, $tenant->id, $altText, $placeId);

        ProcessUploadedImageJob::dispatch($tenant->id->value(), $asset->id->value());
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'media.uploaded',
            'media',
            $asset->id->value(),
            $asset->altText,
        );

        return redirect()
            ->back()
            ->with('success', 'Imagen subida correctamente.');
    }

    public function attach(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $mediaId = $this->parseMediaId($request, 'mediaId');

        $validated = $request->validate([
            'placeId' => ['required', 'uuid'],
            'sortOrder' => ['nullable', 'integer', 'min:0'],
        ]);

        $placeIdRaw = is_string($validated['placeId'] ?? null) ? $validated['placeId'] : '';
        $placeId = PlaceId::fromString($placeIdRaw);
        $sortOrder = is_numeric($validated['sortOrder'] ?? null) ? (int) $validated['sortOrder'] : 0;

        $this->attachMedia->execute($tenant->id, $mediaId, $placeId, $sortOrder);

        return redirect()
            ->back()
            ->with('success', 'Imagen asociada al lugar correctamente.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();

        $validated = $request->validate([
            'placeId' => ['required', 'uuid'],
            'mediaIds' => ['required', 'array', 'min:1'],
            'mediaIds.*' => ['required', 'uuid'],
        ]);

        $placeIdRaw = is_string($validated['placeId'] ?? null) ? $validated['placeId'] : '';
        $placeId = PlaceId::fromString($placeIdRaw);

        /** @var list<MediaId> $mediaIds */
        $mediaIds = [];
        $rawMediaIds = $validated['mediaIds'] ?? [];

        if (is_array($rawMediaIds)) {
            foreach ($rawMediaIds as $id) {
                if (is_string($id)) {
                    $mediaIds[] = MediaId::fromString($id);
                }
            }
        }

        $this->reorderMedia->execute($tenant->id, $placeId, $mediaIds);

        return redirect()
            ->back()
            ->with('success', 'Orden de imágenes actualizado correctamente.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->require();
        $mediaId = $this->parseMediaId($request, 'mediaId');

        $this->deleteMedia->execute($tenant->id, $mediaId);
        $actor = $request->user();
        $this->audit->record(
            $tenant->id,
            $actor instanceof User ? $actor : null,
            'media.deleted',
            'media',
            $mediaId->value(),
            $mediaId->value(),
        );

        return redirect()
            ->back()
            ->with('success', 'Recurso eliminado correctamente.');
    }

    private function parseMediaId(Request $request, string $name): MediaId
    {
        $raw = $request->route($name);

        if (! is_string($raw) || $raw === '') {
            abort(404);
        }

        try {
            return MediaId::fromString($raw);
        } catch (InvalidValueObjectException) {
            abort(404);
        }
    }
}
