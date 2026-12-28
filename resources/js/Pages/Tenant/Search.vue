<script setup lang="ts">
import AppCard from '@/Components/UI/AppCard.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import type { SharedPageProps } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

interface SearchResults {
    places: Array<{ slug: string; name: string; summary: string }>;
    itineraries: Array<{ slug: string; name: string; summary: string }>;
    events: Array<{ slug: string; title: string; summary: string }>;
    announcements: Array<{ id: string; title: string; severity: string }>;
}

const props = defineProps<{ query: string; results: SearchResults }>();
const { t } = useI18n();
const { tenantUrl } = useTenantUrl();
const page = usePage<SharedPageProps>();
const tenantName = computed(() => page.props.tenant?.name ?? 'CeliaCity');
const term = ref(props.query);

const totalCount = computed(
    () =>
        props.results.places.length +
        props.results.itineraries.length +
        props.results.events.length +
        props.results.announcements.length,
);

function runSearch(): void {
    router.get(tenantUrl('/buscar'), { q: term.value }, { preserveState: false });
}
</script>

<template>
    <Head :title="`${t('search.title')} · ${tenantName}`" />
    <TenantLayout>
        <div class="mx-auto max-w-4xl space-y-6">
            <header class="space-y-3">
                <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)]">{{ t('search.title') }}</h1>
                <form class="flex gap-2" @submit.prevent="runSearch">
                    <input
                        v-model="term"
                        type="search"
                        :placeholder="t('search.placeholder')"
                        class="flex-1 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 py-2.5 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                    >
                    <button
                        type="submit"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-[var(--cc-radius)] bg-[var(--cc-accent)] px-4 py-2.5 text-sm font-medium text-[var(--cc-accent-ink)] hover:bg-[var(--cc-accent-hover)]"
                    >
                        <Search class="h-4 w-4" aria-hidden="true" />
                        <span>{{ t('search.submit') }}</span>
                    </button>
                </form>
            </header>

            <p v-if="props.query && totalCount === 0" class="text-sm text-[var(--cc-muted)]">
                {{ t('search.empty', { q: props.query }) }}
            </p>

            <div v-if="props.results.places.length > 0" class="space-y-3">
                <h2 class="font-display text-lg font-semibold">{{ t('admin.places') }}</h2>
                <AppCard v-for="p in props.results.places" :key="p.slug" class="space-y-1">
                    <Link :href="tenantUrl(`/lugares/${p.slug}`)" class="font-semibold text-[var(--cc-ink)] hover:text-[var(--cc-accent)] hover:underline">{{ p.name }}</Link>
                    <p class="text-xs text-[var(--cc-muted)]">{{ p.summary }}</p>
                </AppCard>
            </div>

            <div v-if="props.results.itineraries.length > 0" class="space-y-3">
                <h2 class="font-display text-lg font-semibold">{{ t('nav.routes') }}</h2>
                <AppCard v-for="it in props.results.itineraries" :key="it.slug" class="space-y-1">
                    <Link :href="tenantUrl(`/rutas/${it.slug}`)" class="font-semibold text-[var(--cc-ink)] hover:text-[var(--cc-accent)] hover:underline">{{ it.name }}</Link>
                    <p class="text-xs text-[var(--cc-muted)]">{{ it.summary }}</p>
                </AppCard>
            </div>

            <div v-if="props.results.events.length > 0" class="space-y-3">
                <h2 class="font-display text-lg font-semibold">{{ t('civic.eventsNav') }}</h2>
                <AppCard v-for="ev in props.results.events" :key="ev.slug" class="space-y-1">
                    <Link :href="tenantUrl('/agenda')" class="font-semibold text-[var(--cc-ink)] hover:text-[var(--cc-accent)] hover:underline">{{ ev.title }}</Link>
                    <p class="text-xs text-[var(--cc-muted)]">{{ ev.summary }}</p>
                </AppCard>
            </div>

            <div v-if="props.results.announcements.length > 0" class="space-y-3">
                <h2 class="font-display text-lg font-semibold">{{ t('civic.announcementsNav') }}</h2>
                <AppCard v-for="ann in props.results.announcements" :key="ann.id">
                    <Link :href="tenantUrl('/avisos')" class="font-semibold text-[var(--cc-ink)] hover:text-[var(--cc-accent)] hover:underline">{{ ann.title }}</Link>
                </AppCard>
            </div>
        </div>
    </TenantLayout>
</template>
