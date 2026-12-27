<?php

declare(strict_types=1);

namespace CeliaCity\Catalog\Application;

use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\Exception\DuplicateSlugException;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Catalog\Domain\PlaceId;
use CeliaCity\Catalog\Domain\PlaceRepository;
use CeliaCity\Catalog\Domain\PlaceStatus;
use CeliaCity\Catalog\Domain\PlaceTranslation;
use CeliaCity\Shared\Application\HtmlSanitizer;
use CeliaCity\Shared\Application\IdGenerator;
use CeliaCity\Shared\Domain\ValueObject\Coordinates;
use CeliaCity\Shared\Domain\ValueObject\Slug;
use CeliaCity\Shared\Domain\ValueObject\TenantId;

final readonly class CreatePlace
{
    public function __construct(
        private IdGenerator $ids,
        private PlaceRepository $places,
        private HtmlSanitizer $sanitizer,
    ) {}

    public function execute(TenantId $tenantId, PlaceInput $input): Place
    {
        $slug = $input->slug !== null && trim($input->slug) !== ''
            ? Slug::fromString(trim($input->slug))
            : Slug::fromText($input->name);

        if ($this->places->findBySlug($tenantId, $slug) !== null) {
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

        $place = new Place(
            id: PlaceId::fromString($this->ids->next()),
            tenantId: $tenantId,
            slug: $slug,
            name: $input->name,
            summary: $input->summary,
            descriptionHtml: $this->sanitizer->sanitize($input->descriptionHtml),
            coordinates: new Coordinates($input->latitude, $input->longitude),
            phone: $input->phone,
            address: $input->address,
            website: $input->website,
            isFeatured: $input->isFeatured,
            status: PlaceStatus::Draft,
            sortOrder: $input->sortOrder,
            categoryIds: $categoryIds,
            translations: $translations,
            openingHours: $input->openingHours,
            admissionInfo: $input->admissionInfo,
            wheelchairAccessible: $input->wheelchairAccessible,
            hasParking: $input->hasParking,
            hasAudioGuide: $input->hasAudioGuide,
        );

        $this->places->save($place);

        return $place;
    }
}
