<script setup lang="ts">
import AppCard from '@/Components/UI/AppCard.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import type { SharedPageProps } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Calendar, CalendarPlus, MapPin } from 'lucide-vue-next';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';

interface EventItem {
    id: string;
    slug: string;
    title: string;
    summary: string;
    locationName: string | null;
    placeSlug: string | null;
    placeName: string | null;
    startsAt: string;
    endsAt: string | null;
}

const props = defineProps<{ events: EventItem[] }>();
const { t, locale } = useI18n();
const { tenantUrl } = useTenantUrl();
const page = usePage<SharedPageProps>();
const tenantName = computed(() => page.props.tenant?.name ?? 'CeliaCity');

const fmt = computed(() => {
    const lang = locale.value === 'ar' ? 'ar-SA' : locale.value === 'en' ? 'en-GB' : 'es-ES';
    return new Intl.DateTimeFormat(lang, { dateStyle: 'medium', timeStyle: 'short' });
});

function formatDate(raw: string): string {
    const d = new Date(raw.replace(' ', 'T'));
    return Number.isNaN(d.getTime()) ? raw : fmt.value.format(d);
}
</script>

<template>
    <Head :title="`${t('civic.eventsTitle')} · ${tenantName}`" />
    <TenantLayout>
        <div class="space-y-6">
            <header class="space-y-2 border-b border-[var(--cc-border)] pb-5">
                <p class="font-mono text-xs uppercase tracking-wider text-[var(--cc-muted)]">{{ tenantName }}</p>
                <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)]">
                    {{ t('civic.eventsTitle') }}
                </h1>
                <p class="text-sm text-[var(--cc-muted)]">{{ t('civic.eventsSubtitle') }}</p>
            </header>

            <AppCard v-if="props.events.length === 0" class="py-12 text-center">
                <Calendar class="mx-auto mb-3 h-8 w-8 text-[var(--cc-muted)]" aria-hidden="true" />
                <p class="text-sm text-[var(--cc-muted)]">{{ t('civic.eventsEmpty') }}</p>
            </AppCard>

            <div v-else class="grid grid-cols-1 gap-5 md:grid-cols-2">
                <AppCard v-for="ev in props.events" :key="ev.id" class="flex flex-col justify-between gap-4">
                    <div class="space-y-2.5">
                        <p class="inline-flex items-center gap-1.5 font-mono text-xs text-[var(--cc-accent)]">
                            <Calendar class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>{{ formatDate(ev.startsAt) }}</span>
                        </p>
                        <h2 class="font-display text-xl font-semibold text-[var(--cc-ink)]">{{ ev.title }}</h2>
                        <p class="text-sm leading-relaxed text-[var(--cc-muted)]">{{ ev.summary }}</p>
                        <p v-if="ev.locationName || ev.placeName" class="inline-flex items-center gap-1.5 text-xs text-[var(--cc-muted)]">
                            <MapPin class="h-3.5 w-3.5" aria-hidden="true" />
                            <Link v-if="ev.placeSlug" :href="tenantUrl(`/lugares/${ev.placeSlug}`)" class="hover:text-[var(--cc-accent)] hover:underline">
                                {{ ev.placeName || ev.locationName }}
                            </Link>
                            <span v-else>{{ ev.locationName }}</span>
                        </p>
                    </div>
                    <div>
                        <a
                            :href="tenantUrl(`/agenda/${ev.slug}/ics`)"
                            class="inline-flex items-center gap-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] px-3.5 py-2 text-xs font-medium text-[var(--cc-ink)] transition-colors hover:border-[var(--cc-accent)]"
                        >
                            <CalendarPlus class="h-4 w-4 text-[var(--cc-accent)]" aria-hidden="true" />
                            <span>{{ t('civic.addToCalendar') }}</span>
                        </a>
                    </div>
                </AppCard>
            </div>
        </div>
    </TenantLayout>
</template>
