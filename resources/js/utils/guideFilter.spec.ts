import { filterPlaces, normalizeSearchText } from '@/utils/guideFilter';
import type { PlaceSummary } from '@/types';
import { describe, expect, it } from 'vitest';

const places: PlaceSummary[] = [
    {
        id: '1',
        slug: 'iglesia-parroquial-de-san-martin',
        name: 'Iglesia Parroquial de San Martín',
        summary: 'Estructura mudéjar del siglo XVI en Purullena.',
        latitude: 37.317653,
        longitude: -3.1896225,
        isFeatured: true,
        status: 'published',
        sortOrder: 1,
        categoryIds: ['cat-monumentos', 'cat-guia'],
        coverUrl: null,
    },
    {
        id: '2',
        slug: 'centro-de-interpretacion-del-marmol',
        name: 'Centro de interpretación del mármol',
        summary: 'Historia viva de las canteras y artesanos de Macael.',
        latitude: 37.333676,
        longitude: -2.30305,
        isFeatured: true,
        status: 'published',
        sortOrder: 2,
        categoryIds: ['cat-monumentos'],
        coverUrl: null,
    },
    {
        id: '3',
        slug: 'bar-la-plaza',
        name: 'Bar la Plaza',
        summary: 'Tapas tradicionales junto a la fuente.',
        latitude: 37.332412,
        longitude: -2.304413,
        isFeatured: false,
        status: 'published',
        sortOrder: 3,
        categoryIds: ['cat-hosteleria'],
        coverUrl: null,
    },
];

describe('guideFilter', () => {
    it('strips Spanish diacritics and lowercases search text', () => {
        expect(normalizeSearchText('San Martín — Mármol y Peña')).toBe('san martin — marmol y pena');
    });

    it('matches place name and summary ignoring accents', () => {
        expect(filterPlaces(places, 'martin', null).map((p) => p.id)).toEqual(['1']);
        expect(filterPlaces(places, 'marmol', null).map((p) => p.id)).toEqual(['2']);
        expect(filterPlaces(places, 'mudejar', null).map((p) => p.id)).toEqual(['1']);
    });

    it('filters by category and combines with query', () => {
        expect(filterPlaces(places, '', 'cat-hosteleria').map((p) => p.id)).toEqual(['3']);
        expect(filterPlaces(places, 'marmol', 'cat-hosteleria')).toEqual([]);
        expect(filterPlaces(places, 'macael', 'cat-monumentos').map((p) => p.id)).toEqual(['2']);
    });

    it('returns all places when query is blank and category is null', () => {
        expect(filterPlaces(places, '   ', null)).toHaveLength(3);
    });
});
