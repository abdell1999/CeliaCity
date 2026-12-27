<?php

declare(strict_types=1);

use CeliaCity\Catalog\Domain\CategoryId;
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
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Application\TransactionManager;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

function makeMediaTenantId(string $suffix = '0001'): TenantId
{
    return TenantId::fromString('01950f4c-8d12-7b22-a3e1-1d09f34a'.$suffix);
}

function makeMediaPlace(TenantId $tenantId, string $id = '01950f4c-8d12-7b22-a3e1-2d09f34a0001', string $slug = 'cueva-museo'): Place
{
    return new Place(
        id: PlaceId::fromString($id),
        tenantId: $tenantId,
        slug: Slug::fromString($slug),
        name: 'Cueva Museo',
        summary: 'Patrimonio troglodita.',
        descriptionHtml: '<p>Descripción</p>',
        coordinates: new Coordinates(37.3478, -3.1825),
        status: PlaceStatus::Published,
    );
}

function makeMediaAsset(
    ?MediaId $id = null,
    ?TenantId $tenantId = null,
    ?PlaceId $placeId = null,
    string $disk = 'public',
    string $path = 'tenants/purullena/places/photo.jpg',
    ?string $thumbnailPath = 'tenants/purullena/places/photo-thumb.jpg',
    string $originalName = 'photo.jpg',
    string $mimeType = 'image/jpeg',
    int $sizeBytes = 1024,
    ?int $width = 800,
    ?int $height = 600,
    string $altText = 'Vista de la cueva',
    MediaKind $kind = MediaKind::Image,
    int $sortOrder = 0,
): MediaAsset {
    return new MediaAsset(
        id: $id ?? MediaId::fromString('01950f4c-8d12-7b22-a3e1-3d09f34a0001'),
        tenantId: $tenantId ?? makeMediaTenantId(),
        placeId: $placeId,
        disk: $disk,
        path: $path,
        thumbnailPath: $thumbnailPath,
        originalName: $originalName,
        mimeType: $mimeType,
        sizeBytes: $sizeBytes,
        width: $width,
        height: $height,
        altText: $altText,
        kind: $kind,
        sortOrder: $sortOrder,
    );
}

/**
 * @param  list<MediaAsset>  $initial
 */
function inMemoryMediaRepository(array $initial = []): MediaRepository
{
    return new class($initial) implements MediaRepository
    {
        /** @var array<string, MediaAsset> */
        private array $items = [];

        /** @param list<MediaAsset> $initial */
        public function __construct(array $initial)
        {
            foreach ($initial as $asset) {
                $this->items[$asset->id->value()] = $asset;
            }
        }

        public function findById(TenantId $tenantId, MediaId $id): ?MediaAsset
        {
            $asset = $this->items[$id->value()] ?? null;

            return $asset !== null && $asset->tenantId->equals($tenantId) ? $asset : null;
        }

        public function listForTenant(TenantId $tenantId, ?MediaKind $kind = null): array
        {
            $assets = array_values(array_filter(
                $this->items,
                static fn (MediaAsset $asset): bool => $asset->tenantId->equals($tenantId)
                    && ($kind === null || $asset->kind === $kind),
            ));

            usort($assets, static fn (MediaAsset $a, MediaAsset $b): int => $a->sortOrder <=> $b->sortOrder ?: strcmp($a->id->value(), $b->id->value()));

            return $assets;
        }

        public function listForPlace(TenantId $tenantId, PlaceId $placeId): array
        {
            $assets = array_values(array_filter(
                $this->items,
                static fn (MediaAsset $asset): bool => $asset->tenantId->equals($tenantId)
                    && $asset->placeId !== null
                    && $asset->placeId->equals($placeId),
            ));

            usort($assets, static fn (MediaAsset $a, MediaAsset $b): int => $a->sortOrder <=> $b->sortOrder ?: strcmp($a->id->value(), $b->id->value()));

            return $assets;
        }

        public function save(MediaAsset $asset): void
        {
            $this->items[$asset->id->value()] = $asset;
        }

        public function delete(TenantId $tenantId, MediaId $id): void
        {
            $existing = $this->items[$id->value()] ?? null;

            if ($existing !== null && $existing->tenantId->equals($tenantId)) {
                unset($this->items[$id->value()]);
            }
        }
    };
}

/**
 * @param  list<Place>  $initial
 */
function inMemoryPlaceRepositoryForMedia(array $initial = []): PlaceRepository
{
    return new class($initial) implements PlaceRepository
    {
        /** @var array<string, Place> */
        private array $items = [];

        /** @param list<Place> $initial */
        public function __construct(array $initial)
        {
            foreach ($initial as $place) {
                $this->items[$place->id->value()] = $place;
            }
        }

        public function findById(TenantId $tenantId, PlaceId $id): ?Place
        {
            $place = $this->items[$id->value()] ?? null;

            return $place !== null && $place->tenantId->equals($tenantId) ? $place : null;
        }

        public function findPublishedBySlug(TenantId $tenantId, Slug $slug): ?Place
        {
            return null;
        }

        public function findBySlug(TenantId $tenantId, Slug $slug): ?Place
        {
            return null;
        }

        public function listForTenant(
            TenantId $tenantId,
            ?PlaceStatus $status = null,
            ?CategoryId $categoryId = null,
            ?bool $featuredOnly = null,
        ): array {
            return [];
        }

        public function save(Place $place): void
        {
            $this->items[$place->id->value()] = $place;
        }

        public function delete(TenantId $tenantId, PlaceId $id): void
        {
            unset($this->items[$id->value()]);
        }
    };
}

function fakeMediaStorage(): object
{
    return new class implements MediaStorage
    {
        /** @var list<array{disk: string, path: string}> */
        public array $deleted = [];

        public function delete(string $disk, string $path): void
        {
            $this->deleted[] = ['disk' => $disk, 'path' => $path];
        }

        public function exists(string $disk, string $path): bool
        {
            return false;
        }
    };
}

function passthroughTransactionManager(): TransactionManager
{
    return new class implements TransactionManager
    {
        public int $calls = 0;

        public function run(callable $operation): mixed
        {
            $this->calls++;

            return $operation();
        }
    };
}

function sequenceIdGenerator(string ...$ids): IdGenerator
{
    return new class($ids) implements IdGenerator
    {
        private int $index = 0;

        /** @param list<string> $ids */
        public function __construct(private array $ids) {}

        public function next(): string
        {
            return $this->ids[$this->index++];
        }
    };
}

describe('MediaAsset domain invariants', function (): void {
    it('rejects empty path', function (): void {
        expect(fn () => makeMediaAsset(path: ''))
            ->toThrow(InvalidValueObjectException::class);

        expect(fn () => makeMediaAsset(path: '   '))
            ->toThrow(InvalidValueObjectException::class);
    });

    it('rejects path traversal and absolute paths on path and thumbnailPath', function (string $badPath): void {
        expect(fn () => makeMediaAsset(path: $badPath))
            ->toThrow(InvalidValueObjectException::class);

        expect(fn () => makeMediaAsset(thumbnailPath: $badPath))
            ->toThrow(InvalidValueObjectException::class);
    })->with([
        'dot dot prefix' => ['../etc/passwd'],
        'dot dot nested' => ['uploads/../secrets/env'],
        'dot dot windows' => ['uploads\\..\\secrets'],
        'double dots in name' => ['uploads/a..b.jpg'],
        'leading slash' => ['/abs/path/photo.jpg'],
        'leading backslash' => ['\\abs\\path\\photo.jpg'],
        'control char' => ["uploads/photo\x00.jpg"],
        'too long' => [str_repeat('a', 513)],
    ]);

    it('normalizes empty thumbnailPath to null and trims disk and altText', function (): void {
        $asset = makeMediaAsset(disk: '  public  ', thumbnailPath: '   ', altText: '  Fachada principal  ', mimeType: '  IMAGE/WEBP ');

        expect($asset->disk)->toBe('public')
            ->and($asset->thumbnailPath)->toBeNull()
            ->and($asset->altText)->toBe('Fachada principal')
            ->and($asset->mimeType)->toBe('image/webp');
    });

    it('rejects invalid disk, originalName, and altText values', function (): void {
        expect(fn () => makeMediaAsset(disk: '   '))->toThrow(InvalidValueObjectException::class)
            ->and(fn () => makeMediaAsset(disk: str_repeat('d', 33)))->toThrow(InvalidValueObjectException::class)
            ->and(fn () => makeMediaAsset(originalName: '   '))->toThrow(InvalidValueObjectException::class)
            ->and(fn () => makeMediaAsset(originalName: str_repeat('n', 256)))->toThrow(InvalidValueObjectException::class)
            ->and(fn () => makeMediaAsset(originalName: 'dir/photo.jpg'))->toThrow(InvalidValueObjectException::class)
            ->and(fn () => makeMediaAsset(originalName: 'dir\\photo.jpg'))->toThrow(InvalidValueObjectException::class)
            ->and(fn () => makeMediaAsset(originalName: "bad\nname.jpg"))->toThrow(InvalidValueObjectException::class)
            ->and(fn () => makeMediaAsset(originalName: '..'))->toThrow(InvalidValueObjectException::class)
            ->and(fn () => makeMediaAsset(originalName: '.'))->toThrow(InvalidValueObjectException::class)
            ->and(fn () => makeMediaAsset(altText: str_repeat('a', 256)))->toThrow(InvalidValueObjectException::class);
    });

    it('rejects MIME types incompatible with MediaKind', function (MediaKind $kind, string $mimeType): void {
        expect(fn () => makeMediaAsset(mimeType: $mimeType, kind: $kind))
            ->toThrow(InvalidValueObjectException::class);
    })->with([
        'video mime for image' => [MediaKind::Image, 'video/mp4'],
        'image mime for video' => [MediaKind::Video, 'image/jpeg'],
        'pdf for image' => [MediaKind::Image, 'application/pdf'],
        'bare image prefix' => [MediaKind::Image, 'image/'],
        'bare video prefix' => [MediaKind::Video, 'video/'],
        'empty mime' => [MediaKind::Image, ''],
        'too long mime' => [MediaKind::Image, 'image/'.str_repeat('x', 60)],
    ]);

    it('enforces sizeBytes >= 0 and positive optional dimensions', function (): void {
        $zeroSize = makeMediaAsset(sizeBytes: 0, width: null, height: null);
        expect($zeroSize->sizeBytes)->toBe(0)
            ->and($zeroSize->width)->toBeNull()
            ->and($zeroSize->height)->toBeNull();

        expect(fn () => makeMediaAsset(sizeBytes: -1))->toThrow(InvalidValueObjectException::class)
            ->and(fn () => makeMediaAsset(width: 0))->toThrow(InvalidValueObjectException::class)
            ->and(fn () => makeMediaAsset(width: -10))->toThrow(InvalidValueObjectException::class)
            ->and(fn () => makeMediaAsset(height: 0))->toThrow(InvalidValueObjectException::class)
            ->and(fn () => makeMediaAsset(height: -10))->toThrow(InvalidValueObjectException::class);
    });

    it('provides immutable helper transitions', function (): void {
        $placeId = PlaceId::fromString('01950f4c-8d12-7b22-a3e1-2d09f34a0010');
        $asset = makeMediaAsset(placeId: null, sortOrder: 0, altText: 'Original');

        $attached = $asset->attachToPlace($placeId, 3);
        expect($attached->placeId?->equals($placeId))->toBeTrue()
            ->and($attached->sortOrder)->toBe(3)
            ->and($asset->placeId)->toBeNull()
            ->and($asset->sortOrder)->toBe(0);

        $reordered = $attached->withSortOrder(7);
        expect($reordered->sortOrder)->toBe(7)
            ->and($attached->sortOrder)->toBe(3);

        $relabelled = $reordered->withAltText('  Nuevo texto  ');
        expect($relabelled->altText)->toBe('Nuevo texto')
            ->and($reordered->altText)->toBe('Original');

        $detached = $relabelled->detachFromPlace();
        expect($detached->placeId)->toBeNull()
            ->and($relabelled->placeId?->equals($placeId))->toBeTrue();
    });
});

describe('Media use cases', function (): void {
    it('registers a media asset and rejects cross-tenant or missing placeId', function (): void {
        $tenantA = makeMediaTenantId('0001');
        $tenantB = makeMediaTenantId('0002');
        $placeA = makeMediaPlace($tenantA, '01950f4c-8d12-7b22-a3e1-2d09f34a0001');
        $placeB = makeMediaPlace($tenantB, '01950f4c-8d12-7b22-a3e1-2d09f34a0002');

        $mediaRepo = inMemoryMediaRepository();
        $placeRepo = inMemoryPlaceRepositoryForMedia([$placeA, $placeB]);
        $useCase = new RegisterMediaAsset(
            sequenceIdGenerator('01950f4c-8d12-7b22-a3e1-3d09f34a0001', '01950f4c-8d12-7b22-a3e1-3d09f34a0002'),
            $mediaRepo,
            $placeRepo,
        );

        $unattached = $useCase->execute($tenantA, new RegisterMediaAssetInput(
            placeId: null,
            disk: 'public',
            path: 'tenants/a/hero.jpg',
            thumbnailPath: null,
            originalName: 'hero.jpg',
            mimeType: 'image/jpeg',
            sizeBytes: 2048,
            width: 1920,
            height: 1080,
            altText: 'Hero',
            kind: MediaKind::Image,
        ));
        expect($unattached->placeId)->toBeNull()
            ->and($mediaRepo->findById($tenantA, $unattached->id))->not->toBeNull();

        $attached = $useCase->execute($tenantA, new RegisterMediaAssetInput(
            placeId: $placeA->id->value(),
            disk: 'public',
            path: 'tenants/a/place.mp4',
            thumbnailPath: 'tenants/a/place-thumb.jpg',
            originalName: 'place.mp4',
            mimeType: 'video/mp4',
            sizeBytes: 50000,
            width: 1280,
            height: 720,
            altText: 'Video del lugar',
            kind: MediaKind::Video,
            sortOrder: 2,
        ));
        expect($attached->placeId?->equals($placeA->id))->toBeTrue()
            ->and($attached->sortOrder)->toBe(2);

        expect(fn () => $useCase->execute($tenantA, new RegisterMediaAssetInput(
            placeId: $placeB->id->value(),
            disk: 'public',
            path: 'tenants/a/bad.jpg',
            thumbnailPath: null,
            originalName: 'bad.jpg',
            mimeType: 'image/jpeg',
            sizeBytes: 100,
            width: 100,
            height: 100,
            altText: '',
            kind: MediaKind::Image,
        )))->toThrow(PlaceNotFoundException::class);
    });

    it('attaches media only when both media and place belong to the same tenant', function (): void {
        $tenantA = makeMediaTenantId('0001');
        $tenantB = makeMediaTenantId('0002');
        $placeA = makeMediaPlace($tenantA, '01950f4c-8d12-7b22-a3e1-2d09f34a0001');
        $placeB = makeMediaPlace($tenantB, '01950f4c-8d12-7b22-a3e1-2d09f34a0002');
        $mediaA = makeMediaAsset(id: MediaId::fromString('01950f4c-8d12-7b22-a3e1-3d09f34a0001'), tenantId: $tenantA);
        $mediaB = makeMediaAsset(id: MediaId::fromString('01950f4c-8d12-7b22-a3e1-3d09f34a0002'), tenantId: $tenantB);

        $mediaRepo = inMemoryMediaRepository([$mediaA, $mediaB]);
        $placeRepo = inMemoryPlaceRepositoryForMedia([$placeA, $placeB]);
        $attach = new AttachMediaToPlace($mediaRepo, $placeRepo);

        $updated = $attach->execute($tenantA, $mediaA->id, $placeA->id, 4);
        expect($updated->placeId?->equals($placeA->id))->toBeTrue()
            ->and($updated->sortOrder)->toBe(4);

        expect(fn () => $attach->execute($tenantA, $mediaB->id, $placeA->id))
            ->toThrow(MediaNotFoundException::class);

        expect(fn () => $attach->execute($tenantA, $mediaA->id, $placeB->id))
            ->toThrow(PlaceNotFoundException::class);
    });

    it('reorders place media inside a transaction and rejects invalid IDs', function (): void {
        $tenantA = makeMediaTenantId('0001');
        $tenantB = makeMediaTenantId('0002');
        $placeA = makeMediaPlace($tenantA, '01950f4c-8d12-7b22-a3e1-2d09f34a0001');
        $otherPlaceA = makeMediaPlace($tenantA, '01950f4c-8d12-7b22-a3e1-2d09f34a0003', 'otro-lugar');

        $m1 = makeMediaAsset(id: MediaId::fromString('01950f4c-8d12-7b22-a3e1-3d09f34a0001'), tenantId: $tenantA, placeId: $placeA->id, sortOrder: 0);
        $m2 = makeMediaAsset(id: MediaId::fromString('01950f4c-8d12-7b22-a3e1-3d09f34a0002'), tenantId: $tenantA, placeId: $placeA->id, sortOrder: 1);
        $m3 = makeMediaAsset(id: MediaId::fromString('01950f4c-8d12-7b22-a3e1-3d09f34a0003'), tenantId: $tenantA, placeId: $placeA->id, sortOrder: 2);
        $otherPlaceMedia = makeMediaAsset(id: MediaId::fromString('01950f4c-8d12-7b22-a3e1-3d09f34a0004'), tenantId: $tenantA, placeId: $otherPlaceA->id);
        $otherTenantMedia = makeMediaAsset(id: MediaId::fromString('01950f4c-8d12-7b22-a3e1-3d09f34a0005'), tenantId: $tenantB, placeId: $placeA->id);

        $mediaRepo = inMemoryMediaRepository([$m1, $m2, $m3, $otherPlaceMedia, $otherTenantMedia]);
        $placeRepo = inMemoryPlaceRepositoryForMedia([$placeA, $otherPlaceA]);
        $tx = passthroughTransactionManager();
        $reorder = new ReorderPlaceMedia($mediaRepo, $placeRepo, $tx);

        $result = $reorder->execute($tenantA, $placeA->id, [$m3->id, $m1->id]);

        expect($tx->calls)->toBe(1)
            ->and(array_map(fn (MediaAsset $a): string => $a->id->value(), $result))
            ->toBe([$m3->id->value(), $m1->id->value(), $m2->id->value()])
            ->and(array_map(fn (MediaAsset $a): int => $a->sortOrder, $result))
            ->toBe([0, 1, 2]);

        expect(fn () => $reorder->execute($tenantA, $placeA->id, [$m1->id, $m1->id]))
            ->toThrow(InvalidValueObjectException::class);

        expect(fn () => $reorder->execute($tenantA, $placeA->id, [$otherPlaceMedia->id]))
            ->toThrow(MediaNotFoundException::class);

        expect(fn () => $reorder->execute($tenantA, $placeA->id, [$otherTenantMedia->id]))
            ->toThrow(MediaNotFoundException::class);

        expect(fn () => $reorder->execute($tenantB, $placeA->id, [$m1->id]))
            ->toThrow(PlaceNotFoundException::class);
    });

    it('deletes both path and thumbnailPath from storage when deleting a media asset', function (): void {
        $tenantA = makeMediaTenantId('0001');
        $tenantB = makeMediaTenantId('0002');
        $withThumb = makeMediaAsset(
            id: MediaId::fromString('01950f4c-8d12-7b22-a3e1-3d09f34a0001'),
            tenantId: $tenantA,
            disk: 'public',
            path: 'media/a.jpg',
            thumbnailPath: 'media/a-thumb.jpg',
        );
        $withoutThumb = makeMediaAsset(
            id: MediaId::fromString('01950f4c-8d12-7b22-a3e1-3d09f34a0002'),
            tenantId: $tenantA,
            disk: 'public',
            path: 'media/b.jpg',
            thumbnailPath: null,
        );

        $mediaRepo = inMemoryMediaRepository([$withThumb, $withoutThumb]);
        $storage = fakeMediaStorage();
        $delete = new DeleteMediaAsset($mediaRepo, $storage);

        expect(fn () => $delete->execute($tenantB, $withThumb->id))
            ->toThrow(MediaNotFoundException::class);
        expect($storage->deleted)->toBe([]);

        $delete->execute($tenantA, $withThumb->id);
        expect($mediaRepo->findById($tenantA, $withThumb->id))->toBeNull()
            ->and($storage->deleted)->toBe([
                ['disk' => 'public', 'path' => 'media/a.jpg'],
                ['disk' => 'public', 'path' => 'media/a-thumb.jpg'],
            ]);

        $delete->execute($tenantA, $withoutThumb->id);
        expect($mediaRepo->findById($tenantA, $withoutThumb->id))->toBeNull()
            ->and($storage->deleted)->toBe([
                ['disk' => 'public', 'path' => 'media/a.jpg'],
                ['disk' => 'public', 'path' => 'media/a-thumb.jpg'],
                ['disk' => 'public', 'path' => 'media/b.jpg'],
            ]);
    });
});
