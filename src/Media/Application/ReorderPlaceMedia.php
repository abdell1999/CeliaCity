<?php

declare(strict_types=1);

namespace CeliaCity\Media\Application;

use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Media\Domain\Exception\MediaNotFoundException;
use CeliaCity\Media\Domain\MediaAsset;
use CeliaCity\Media\Domain\MediaId;
use CeliaCity\Media\Domain\MediaRepository;
use CeliaCity\Shared\Application\TransactionManager;
use CeliaCity\Shared\Domain\Exception\InvalidValueObjectException;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class ReorderPlaceMedia
{
    public function __construct(
        private MediaRepository $media,
        private PlaceRepository $places,
        private TransactionManager $transactions,
    ) {}

    /**
     * @param  list<MediaId>  $orderedMediaIds
     * @return list<MediaAsset>
     */
    public function execute(TenantId $tenantId, PlaceId $placeId, array $orderedMediaIds): array
    {
        return $this->transactions->run(function () use ($tenantId, $placeId, $orderedMediaIds): array {
            if ($this->places->findById($tenantId, $placeId) === null) {
                throw PlaceNotFoundException::forId($placeId);
            }

            $existing = $this->media->listForPlace($tenantId, $placeId);
            /** @var array<string, MediaAsset> $byId */
            $byId = [];

            foreach ($existing as $asset) {
                $byId[$asset->id->value()] = $asset;
            }

            /** @var array<string, true> $seen */
            $seen = [];
            /** @var list<MediaAsset> $reordered */
            $reordered = [];
            $sortOrder = 0;

            foreach ($orderedMediaIds as $mediaId) {
                $key = $mediaId->value();

                if (isset($seen[$key])) {
                    throw InvalidValueObjectException::because(
                        sprintf('Duplicate media asset id "%s" in reorder list.', $key),
                    );
                }

                if (! isset($byId[$key])) {
                    throw MediaNotFoundException::forId($mediaId);
                }

                $seen[$key] = true;
                $updated = $byId[$key]->withSortOrder($sortOrder);
                $this->media->save($updated);
                $reordered[] = $updated;
                $sortOrder++;
            }

            foreach ($existing as $asset) {
                $key = $asset->id->value();

                if (isset($seen[$key])) {
                    continue;
                }

                $updated = $asset->withSortOrder($sortOrder);
                $this->media->save($updated);
                $reordered[] = $updated;
                $sortOrder++;
            }

            return $reordered;
        });
    }
}
