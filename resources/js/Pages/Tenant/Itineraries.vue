<script setup lang="ts">
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import type { ItineraryDifficulty, ItinerarySummary, SharedPageProps } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowRight, Clock, Footprints, MapPin, Route } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    itineraries: ItinerarySummary[];
}>();

const { t } = useI18n();
const { tenantUrl } = useTenantUrl();
const page = usePage<SharedPageProps>();
const tenantName = computed(() => page.props.tenant?.name ?? 'CeliaCity');

function difficultyTone(level: ItineraryDifficulty): 'success' | 'warning' | 'danger' {
    if (level === 'hard') return 'danger';
    if (level === 'moderate') return 'warning';
    return 'success';
}

function difficultyLabel(level: ItineraryDifficulty): string {
    return t(`itineraries.difficulty.${level}`);
}
</script>

<template>
    <Head :title="`${t('itineraries.title')} · ${tenantName}`" />

    <TenantLayout>
        <div class="space-y-8">
            <header class="space-y-2 border-b border-[var(--cc-border)] pb-6">
                <p class="font-mono text-xs uppercase tracking-wider text-[var(--cc-muted)]">
                    {{ tenantName }}
                </p>
                <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)]">
                    {{ t('itineraries.title') }}
                </h1>
                <p class="max-w-2xl text-sm text-[var(--cc-muted)]">
                    {{ t('itineraries.subtitle') }}
                </p>
            </header>

            <AppCard v-if="props.itineraries.length === 0" class="py-12 text-center">
                <Route class="mx-auto mb-3 h-8 w-8 text-[var(--cc-muted)]" aria-hidden="true" />
                <p class="text-sm text-[var(--cc-muted)]">{{ t('itineraries.empty') }}</p>
            </AppCard>

            <div v-else class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <AppCard
                    v-for="item in props.itineraries"
                    :key="item.id"
                    class="flex flex-col justify-between gap-5"
                >
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <AppBadge :tone="difficultyTone(item.difficulty)">
                                {{ difficultyLabel(item.difficulty) }}
                            </AppBadge>
                            <span class="font-mono text-xs text-[var(--cc-muted)]">
                                {{ t('itineraries.stopsCount', { count: item.stopCount }) }}
                            </span>
                        </div>

                        <h2 class="font-display text-xl font-semibold text-[var(--cc-ink)]">
                            {{ item.name }}
                        </h2>
                        <p class="text-sm leading-relaxed text-[var(--cc-muted)]">
                            {{ item.summary }}
                        </p>

                        <div class="flex flex-wrap items-center gap-4 pt-1 text-xs text-[var(--cc-muted)]">
                            <span class="inline-flex items-center gap-1.5">
                                <Clock class="h-3.5 w-3.5 text-[var(--cc-accent)]" aria-hidden="true" />
                                <span>{{ item.durationMinutes }} min</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <Footprints class="h-3.5 w-3.5 text-[var(--cc-accent)]" aria-hidden="true" />
                                <span>{{ item.distanceKm.toFixed(1) }} km</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <MapPin class="h-3.5 w-3.5 text-[var(--cc-accent)]" aria-hidden="true" />
                                <span>{{ item.stopCount }}</span>
                            </span>
                        </div>
                    </div>

                    <div>
                        <Link
                            :href="tenantUrl(`/rutas/${item.slug}`)"
                            class="inline-flex items-center gap-2 rounded-[var(--cc-radius)] bg-[var(--cc-accent)] px-4 py-2 text-sm font-medium text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                        >
                            <span>{{ t('itineraries.viewRoute') }}</span>
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </Link>
                    </div>
                </AppCard>
            </div>
        </div>
    </TenantLayout>
</template>
