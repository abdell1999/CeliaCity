<?php

declare(strict_types=1);

namespace App\Http\Presenters;

use CeliaCity\Catalog\Domain\Category;
use CeliaCity\Catalog\Domain\CategoryId;
use CeliaCity\Catalog\Domain\Place;
use CeliaCity\Community\Domain\CommentView;
use CeliaCity\Media\Domain\MediaAsset;
use CeliaCity\Media\Domain\MediaKind;
use Illuminate\Support\Facades\Storage;

final class CatalogPresenter
{
    /**
     * @return array{
     *     id: string,
     *     slug: string,
     *     name: string,
     *     summary: string,
     *     latitude: float,
     *     longitude: float,
     *     isFeatured: bool,
     *     status: string,
     *     sortOrder: int,
     *     categoryIds: list<string>,
     *     coverUrl: string|null,
     * }
     */
    public function placeSummary(Place $place, ?string $coverUrl = null): array
    {
        return [
            'id' => $place->id->value(),
            'slug' => $place->slug->value(),
            'name' => $place->name,
            'summary' => $place->summary,
            'latitude' => $place->coordinates->latitude(),
            'longitude' => $place->coordinates->longitude(),
            'isFeatured' => $place->isFeatured,
            'status' => $place->status->value,
            'sortOrder' => $place->sortOrder,
            'categoryIds' => array_map(
                static fn (CategoryId $categoryId): string => $categoryId->value(),
                $place->categoryIds,
            ),
            'coverUrl' => $coverUrl,
        ];
    }

    /**
     * @param  list<array{
     *     id: string,
     *     placeId: string|null,
     *     url: string,
     *     thumbnailUrl: string|null,
     *     altText: string,
     *     kind: string,
     *     width: int|null,
     *     height: int|null,
     *     sortOrder: int,
     * }>  $media
     * @param  list<array{
     *     id: string,
     *     slug: string,
     *     name: string,
     *     icon: string|null,
     *     sortOrder: int,
     * }>  $categories
     * @return array{
     *     id: string,
     *     slug: string,
     *     name: string,
     *     summary: string,
     *     latitude: float,
     *     longitude: float,
     *     isFeatured: bool,
     *     status: string,
     *     sortOrder: int,
     *     categoryIds: list<string>,
     *     coverUrl: string|null,
     *     descriptionHtml: string,
     *     phone: string|null,
     *     address: string|null,
     *     website: string|null,
     *     openingHours: string|null,
     *     admissionInfo: string|null,
     *     wheelchairAccessible: bool,
     *     hasParking: bool,
     *     hasAudioGuide: bool,
     *     media: list<array{
     *         id: string,
     *         placeId: string|null,
     *         url: string,
     *         thumbnailUrl: string|null,
     *         altText: string,
     *         kind: string,
     *         width: int|null,
     *         height: int|null,
     *         sortOrder: int,
     *     }>,
     *     categories: list<array{
     *         id: string,
     *         slug: string,
     *         name: string,
     *         icon: string|null,
     *         sortOrder: int,
     *     }>,
     * }
     */
    public function placeDetail(Place $place, array $media = [], array $categories = []): array
    {
        $coverUrl = null;

        foreach ($media as $item) {
            if ($item['kind'] === MediaKind::Image->value) {
                $coverUrl = $item['thumbnailUrl'] ?? $item['url'];
                break;
            }
        }

        return [
            ...$this->placeSummary($place, $coverUrl),
            'descriptionHtml' => $place->descriptionHtml,
            'phone' => $place->phone,
            'address' => $place->address,
            'website' => $place->website,
            'openingHours' => $place->openingHours,
            'admissionInfo' => $place->admissionInfo,
            'wheelchairAccessible' => $place->wheelchairAccessible,
            'hasParking' => $place->hasParking,
            'hasAudioGuide' => $place->hasAudioGuide,
            'media' => $media,
            'categories' => $categories,
        ];
    }

    /**
     * @return array{
     *     id: string,
     *     slug: string,
     *     name: string,
     *     icon: string|null,
     *     sortOrder: int,
     * }
     */
    public function category(Category $category): array
    {
        return [
            'id' => $category->id->value(),
            'slug' => $category->slug->value(),
            'name' => $category->name,
            'icon' => $category->icon,
            'sortOrder' => $category->sortOrder,
        ];
    }

    /**
     * @return array{
     *     id: string,
     *     placeId: string|null,
     *     url: string,
     *     thumbnailUrl: string|null,
     *     altText: string,
     *     kind: string,
     *     width: int|null,
     *     height: int|null,
     *     sortOrder: int,
     * }
     */
    public function mediaAsset(MediaAsset $asset): array
    {
        return [
            'id' => $asset->id->value(),
            'placeId' => $asset->placeId?->value(),
            'url' => $this->storageUrl($asset->disk, $asset->path),
            'thumbnailUrl' => $asset->thumbnailPath !== null
                ? $this->storageUrl($asset->disk, $asset->thumbnailPath)
                : null,
            'altText' => $asset->altText,
            'kind' => $asset->kind->value,
            'width' => $asset->width,
            'height' => $asset->height,
            'sortOrder' => $asset->sortOrder,
        ];
    }

    /**
     * @return array{
     *     id: string,
     *     rating: int,
     *     body: string,
     *     status: string,
     *     createdAt: string,
     *     author: array{
     *         id: string,
     *         name: string,
     *         avatarPath: string|null,
     *     },
     * }
     */
    public function commentView(CommentView $view): array
    {
        return [
            'id' => $view->comment->id->value(),
            'rating' => $view->comment->rating->value(),
            'body' => $view->comment->body,
            'status' => $view->comment->status->value,
            'createdAt' => $view->comment->createdAt->format(DATE_ATOM),
            'author' => [
                'id' => $view->author->id->value(),
                'name' => $view->author->name,
                'avatarPath' => $view->author->avatarPath,
            ],
        ];
    }

    /**
     * Builds a map of placeId => cover URL from the first image asset per place.
     *
     * @param  list<MediaAsset>  $images
     * @return array<string, string>
     */
    public function coverUrlsByPlace(array $images): array
    {
        $covers = [];

        foreach ($images as $asset) {
            if ($asset->placeId === null || $asset->kind !== MediaKind::Image) {
                continue;
            }

            $key = $asset->placeId->value();

            if (! isset($covers[$key])) {
                $covers[$key] = $this->storageUrl($asset->disk, $asset->thumbnailPath ?? $asset->path);
            }
        }

        return $covers;
    }

    public function storageUrl(string $disk, string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return Storage::disk($disk)->url($path);
    }

    /**
     * @return array<string, array{name: string, summary: string, descriptionHtml: string}>
     */
    public function placeTranslations(Place $place): array
    {
        $result = [];
        foreach ($place->translations as $locale => $translation) {
            $result[$locale] = [
                'name' => $translation->name,
                'summary' => $translation->summary,
                'descriptionHtml' => $translation->descriptionHtml,
            ];
        }

        return $result;
    }

    /**
     * @return array<string, array{name: string}>
     */
    public function categoryTranslations(Category $category): array
    {
        $result = [];
        foreach ($category->translations as $locale => $translation) {
            $result[$locale] = [
                'name' => $translation->name,
            ];
        }

        return $result;
    }
}
