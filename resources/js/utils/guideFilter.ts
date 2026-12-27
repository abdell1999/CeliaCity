import type { PlaceSummary } from '@/types';

/**
 * Normalizes text for accent- and case-insensitive substring matching.
 */
export function normalizeSearchText(value: string): string {
    return value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim();
}

/**
 * Filters places by free-text query (name and summary) and optional category ID.
 * Diacritics and letter casing are ignored when matching the query.
 */
export function filterPlaces(
    places: PlaceSummary[],
    query: string,
    categoryId: string | null,
): PlaceSummary[] {
    const normalizedQuery = normalizeSearchText(query);

    return places.filter((place) => {
        if (categoryId !== null && !place.categoryIds.includes(categoryId)) {
            return false;
        }

        if (normalizedQuery === '') {
            return true;
        }

        const haystack = normalizeSearchText(`${place.name} ${place.summary}`);
        return haystack.includes(normalizedQuery);
    });
}
