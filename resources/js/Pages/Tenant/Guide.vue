<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import LeafletMap, { type MapMarker } from '@/Components/Map/LeafletMap.vue';
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import type { Category, PlaceSummary, SharedPageProps } from '@/types';
import { filterPlaces } from '@/utils/guideFilter';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, List, Map as MapIcon, MapPin, Search, Sparkles, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

const { t } = useI18n();
export interface TenantGuideProps {
    categories: Category[];
    places: PlaceSummary[];
}

const props = defineProps<TenantGuideProps>();

const page = usePage<SharedPageProps>();
const { tenantUrl } = useTenantUrl();

const tenant = computed(() => page.props.tenant);
const tenantName = computed(() => tenant.value?.name ?? 'CeliaCity');

const searchQuery = ref('');
const selectedCategoryId = ref<string | null>(null);
const selectedPlaceId = ref<string | null>(props.places[0]?.id ?? null);
const mobileView = ref<'list' | 'map'>('list');

const categoriesById = computed(() => {
    const map = new Map<string, Category>();
    for (const category of props.categories) {
        map.set(category.id, category);
    }
    return map;
});

const filteredPlaces = computed(() =>
    filterPlaces(props.places, searchQuery.value, selectedCategoryId.value),
);

const hasActiveFilters = computed(
    () => searchQuery.value.trim() !== '' || selectedCategoryId.value !== null,
);

const selectedPlace = computed<PlaceSummary | null>(() => {
    if (!selectedPlaceId.value) {
        return null;
    }

    return filteredPlaces.value.find((place) => place.id === selectedPlaceId.value) ?? null;
});

const mapCenter = computed<[number, number]>(() => [
    tenant.value?.settings.mapCenterLat ?? 37.3,
    tenant.value?.settings.mapCenterLng ?? -2.5,
]);

const mapZoom = computed(() => tenant.value?.settings.mapZoom ?? 14);

const mapMarkers = computed<MapMarker[]>(() =>
    filteredPlaces.value.map((place) => ({
        id: place.id,
        lat: place.latitude,
        lng: place.longitude,
        title: place.name,
        subtitle: place.summary,
    })),
);

const resultCountLabel = computed(() => {
    const count = filteredPlaces.value.length;
    if (count === 1) {
        return '1 lugar encontrado';
    }
    return `${count} lugares encontrados`;
});

watch(filteredPlaces, (nextPlaces) => {
    if (nextPlaces.length === 0) {
        selectedPlaceId.value = null;
        return;
    }

    if (!selectedPlaceId.value || !nextPlaces.some((place) => place.id === selectedPlaceId.value)) {
        selectedPlaceId.value = nextPlaces[0].id;
    }
});

function placeCategories(place: PlaceSummary): Category[] {
    const items: Category[] = [];
    for (const id of place.categoryIds) {
        const category = categoriesById.value.get(id);
        if (category) {
            items.push(category);
        }
    }
    return items;
}

function handleSelectPlaceFromList(placeId: string): void {
    selectedPlaceId.value = placeId;
}

function handleSelectPlaceFromMap(placeId: string): void {
    selectedPlaceId.value = placeId;
}

function clearFilters(): void {
    searchQuery.value = '';
    selectedCategoryId.value = null;
}

function toggleCategory(categoryId: string | null): void {
    selectedCategoryId.value = selectedCategoryId.value === categoryId ? null : categoryId;
}
</script>

<template>
    <Head :title="`Guía · ${tenantName}`" />

    <TenantLayout>
        <div class="space-y-6">
            <header class="flex flex-col gap-4 border-b border-[var(--cc-border)] pb-5 sm:flex-row sm:items-end sm:justify-between">
                <div class="space-y-1.5">
                    <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                        {{ t('tenant.interactiveMap', { name: tenantName }) }}
                    </p>
                    <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)]">
                        Guía de lugares
                    </h1>
                    <p class="max-w-2xl text-sm text-[var(--cc-muted)]">
                        Explora los puntos de interés de {{ tenantName }} por categoría o búsqueda y selecciona cualquier lugar para localizarlo en el mapa.
                    </p>
                </div>

                <div
                    role="group"
                    aria-label="Cambiar vista de la guía"
                    class="inline-flex self-start rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] p-1 lg:hidden"
                >
                    <button
                        type="button"
                        :aria-pressed="mobileView === 'list'"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-[var(--cc-radius)] px-3 py-1.5 text-sm font-medium transition-colors"
                        :class="
                            mobileView === 'list'
                                ? 'bg-[var(--cc-accent)] text-[var(--cc-accent-ink)]'
                                : 'text-[var(--cc-muted)] hover:text-[var(--cc-ink)]'
                        "
                        @click="mobileView = 'list'"
                    >
                        <List class="h-4 w-4" aria-hidden="true" />
                        <span>{{ t('tenant.list') }}</span>
                    </button>
                    <button
                        type="button"
                        :aria-pressed="mobileView === 'map'"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-[var(--cc-radius)] px-3 py-1.5 text-sm font-medium transition-colors"
                        :class="
                            mobileView === 'map'
                                ? 'bg-[var(--cc-accent)] text-[var(--cc-accent-ink)]'
                                : 'text-[var(--cc-muted)] hover:text-[var(--cc-ink)]'
                        "
                        @click="mobileView = 'map'"
                    >
                        <MapIcon class="h-4 w-4" aria-hidden="true" />
                        <span>{{ t('tenant.map') }}</span>
                    </button>
                </div>
            </header>

            <section aria-label="Filtros de la guía" class="space-y-3 lg:hidden">
                <div class="relative">
                    <label for="guide-search-mobile" class="sr-only">{{ t('common.searchPlaces') }}</label>
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[var(--cc-muted)]"
                        aria-hidden="true"
                    />
                    <input
                        id="guide-search-mobile"
                        v-model="searchQuery"
                        type="search"
                        :placeholder="t('common.searchPlaceholder')"
                        class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] py-2 pe-9 ps-9 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                    />
                    <button
                        v-if="searchQuery"
                        type="button"
                        :aria-label="t('common.clearSearch')"
                        class="absolute top-1/2 right-2.5 -translate-y-1/2 cursor-pointer rounded p-0.5 text-[var(--cc-muted)] hover:text-[var(--cc-ink)]"
                        @click="searchQuery = ''"
                    >
                        <X class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>

                <div
                    v-if="props.categories.length > 0"
                    role="group"
                    aria-label="Filtrar por categoría"
                    class="flex flex-wrap gap-2"
                >
                    <button
                        type="button"
                        :aria-pressed="selectedCategoryId === null"
                        class="cursor-pointer rounded-[var(--cc-radius)] border px-3 py-1 text-xs font-medium transition-colors"
                        :class="
                            selectedCategoryId === null
                                ? 'border-transparent bg-[var(--cc-accent)] text-[var(--cc-accent-ink)]'
                                : 'border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-muted)] hover:border-[var(--cc-accent)] hover:text-[var(--cc-ink)]'
                        "
                        @click="selectedCategoryId = null"
                    >
                        Todas
                    </button>
                    <button
                        v-for="category in props.categories"
                        :key="category.id"
                        type="button"
                        :aria-pressed="selectedCategoryId === category.id"
                        class="cursor-pointer rounded-[var(--cc-radius)] border px-3 py-1 text-xs font-medium transition-colors"
                        :class="
                            selectedCategoryId === category.id
                                ? 'border-transparent bg-[var(--cc-accent)] text-[var(--cc-accent-ink)]'
                                : 'border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-muted)] hover:border-[var(--cc-accent)] hover:text-[var(--cc-ink)]'
                        "
                        @click="toggleCategory(category.id)"
                    >
                        {{ category.name }}
                    </button>
                </div>
            </section>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(330px,400px)_minmax(0,1fr)] lg:items-start">
                <aside
                    aria-label="Listado de lugares"
                    class="flex flex-col gap-4"
                    :class="mobileView === 'list' ? 'flex' : 'hidden lg:flex'"
                >
                    <div class="hidden space-y-3 lg:block">
                        <div class="relative">
                            <label for="guide-search-desktop" class="sr-only">{{ t('common.searchPlaces') }}</label>
                            <Search
                                class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[var(--cc-muted)]"
                                aria-hidden="true"
                            />
                            <input
                                id="guide-search-desktop"
                                v-model="searchQuery"
                                type="search"
                                :placeholder="t('common.searchPlaceholder')"
                                class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] py-2 pe-9 ps-9 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                            />
                            <button
                                v-if="searchQuery"
                                type="button"
                                :aria-label="t('common.clearSearch')"
                                class="absolute top-1/2 right-2.5 -translate-y-1/2 cursor-pointer rounded p-0.5 text-[var(--cc-muted)] hover:text-[var(--cc-ink)]"
                                @click="searchQuery = ''"
                            >
                                <X class="h-4 w-4" aria-hidden="true" />
                            </button>
                        </div>

                        <div
                            v-if="props.categories.length > 0"
                            role="group"
                            aria-label="Filtrar por categoría"
                            class="flex flex-wrap gap-1.5"
                        >
                            <button
                                type="button"
                                :aria-pressed="selectedCategoryId === null"
                                class="cursor-pointer rounded-[var(--cc-radius)] border px-2.5 py-1 text-xs font-medium transition-colors"
                                :class="
                                    selectedCategoryId === null
                                        ? 'border-transparent bg-[var(--cc-accent)] text-[var(--cc-accent-ink)]'
                                        : 'border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-muted)] hover:border-[var(--cc-accent)] hover:text-[var(--cc-ink)]'
                                "
                                @click="selectedCategoryId = null"
                            >
                                Todas
                            </button>
                            <button
                                v-for="category in props.categories"
                                :key="category.id"
                                type="button"
                                :aria-pressed="selectedCategoryId === category.id"
                                class="cursor-pointer rounded-[var(--cc-radius)] border px-2.5 py-1 text-xs font-medium transition-colors"
                                :class="
                                    selectedCategoryId === category.id
                                        ? 'border-transparent bg-[var(--cc-accent)] text-[var(--cc-accent-ink)]'
                                        : 'border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-muted)] hover:border-[var(--cc-accent)] hover:text-[var(--cc-ink)]'
                                "
                                @click="toggleCategory(category.id)"
                            >
                                {{ category.name }}
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 text-xs text-[var(--cc-muted)]">
                        <p class="font-mono" aria-live="polite">{{ resultCountLabel }}</p>
                        <button
                            v-if="hasActiveFilters"
                            type="button"
                            class="cursor-pointer font-medium text-[var(--cc-accent)] underline-offset-4 hover:underline"
                            @click="clearFilters"
                        >
                            {{ t('common.clearFilters') }}
                        </button>
                    </div>

                    <ul
                        v-if="filteredPlaces.length > 0"
                        class="flex flex-col gap-2.5 lg:max-h-[540px] lg:overflow-y-auto lg:pe-1"
                    >
                        <li v-for="place in filteredPlaces" :key="place.id">
                            <article
                                class="rounded-[var(--cc-radius)] border transition-colors"
                                :class="
                                    selectedPlaceId === place.id
                                        ? 'border-[var(--cc-accent)] bg-[var(--cc-surface)]'
                                        : 'border-[var(--cc-border)] bg-[var(--cc-surface)] hover:border-[var(--cc-accent)]/60'
                                "
                                :style="
                                    selectedPlaceId === place.id
                                        ? {
                                              backgroundColor:
                                                  'color-mix(in srgb, var(--cc-accent) 6%, var(--cc-surface))',
                                          }
                                        : undefined
                                "
                            >
                                <button
                                    type="button"
                                    :aria-pressed="selectedPlaceId === place.id"
                                    class="flex w-full cursor-pointer items-start gap-3 p-3.5 text-start"
                                    @click="handleSelectPlaceFromList(place.id)"
                                >
                                    <div
                                        class="h-16 w-16 shrink-0 overflow-hidden rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface-muted)]"
                                    >
                                        <img
                                            v-if="place.coverUrl"
                                            :src="place.coverUrl"
                                            :alt="place.name"
                                            class="h-full w-full object-cover"
                                            loading="lazy"
                                        />
                                        <div
                                            v-else
                                            class="flex h-full w-full items-center justify-center text-[var(--cc-muted)]"
                                            aria-hidden="true"
                                        >
                                            <MapPin class="h-5 w-5" />
                                        </div>
                                    </div>

                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="flex items-start justify-between gap-2">
                                            <h2 class="font-display text-sm font-semibold leading-snug text-[var(--cc-ink)]">
                                                {{ place.name }}
                                            </h2>
                                            <Sparkles
                                                v-if="place.isFeatured"
                                                class="mt-0.5 h-3.5 w-3.5 shrink-0 text-[var(--cc-accent)]"
                                                aria-label="Lugar destacado"
                                            />
                                        </div>

                                        <p class="line-clamp-2 text-xs leading-relaxed text-[var(--cc-muted)]">
                                            {{ place.summary }}
                                        </p>

                                        <div
                                            v-if="placeCategories(place).length > 0"
                                            class="flex flex-wrap gap-1 pt-0.5"
                                        >
                                            <AppBadge
                                                v-for="cat in placeCategories(place).slice(0, 2)"
                                                :key="cat.id"
                                                variant="neutral"
                                            >
                                                {{ cat.name }}
                                            </AppBadge>
                                        </div>
                                    </div>
                                </button>

                                <div class="flex items-center justify-between border-t border-[var(--cc-border)]/70 px-3.5 py-2 text-xs">
                                    <button
                                        type="button"
                                        class="inline-flex cursor-pointer items-center gap-1 font-medium text-[var(--cc-muted)] transition-colors hover:text-[var(--cc-ink)] lg:hidden"
                                        @click="
                                            handleSelectPlaceFromList(place.id);
                                            mobileView = 'map';
                                        "
                                    >
                                        <MapIcon class="h-3.5 w-3.5" aria-hidden="true" />
                                        <span>Ver en mapa</span>
                                    </button>
                                    <span class="hidden font-mono text-[11px] text-[var(--cc-muted)] lg:inline">
                                        {{ selectedPlaceId === place.id ? 'Seleccionado en mapa' : 'Ver en mapa' }}
                                    </span>

                                    <Link
                                        :href="tenantUrl(`/lugares/${place.slug}`)"
                                        class="inline-flex items-center gap-1 font-semibold text-[var(--cc-accent)] transition-colors hover:text-[var(--cc-accent-hover)]"
                                    >
                                        <span>{{ t('common.viewPlace') }}</span>
                                        <ArrowRight class="h-3 w-3" aria-hidden="true" />
                                    </Link>
                                </div>
                            </article>
                        </li>
                    </ul>

                    <AppCard v-else class="border-dashed text-center">
                        <div class="mx-auto flex max-w-xs flex-col items-center gap-3 py-4">
                            <div
                                class="flex h-10 w-10 items-center justify-center rounded-full border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] text-[var(--cc-muted)]"
                                aria-hidden="true"
                            >
                                <MapPin class="h-5 w-5" />
                            </div>
                            <div class="space-y-1">
                                <h2 class="font-display text-base font-semibold text-[var(--cc-ink)]">
                                    Sin resultados
                                </h2>
                                <p class="text-sm text-[var(--cc-muted)]">
                                    No hay lugares que coincidan con los filtros actuales.
                                </p>
                            </div>
                            <AppButton v-if="hasActiveFilters" variant="secondary" size="sm" @click="clearFilters">
                                {{ t('common.clearFilters') }}
                            </AppButton>
                        </div>
                    </AppCard>
                </aside>

                <section
                    aria-label="Mapa de lugares"
                    class="flex-col"
                    :class="mobileView === 'map' ? 'flex' : 'hidden lg:flex'"
                >
                    <AppCard :padded="false" class="overflow-hidden">
                        <LeafletMap
                            :center="mapCenter"
                            :zoom="mapZoom"
                            :markers="mapMarkers"
                            :selected-id="selectedPlaceId"
                            height-class="h-[420px] sm:h-[480px] lg:h-[520px]"
                            :aria-label="`Mapa interactivo de ${tenantName}`"
                            class="rounded-none"
                            @select="handleSelectPlaceFromMap"
                        />

                        <div
                            v-if="selectedPlace"
                            class="border-t border-[var(--cc-border)] bg-[var(--cc-surface)] p-4 sm:p-5"
                        >
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                                <div
                                    class="aspect-[16/10] w-full shrink-0 overflow-hidden rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] sm:h-24 sm:w-36 sm:aspect-auto"
                                >
                                    <img
                                        v-if="selectedPlace.coverUrl"
                                        :src="selectedPlace.coverUrl"
                                        :alt="selectedPlace.name"
                                        class="h-full w-full object-cover"
                                    />
                                    <div
                                        v-else
                                        class="flex h-full w-full items-center justify-center text-[var(--cc-muted)]"
                                        aria-hidden="true"
                                    >
                                        <MapPin class="h-6 w-6" />
                                    </div>
                                </div>

                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <AppBadge v-if="selectedPlace.isFeatured" variant="accent">
                                            <Sparkles class="h-3 w-3" aria-hidden="true" />
                                            <span>Destacado</span>
                                        </AppBadge>
                                        <AppBadge
                                            v-for="cat in placeCategories(selectedPlace)"
                                            :key="cat.id"
                                            variant="neutral"
                                        >
                                            {{ cat.name }}
                                        </AppBadge>
                                    </div>

                                    <h2 class="font-display text-lg font-bold tracking-tight text-[var(--cc-ink)]">
                                        {{ selectedPlace.name }}
                                    </h2>

                                    <p class="line-clamp-2 text-sm text-[var(--cc-muted)]">
                                        {{ selectedPlace.summary }}
                                    </p>

                                    <div class="pt-1">
                                        <Link
                                            :href="tenantUrl(`/lugares/${selectedPlace.slug}`)"
                                            class="inline-flex items-center gap-1.5 rounded-[var(--cc-radius)] border border-transparent bg-[var(--cc-accent)] px-3.5 py-2 text-sm font-medium text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                                        >
                                            <span>{{ t('common.viewFullPlace') }}</span>
                                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div
                            v-else
                            class="border-t border-[var(--cc-border)] bg-[var(--cc-surface)] px-5 py-4 text-sm text-[var(--cc-muted)]"
                        >
                            Selecciona un marcador en el mapa o un lugar de la lista para ver su resumen.
                        </div>
                    </AppCard>
                </section>
            </div>
        </div>
    </TenantLayout>
</template>
