<?php

declare(strict_types=1);

use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Media\Application\AttachMediaToPlace;
use CeliaCity\Media\Application\DeleteMediaAsset;
use CeliaCity\Media\Application\RegisterMediaAsset;
use CeliaCity\Media\Application\RegisterMediaAssetInput;
use CeliaCity\Media\Application\ReorderPlaceMedia;
use CeliaCity\Media\Domain\Exception\MediaNotFoundException;
use CeliaCity\Media\Domain\MediaAsset;
use CeliaCity\Media\Domain\MediaId;
use CeliaCity\Media\Domain\MediaKind;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Media\Domain\MediaStorage;
use CeliaCity\Media\Infrastructure\Persistence\Eloquent\MediaAssetModel;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\EmailAddress;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;
use CeliaCity\Tenancy\Domain\Tenant;
use CeliaCity\Tenancy\Domain\TenantRepository;
use CeliaCity\Tenancy\Domain\TenantSettings;
use CeliaCity\Tenancy\Domain\TenantStatus;
use CeliaCity\Tenancy\Domain\ThemeKey;
use CeliaCity\Tenancy\Infrastructure\Context\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;

function createMediaTestTenant(string $id, string $slug): Tenant
{
    $tenant = new Tenant(
        id: TenantId::fromString($id),
        slug: Slug::fromString($slug),
        customDomain: null,
        name: ucfirst($slug),
        tagline: 'Portal de '.ucfirst($slug),
        status: TenantStatus::Active,
        theme: ThemeKey::Editorial,
        settings: new TenantSettings(
            shortDescription: 'Descripción breve',
            longDescription: 'Descripción larga',
            history: 'Historia municipal',
            contactEmail: EmailAddress::fromString('info@'.$slug.'.example'),
            mapCenterLat: 37.3478,
            mapCenterLng: -3.1825,
            mapZoom: 15,
            commentModeration: true,
        ),
    );

    app(TenantRepository::class)->save($tenant);

    return $tenant;
}

function createMediaTestPlace(Tenant $tenant, string $id, string $slug): Place
{
    $place = new Place(
        id: PlaceId::fromString($id),
        tenantId: $tenant->id,
        slug: Slug::fromString($slug),
        name: ucfirst(str_replace('-', ' ', $slug)),
        summary: 'Resumen del lugar.',
        descriptionHtml: '<p>Descripción</p>',
        coordinates: new Coordinates(37.3478, -3.1825),
        status: PlaceStatus::Published,
    );

    app(PlaceRepository::class)->save($place);

    return $place;
}

afterEach(function (): void {
    app(TenantContext::class)->clear();
});

describe('Media Eloquent persistence and tenant isolation', function (): void {
    it('round-trips media assets including filters, updates, and deletes', function (): void {
        $media = app(MediaRepository::class);
        $purullena = createMediaTestTenant('01950f4c-8d12-7b22-a3e1-4d09f34a0101', 'purullena');
        $place = createMediaTestPlace($purullena, '01950f4c-8d12-7b22-a3e1-4d09f34b0101', 'cueva-museo');

        $image = new MediaAsset(
            id: MediaId::fromString('01950f4c-8d12-7b22-a3e1-4d09f34c0101'),
            tenantId: $purullena->id,
            placeId: $place->id,
            disk: 'public',
            path: 'tenants/purullena/cueva.jpg',
            thumbnailPath: 'tenants/purullena/cueva-thumb.jpg',
            originalName: 'cueva.jpg',
            mimeType: 'image/jpeg',
            sizeBytes: 245760,
            width: 1600,
            height: 1200,
            altText: 'Interior de la cueva',
            kind: MediaKind::Image,
            sortOrder: 2,
        );
        $video = new MediaAsset(
            id: MediaId::fromString('01950f4c-8d12-7b22-a3e1-4d09f34c0102'),
            tenantId: $purullena->id,
            placeId: null,
            disk: 'public',
            path: 'tenants/purullena/drone.mp4',
            thumbnailPath: null,
            originalName: 'drone.mp4',
            mimeType: 'video/mp4',
            sizeBytes: 4194304,
            width: 1920,
            height: 1080,
            altText: 'Vista aérea',
            kind: MediaKind::Video,
            sortOrder: 1,
        );

        $media->save($image);
        $media->save($video);

        $reloaded = $media->findById($purullena->id, $image->id);
        expect($reloaded)->not->toBeNull()
            ->and($reloaded?->placeId?->equals($place->id))->toBeTrue()
            ->and($reloaded?->disk)->toBe('public')
            ->and($reloaded?->path)->toBe('tenants/purullena/cueva.jpg')
            ->and($reloaded?->thumbnailPath)->toBe('tenants/purullena/cueva-thumb.jpg')
            ->and($reloaded?->originalName)->toBe('cueva.jpg')
            ->and($reloaded?->mimeType)->toBe('image/jpeg')
            ->and($reloaded?->sizeBytes)->toBe(245760)
            ->and($reloaded?->width)->toBe(1600)
            ->and($reloaded?->height)->toBe(1200)
            ->and($reloaded?->altText)->toBe('Interior de la cueva')
            ->and($reloaded?->kind)->toBe(MediaKind::Image)
            ->and($reloaded?->sortOrder)->toBe(2);

        expect(array_map(fn (MediaAsset $a): string => $a->id->value(), $media->listForTenant($purullena->id)))
            ->toBe([$video->id->value(), $image->id->value()])
            ->and(array_map(fn (MediaAsset $a): string => $a->id->value(), $media->listForTenant($purullena->id, MediaKind::Image)))
            ->toBe([$image->id->value()])
            ->and(array_map(fn (MediaAsset $a): string => $a->id->value(), $media->listForTenant($purullena->id, MediaKind::Video)))
            ->toBe([$video->id->value()])
            ->and(array_map(fn (MediaAsset $a): string => $a->id->value(), $media->listForPlace($purullena->id, $place->id)))
            ->toBe([$image->id->value()]);

        $updated = $image->withAltText('Cueva Museo renovada')->detachFromPlace();
        $media->save($updated);

        expect($media->findById($purullena->id, $image->id)?->altText)->toBe('Cueva Museo renovada')
            ->and($media->listForPlace($purullena->id, $place->id))->toBe([]);

        $media->delete($purullena->id, $image->id);
        expect($media->findById($purullena->id, $image->id))->toBeNull();
    });

    it('applies BelongsToTenant scope and auto-fills tenant_id from TenantContext', function (): void {
        $purullena = createMediaTestTenant('01950f4c-8d12-7b22-a3e1-4d09f34a0201', 'purullena');
        $macael = createMediaTestTenant('01950f4c-8d12-7b22-a3e1-4d09f34a0202', 'macael');

        $context = app(TenantContext::class);

        $context->set($purullena);
        $purullenaRow = MediaAssetModel::query()->create([
            'id' => '01950f4c-8d12-7b22-a3e1-4d09f34c0201',
            'disk' => 'public',
            'path' => 'tenants/purullena/a.jpg',
            'original_name' => 'a.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 100,
            'alt_text' => '',
            'kind' => MediaKind::Image->value,
            'sort_order' => 0,
        ]);

        $context->set($macael);
        MediaAssetModel::query()->create([
            'id' => '01950f4c-8d12-7b22-a3e1-4d09f34c0202',
            'disk' => 'public',
            'path' => 'tenants/macael/b.jpg',
            'original_name' => 'b.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 200,
            'alt_text' => '',
            'kind' => MediaKind::Image->value,
            'sort_order' => 0,
        ]);

        $context->set($purullena);
        $scoped = MediaAssetModel::query()->get();

        expect($purullenaRow->tenant_id)->toBe($purullena->id->value())
            ->and($scoped)->toHaveCount(1)
            ->and($scoped[0]->path)->toBe('tenants/purullena/a.jpg');
    });

    it('isolates cross-tenant reads, updates, deletes, and attachments', function (): void {
        $media = app(MediaRepository::class);
        $attach = app(AttachMediaToPlace::class);

        $purullena = createMediaTestTenant('01950f4c-8d12-7b22-a3e1-4d09f34a0301', 'purullena');
        $macael = createMediaTestTenant('01950f4c-8d12-7b22-a3e1-4d09f34a0302', 'macael');

        $purullenaPlace = createMediaTestPlace($purullena, '01950f4c-8d12-7b22-a3e1-4d09f34b0301', 'plaza-purullena');
        $macaelPlace = createMediaTestPlace($macael, '01950f4c-8d12-7b22-a3e1-4d09f34b0302', 'canteras-macael');

        $macaelAsset = new MediaAsset(
            id: MediaId::fromString('01950f4c-8d12-7b22-a3e1-4d09f34c0301'),
            tenantId: $macael->id,
            placeId: $macaelPlace->id,
            disk: 'public',
            path: 'tenants/macael/canteras.jpg',
            thumbnailPath: null,
            originalName: 'canteras.jpg',
            mimeType: 'image/jpeg',
            sizeBytes: 512,
            width: 800,
            height: 600,
            altText: 'Canteras',
            kind: MediaKind::Image,
            sortOrder: 0,
        );
        $media->save($macaelAsset);

        expect($media->findById($purullena->id, $macaelAsset->id))->toBeNull()
            ->and($media->listForTenant($purullena->id))->toBe([])
            ->and($media->listForPlace($purullena->id, $macaelPlace->id))->toBe([]);

        // Cross-tenant delete must be a no-op.
        $media->delete($purullena->id, $macaelAsset->id);
        expect($media->findById($macael->id, $macaelAsset->id)?->altText)->toBe('Canteras');

        // Saving a forged asset referencing another tenant's place must fail.
        $crossPlaceAsset = new MediaAsset(
            id: MediaId::fromString('01950f4c-8d12-7b22-a3e1-4d09f34c0302'),
            tenantId: $purullena->id,
            placeId: $macaelPlace->id,
            disk: 'public',
            path: 'tenants/purullena/bad.jpg',
            thumbnailPath: null,
            originalName: 'bad.jpg',
            mimeType: 'image/jpeg',
            sizeBytes: 100,
            width: 100,
            height: 100,
            altText: '',
            kind: MediaKind::Image,
        );
        expect(fn () => $media->save($crossPlaceAsset))->toThrow(PlaceNotFoundException::class);

        // Saving with a colliding primary key under another tenant must never overwrite Macael's row.
        $forgedOverwrite = new MediaAsset(
            id: $macaelAsset->id,
            tenantId: $purullena->id,
            placeId: null,
            disk: 'public',
            path: 'tenants/purullena/hijacked.jpg',
            thumbnailPath: null,
            originalName: 'hijacked.jpg',
            mimeType: 'image/jpeg',
            sizeBytes: 100,
            width: 100,
            height: 100,
            altText: 'Hijacked',
            kind: MediaKind::Image,
        );
        expect(fn () => $media->save($forgedOverwrite))->toThrow(QueryException::class);
        expect($media->findById($macael->id, $macaelAsset->id)?->altText)->toBe('Canteras');

        // Cross-tenant attach attempts fail cleanly.
        expect(fn () => $attach->execute($purullena->id, $macaelAsset->id, $purullenaPlace->id))
            ->toThrow(MediaNotFoundException::class);
        expect(fn () => $attach->execute($macael->id, $macaelAsset->id, $purullenaPlace->id))
            ->toThrow(PlaceNotFoundException::class);
    });

    it('reorders place media via ReorderPlaceMedia and deletes files with Storage::fake', function (): void {
        Storage::fake('public');

        $purullena = createMediaTestTenant('01950f4c-8d12-7b22-a3e1-4d09f34a0401', 'purullena');
        $place = createMediaTestPlace($purullena, '01950f4c-8d12-7b22-a3e1-4d09f34b0401', 'mirador');

        $register = app(RegisterMediaAsset::class);
        $attach = app(AttachMediaToPlace::class);
        $reorder = app(ReorderPlaceMedia::class);
        $delete = app(DeleteMediaAsset::class);
        $media = app(MediaRepository::class);
        $storage = app(MediaStorage::class);

        $first = $register->execute($purullena->id, new RegisterMediaAssetInput(
            placeId: $place->id->value(),
            disk: 'public',
            path: 'tenants/purullena/first.jpg',
            thumbnailPath: 'tenants/purullena/first-thumb.jpg',
            originalName: 'first.jpg',
            mimeType: 'image/jpeg',
            sizeBytes: 300,
            width: 800,
            height: 600,
            altText: 'First',
            kind: MediaKind::Image,
            sortOrder: 0,
        ));
        $second = $register->execute($purullena->id, new RegisterMediaAssetInput(
            placeId: null,
            disk: 'public',
            path: 'tenants/purullena/second.jpg',
            thumbnailPath: null,
            originalName: 'second.jpg',
            mimeType: 'image/jpeg',
            sizeBytes: 400,
            width: 800,
            height: 600,
            altText: 'Second',
            kind: MediaKind::Image,
            sortOrder: 0,
        ));
        $second = $attach->execute($purullena->id, $second->id, $place->id, 1);

        $reordered = $reorder->execute($purullena->id, $place->id, [$second->id, $first->id]);

        expect(array_map(fn (MediaAsset $a): string => $a->id->value(), $reordered))
            ->toBe([$second->id->value(), $first->id->value()])
            ->and(array_map(fn (MediaAsset $a): string => $a->id->value(), $media->listForPlace($purullena->id, $place->id)))
            ->toBe([$second->id->value(), $first->id->value()])
            ->and(array_map(fn (MediaAsset $a): int => $a->sortOrder, $media->listForPlace($purullena->id, $place->id)))
            ->toBe([0, 1]);

        Storage::disk('public')->put($first->path, 'original-bytes');
        Storage::disk('public')->put((string) $first->thumbnailPath, 'thumb-bytes');
        Storage::disk('public')->put($second->path, 'keep-bytes');

        expect($storage->exists('public', $first->path))->toBeTrue()
            ->and($storage->exists('public', (string) $first->thumbnailPath))->toBeTrue();

        $delete->execute($purullena->id, $first->id);

        expect($media->findById($purullena->id, $first->id))->toBeNull()
            ->and($storage->exists('public', $first->path))->toBeFalse()
            ->and($storage->exists('public', (string) $first->thumbnailPath))->toBeFalse()
            ->and($storage->exists('public', $second->path))->toBeTrue();
    });
});
