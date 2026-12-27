<script setup lang="ts">
import LeafletMap, { type MapMarker } from '@/Components/Map/LeafletMap.vue';
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import type { ItineraryDetail, ItineraryDifficulty, SharedPageProps } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Clock, Download, Footprints } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    itinerary: ItineraryDetail;
}>();

const { t } = useI18n();
const { tenantUrl } = useTenantUrl();
const page = usePage<SharedPageProps>();
const tenantName = computed(() => page.props.tenant?.name ?? 'CeliaCity');
const selectedStopId = ref<string | null>(props.itinerary.stops[0]?.id ?? null);

const mapCenter = computed<[number, number]>(() => {
    const first = props.itinerary.stops[0];
    if (first) return [first.latitude, first.longitude];
    return [
        page.props.tenant?.settings.mapCenterLat ?? 37.33,
        page.props.tenant?.settings.mapCenterLng ?? -2.29,
    ];
});

const markers = computed<MapMarker[]>(() =>
    props.itinerary.stops.map((stop, idx) => ({
        id: stop.id,
        lat: stop.latitude,
        lng: stop.longitude,
        title: `${idx + 1}. ${stop.name}`,
        subtitle: stop.summary,
    })),
);

const polyline = computed<[number, number][]>(() =>
    props.itinerary.stops.map((stop) => [stop.latitude, stop.longitude]),
);

function difficultyTone(level: ItineraryDifficulty): 'success' | 'warning' | 'danger' {
    if (level === 'hard') return 'danger';
    if (level === 'moderate') return 'warning';
    return 'success';
}
</script>

<template>
    <Head :title="`${props.itinerary.name} · ${tenantName}`" />

    <TenantLayout>
        <div class="space-y-6">
            <header class="flex flex-col gap-4 border-b border-[var(--cc-border)] pb-6 sm:flex-row sm:items-end sm:justify-between">
                <div class="space-y-2">
                    <Link
                        :href="tenantUrl('/rutas')"
                        class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--cc-muted)] hover:text-[var(--cc-accent)]"
                    >
                        <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>{{ t('itineraries.backToRoutes') }}</span>
                    </Link>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)]">
                            {{ props.itinerary.name }}
                        </h1>
                        <AppBadge :tone="difficultyTone(props.itinerary.difficulty)">
                            {{ t(`itineraries.difficulty.${props.itinerary.difficulty}`) }}
                        </AppBadge>
                    </div>

                    <p class="max-w-2xl text-sm text-[var(--cc-muted)]">
                        {{ props.itinerary.summary }}
                    </p>

                    <div class="flex flex-wrap items-center gap-4 text-xs text-[var(--cc-muted)]">
                        <span class="inline-flex items-center gap-1.5">
                            <Clock class="h-3.5 w-3.5 text-[var(--cc-accent)]" aria-hidden="true" />
                            <span>{{ props.itinerary.durationMinutes }} min</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <Footprints class="h-3.5 w-3.5 text-[var(--cc-accent)]" aria-hidden="true" />
                            <span>{{ props.itinerary.distanceKm.toFixed(1) }} km</span>
                        </span>
                        <span class="font-mono">
                            {{ t('itineraries.stopsCount', { count: props.itinerary.stops.length }) }}
                        </span>
                    </div>
                </div>

                <a
                    :href="tenantUrl(`/rutas/${props.itinerary.slug}/gpx`)"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-[var(--cc-radius)] bg-[var(--cc-accent)] px-4 py-2 text-sm font-medium text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                >
                    <Download class="h-4 w-4" aria-hidden="true" />
                    <span>{{ t('itineraries.downloadGpx') }}</span>
                </a>
            </header>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_360px]">
                <LeafletMap
                    :center="mapCenter"
                    :zoom="14"
                    :markers="markers"
                    :polyline="polyline"
                    :selected-id="selectedStopId"
                    height-class="h-[460px]"
                    :aria-label="props.itinerary.name"
                    @select="selectedStopId = $event"
                />

                <aside class="space-y-3">
                    <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                        {{ t('itineraries.orderedStops') }}
                    </h2>

                    <ol class="space-y-3">
                        <li
                            v-for="(stop, idx) in props.itinerary.stops"
                            :key="stop.id"
                        >
                            <AppCard
                                class="cursor-pointer transition-colors"
                                :class="selectedStopId === stop.id ? 'border-[var(--cc-accent)]' : ''"
                                @click="selectedStopId = stop.id"
                            >
                                <div class="flex items-start gap-3">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[var(--cc-accent)] font-mono text-xs font-semibold text-[var(--cc-accent-ink)]">
                                        {{ idx + 1 }}
                                    </span>
                                    <div class="min-w-0 space-y-1">
                                        <Link
                                            :href="tenantUrl(`/lugares/${stop.slug}`)"
                                            class="block font-semibold text-[var(--cc-ink)] hover:text-[var(--cc-accent)] hover:underline underline-offset-4"
                                        >
                                            {{ stop.name }}
                                        </Link>
                                        <p class="line-clamp-2 text-xs text-[var(--cc-muted)]">
                                            {{ stop.summary }}
                                        </p>
                                    </div>
                                </div>
                            </AppCard>
                        </li>
                    </ol>
                </aside>
            </div>
        </div>
    </TenantLayout>
</template>
