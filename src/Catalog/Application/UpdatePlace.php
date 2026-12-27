<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Application;

use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\Exception\DuplicateSlugException;
use CeliaCity\Catalog\Domain\Exception\PlaceNotFoundException;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceTranslation;
use CeliaCity\Shared\Application\HtmlSanitizer;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class UpdatePlace
{
    public function __construct(
        private PlaceRepository $places,
        private HtmlSanitizer $sanitizer,
    ) {}

    public function execute(TenantId $tenantId, PlaceId $id, PlaceInput $input): Place
    {
        $existing = $this->places->findById($tenantId, $id);

        if ($existing === null) {
            throw PlaceNotFoundException::forId($id);
        }

        $slug = $input->slug !== null && trim($input->slug) !== ''
            ? Slug::fromString(trim($input->slug))
            : Slug::fromText($input->name);

        $conflict = $this->places->findBySlug($tenantId, $slug);

        if ($conflict !== null && ! $conflict->id->equals($id)) {
            throw DuplicateSlugException::forPlace($slug);
        }

        $categoryIds = array_map(
            static fn (string $categoryId): CategoryId => CategoryId::fromString($categoryId),
            $input->categoryIds,
        );

        /** @var array<string, PlaceTranslation> $translations */
        $translations = [];
        foreach ($input->translations as $locale => $entry) {
            if (trim($entry['name']) === '' && trim($entry['summary']) === '') {
                continue;
            }
            $translations[$locale] = new PlaceTranslation(
                locale: $locale,
                name: $entry['name'],
                summary: $entry['summary'],
                descriptionHtml: $this->sanitizer->sanitize($entry['descriptionHtml']),
            );
        }

        $updated = new Place(
            id: $existing->id,
            tenantId: $existing->tenantId,
            slug: $slug,
            name: $input->name,
            summary: $input->summary,
            descriptionHtml: $this->sanitizer->sanitize($input->descriptionHtml),
            coordinates: new Coordinates($input->latitude, $input->longitude),
            phone: $input->phone,
            address: $input->address,
            website: $input->website,
            isFeatured: $input->isFeatured,
            status: $existing->status,
            sortOrder: $input->sortOrder,
            categoryIds: $categoryIds,
            translations: $translations,
            openingHours: $input->openingHours,
            admissionInfo: $input->admissionInfo,
            wheelchairAccessible: $input->wheelchairAccessible,
            hasParking: $input->hasParking,
            hasAudioGuide: $input->hasAudioGuide,
        );

        $this->places->save($updated);

        return $updated;
    }
}
