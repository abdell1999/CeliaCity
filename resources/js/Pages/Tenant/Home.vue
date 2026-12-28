<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import type { Category, PlaceSummary, SharedPageProps, ThemeKey } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    BookOpen,
    Compass,
    Layers,
    Map as MapIcon,
    MapPin,
    Sparkles,
} from 'lucide-vue-next';
import { computed } from 'vue';

const { t } = useI18n();
export interface TenantHomeProps {
    categories: Category[];
    featuredPlaces: PlaceSummary[];
    recentPlaces: PlaceSummary[];
}

const props = defineProps<TenantHomeProps>();

const page = usePage<SharedPageProps>();
const { tenantUrl } = useTenantUrl();

const tenant = computed(() => page.props.tenant);
const tenantName = computed(() => tenant.value?.name ?? 'CeliaCity');
const theme = computed<ThemeKey>(() => tenant.value?.theme ?? 'editorial');

const pageTitle = computed(() => tenant.value?.settings.seoTitle || tenantName.value);
const metaDescription = computed(
    () =>
        tenant.value?.settings.seoDescription ||
        tenant.value?.settings.shortDescription ||
        tenant.value?.tagline ||
        t('tenant.defaultTagline', { name: tenantName.value }),
);

const coordsLabel = computed(() => {
    const lat = tenant.value?.settings.mapCenterLat;
    const lng = tenant.value?.settings.mapCenterLng;

    if (typeof lat !== 'number' || typeof lng !== 'number') {
        return null;
    }

    const latDir = lat >= 0 ? 'N' : 'S';
    const lngDir = lng >= 0 ? 'E' : 'O';
    return `${Math.abs(lat).toFixed(4)}° ${latDir}, ${Math.abs(lng).toFixed(4)}° ${lngDir}`;
});

const categoriesById = computed(() => {
    const map = new Map<string, Category>();
    for (const category of props.categories) {
        map.set(category.id, category);
    }
    return map;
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

const showHistoryBlock = computed(() => {
    const history = tenant.value?.settings.history?.trim() ?? '';
    const longDesc = tenant.value?.settings.longDescription?.trim() ?? '';
    return history !== '' && history !== longDesc;
});

const hasEditorialSection = computed(() => {
    const longDesc = tenant.value?.settings.longDescription?.trim() ?? '';
    return longDesc !== '' || showHistoryBlock.value;
});
</script>

<template>
    <Head :title="pageTitle">
        <meta name="description" :content="metaDescription" />
    </Head>

    <TenantLayout>
        <div class="space-y-12 sm:space-y-16">
            <!-- EDITORIAL HERO -->
            <section
                v-if="theme === 'editorial'"
                aria-labelledby="tenant-hero-heading"
                class="overflow-hidden rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)]"
            >
                <div class="p-6 sm:p-10">
                    <p
                        class="mb-4 inline-flex items-center gap-2 font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase"
                    >
                        <span
                            class="inline-block h-1.5 w-1.5 rounded-full bg-[var(--cc-accent)]"
                            aria-hidden="true"
                        />
                        <span>Edición editorial · Guía municipal</span>
                    </p>

                    <h1
                        id="tenant-hero-heading"
                        class="max-w-3xl font-display text-4xl font-bold tracking-tight text-[var(--cc-ink)] sm:text-5xl sm:leading-[1.08]"
                    >
                        {{ tenantName }}
                    </h1>

                    <p
                        v-if="tenant?.tagline"
                        class="mt-3 text-lg font-medium text-[var(--cc-accent)]"
                    >
                        {{ tenant.tagline }}
                    </p>

                    <p
                        v-if="tenant?.settings.shortDescription"
                        class="mt-4 max-w-2xl text-base leading-relaxed text-[var(--cc-muted)]"
                    >
                        {{ tenant.settings.shortDescription }}
                    </p>

                    <div class="mt-7 flex flex-wrap items-center gap-3">
                        <Link
                            :href="tenantUrl('/guia')"
                            class="inline-flex items-center gap-2 rounded-[var(--cc-radius)] border border-transparent bg-[var(--cc-accent)] px-4 py-2.5 text-sm font-medium text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                        >
                            <MapIcon class="h-4 w-4" aria-hidden="true" />
                            <span>Abrir guía interactiva</span>
                        </Link>
                        <Link
                            :href="tenantUrl('/contacto')"
                            class="inline-flex items-center gap-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 py-2.5 text-sm font-medium text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                        >
                            <span>Contactar</span>
                        </Link>
                    </div>
                </div>

                <dl
                    class="grid grid-cols-1 divide-y divide-[var(--cc-border)] border-t border-[var(--cc-border)] bg-[var(--cc-surface-muted)] font-mono text-xs sm:grid-cols-3 sm:divide-x sm:divide-y-0"
                >
                    <div class="flex items-center justify-between gap-3 px-6 py-3.5 sm:block">
                        <dt class="text-[var(--cc-muted)] uppercase">{{ t('tenant.categories') }}</dt>
                        <dd class="text-sm font-semibold text-[var(--cc-ink)] sm:mt-1">
                            {{ String(props.categories.length).padStart(2, '0') }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-6 py-3.5 sm:block">
                        <dt class="text-[var(--cc-muted)] uppercase">Destacados</dt>
                        <dd class="text-sm font-semibold text-[var(--cc-ink)] sm:mt-1">
                            {{ String(props.featuredPlaces.length).padStart(2, '0') }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 px-6 py-3.5 sm:block">
                        <dt class="text-[var(--cc-muted)] uppercase">Coordenadas</dt>
                        <dd class="truncate text-sm font-semibold text-[var(--cc-ink)] sm:mt-1">
                            {{ coordsLabel ?? '—' }}
                        </dd>
                    </div>
                </dl>
            </section>

            <!-- PATRIMONIO HERO -->
            <section
                v-else-if="theme === 'patrimonio'"
                aria-labelledby="tenant-hero-heading"
                class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1.25fr)_minmax(280px,0.75fr)] lg:items-stretch"
            >
                <div
                    class="flex flex-col justify-between rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] p-7 sm:p-10"
                >
                    <div class="space-y-4">
                        <p
                            class="inline-flex items-center gap-2 text-xs font-semibold tracking-[0.14em] text-[var(--cc-accent)] uppercase"
                        >
                            <BookOpen class="h-3.5 w-3.5" aria-hidden="true" />
                            <span>Patrimonio y memoria local</span>
                        </p>

                        <h1
                            id="tenant-hero-heading"
                            class="font-[var(--cc-font-display)] text-4xl font-bold tracking-tight text-[var(--cc-ink)] sm:text-5xl sm:leading-[1.06]"
                        >
                            {{ tenantName }}
                        </h1>

                        <p
                            v-if="tenant?.tagline"
                            class="font-[var(--cc-font-display)] text-xl italic text-[var(--cc-muted)]"
                        >
                            {{ tenant.tagline }}
                        </p>

                        <p
                            v-if="tenant?.settings.shortDescription"
                            class="max-w-xl text-base leading-relaxed text-[var(--cc-muted)]"
                        >
                            {{ tenant.settings.shortDescription }}
                        </p>
                    </div>

                    <div class="mt-8 flex flex-wrap items-center gap-3 border-t border-[var(--cc-border)] pt-6">
                        <Link
                            :href="tenantUrl('/guia')"
                            class="inline-flex items-center gap-2 rounded-[var(--cc-radius)] border border-transparent bg-[var(--cc-accent)] px-5 py-2.5 text-sm font-medium text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                        >
                            <span>Recorrer la guía</span>
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </Link>
                        <Link
                            :href="tenantUrl('/contacto')"
                            class="inline-flex items-center gap-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 py-2.5 text-sm font-medium text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                        >
                            <span>Contacto municipal</span>
                        </Link>
                    </div>
                </div>

                <aside
                    class="flex flex-col justify-between gap-6 rounded-[var(--cc-radius)] border border-[var(--cc-border)] p-6 sm:p-8"
                    :style="{
                        backgroundColor:
                            'color-mix(in srgb, var(--cc-accent) 7%, var(--cc-surface-muted))',
                    }"
                >
                    <div class="space-y-3">
                        <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-accent)] uppercase">
                            Crónica breve
                        </p>
                        <h2 class="font-[var(--cc-font-display)] text-xl font-semibold text-[var(--cc-ink)]">
                            {{ t('tenant.livingHistory', { name: tenantName }) }}
                        </h2>
                        <p class="line-clamp-6 text-sm leading-relaxed text-[var(--cc-muted)]">
                            {{
                                tenant?.settings.history ||
                                tenant?.settings.longDescription ||
                                `Descubre los rincones, monumentos y tradiciones que definen la identidad de ${tenantName}.`
                            }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between border-t border-[var(--cc-border)] pt-4 font-mono text-xs text-[var(--cc-muted)]">
                        <span>{{ props.categories.length }} categorías</span>
                        <span>{{ props.featuredPlaces.length }} destacados</span>
                    </div>
                </aside>
            </section>

            <!-- ATLAS HERO -->
            <section
                v-else
                aria-labelledby="tenant-hero-heading"
                class="relative overflow-hidden rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] p-6 sm:p-8"
                :style="{
                    backgroundImage:
                        'radial-gradient(color-mix(in srgb, var(--cc-accent) 22%, transparent) 1px, transparent 1px)',
                    backgroundSize: '20px 20px',
                }"
            >
                <div
                    class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between"
                >
                    <div class="max-w-2xl space-y-3 rounded-[var(--cc-radius)] bg-[var(--cc-surface)]/92 p-1 backdrop-blur-[2px]">
                        <div class="flex flex-wrap items-center gap-2">
                            <AppBadge variant="accent" class="font-mono">
                                <Compass class="h-3 w-3" aria-hidden="true" />
                                <span>Atlas cartográfico</span>
                            </AppBadge>
                            <span
                                v-if="coordsLabel"
                                class="inline-flex items-center rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-2.5 py-0.5 font-mono text-xs text-[var(--cc-muted)]"
                            >
                                {{ coordsLabel }}
                            </span>
                        </div>

                        <h1
                            id="tenant-hero-heading"
                            class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)] sm:text-4xl"
                        >
                            {{ tenantName }}
                        </h1>

                        <p
                            v-if="tenant?.tagline || tenant?.settings.shortDescription"
                            class="text-sm leading-relaxed text-[var(--cc-muted)] sm:text-base"
                        >
                            {{ tenant?.settings.shortDescription || tenant?.tagline }}
                        </p>
                    </div>

                    <div class="flex shrink-0 flex-col gap-2.5 sm:flex-row lg:flex-col">
                        <Link
                            :href="tenantUrl('/guia')"
                            class="inline-flex items-center justify-center gap-2 rounded-[var(--cc-radius)] border border-transparent bg-[var(--cc-accent)] px-5 py-3 text-sm font-semibold text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                        >
                            <MapIcon class="h-4 w-4" aria-hidden="true" />
                            <span>{{ t('tenant.exploreMap') }}</span>
                            <ArrowRight class="h-4 w-4" aria-hidden="true" />
                        </Link>
                        <Link
                            :href="tenantUrl('/rutas')"
                            class="inline-flex items-center justify-center gap-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 py-2 text-sm font-medium text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                        >
                            <span>{{ t('itineraries.viewRoutesCta') }}</span>
                        </Link>
                        <Link
                            :href="tenantUrl('/contacto')"
                            class="inline-flex items-center justify-center gap-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 py-2 text-sm font-medium text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                        >
                            <span>{{ t('tenant.sendInquiry') }}</span>
                        </Link>
                    </div>
                </div>
            </section>

            <!-- CATEGORIES STRIP -->
            <section
                v-if="props.categories.length > 0"
                aria-labelledby="categories-heading"
                class="space-y-4"
            >
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                            {{ t('tenant.exploreByTopic') }}
                        </p>
                        <h2
                            id="categories-heading"
                            class="mt-1 font-display text-xl font-bold tracking-tight text-[var(--cc-ink)]"
                        >
                            {{ t('tenant.categories') }}
                        </h2>
                    </div>
                    <Link
                        :href="tenantUrl('/guia')"
                        class="inline-flex items-center gap-1 text-sm font-medium text-[var(--cc-accent)] hover:text-[var(--cc-accent-hover)]"
                    >
                        <span>Ver todo en el mapa</span>
                        <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                    </Link>
                </div>

                <ul class="flex flex-wrap gap-2.5">
                    <li v-for="cat in props.categories" :key="cat.id">
                        <Link
                            :href="tenantUrl(`/categorias/${cat.slug}`)"
                            class="inline-flex items-center gap-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3.5 py-2 text-sm font-medium text-[var(--cc-ink)] transition-colors hover:border-[var(--cc-accent)] hover:text-[var(--cc-accent)]"
                        >
                            <Layers class="h-3.5 w-3.5 text-[var(--cc-accent)]" aria-hidden="true" />
                            <span>{{ cat.name }}</span>
                        </Link>
                    </li>
                </ul>
            </section>

            <!-- FEATURED PLACES -->
            <section
                v-if="props.featuredPlaces.length > 0"
                aria-labelledby="featured-heading"
                class="space-y-6"
            >
                <div class="flex flex-wrap items-end justify-between gap-3 border-b border-[var(--cc-border)] pb-4">
                    <div>
                        <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                            Selección municipal
                        </p>
                        <h2
                            id="featured-heading"
                            class="mt-1 font-display text-2xl font-bold tracking-tight text-[var(--cc-ink)]"
                        >
                            {{ t('tenant.featuredPlaces') }}
                        </h2>
                    </div>
                    <span class="font-mono text-xs text-[var(--cc-muted)]">
                        {{ String(props.featuredPlaces.length).padStart(2, '0') }}
                        {{ props.featuredPlaces.length === 1 ? 'lugar' : 'lugares' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="place in props.featuredPlaces"
                        :key="place.id"
                        class="group flex flex-col overflow-hidden rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] transition-colors hover:border-[var(--cc-accent)]"
                    >
                        <div class="relative aspect-[16/10] overflow-hidden border-b border-[var(--cc-border)] bg-[var(--cc-surface-muted)]">
                            <img
                                v-if="place.coverUrl"
                                :src="place.coverUrl"
                                :alt="place.name"
                                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]"
                                loading="lazy"
                            />
                            <div
                                v-else
                                class="flex h-full w-full items-center justify-center p-6"
                                :style="{
                                    backgroundImage:
                                        'radial-gradient(color-mix(in srgb, var(--cc-accent) 26%, transparent) 1px, transparent 1px)',
                                    backgroundSize: '18px 18px',
                                    backgroundColor:
                                        'color-mix(in srgb, var(--cc-accent) 8%, var(--cc-surface-muted))',
                                }"
                                aria-hidden="true"
                            >
                                <div
                                    class="flex h-12 w-12 items-center justify-center rounded-[var(--cc-radius)] border bg-[var(--cc-surface)]"
                                    :style="{
                                        borderColor: 'color-mix(in srgb, var(--cc-accent) 35%, transparent)',
                                        color: 'var(--cc-accent)',
                                    }"
                                >
                                    <MapPin class="h-5 w-5" />
                                </div>
                            </div>

                            <div class="absolute top-3 left-3 rounded-[var(--cc-radius)] bg-[var(--cc-surface)]/92 backdrop-blur-sm">
                                <AppBadge variant="accent">
                                    <Sparkles class="h-3 w-3" aria-hidden="true" />
                                    <span>Destacado</span>
                                </AppBadge>
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col p-5">
                            <div
                                v-if="placeCategories(place).length > 0"
                                class="mb-2 flex flex-wrap gap-1.5"
                            >
                                <AppBadge
                                    v-for="cat in placeCategories(place).slice(0, 2)"
                                    :key="cat.id"
                                    variant="neutral"
                                >
                                    {{ cat.name }}
                                </AppBadge>
                            </div>

                            <h3 class="font-display text-lg font-bold tracking-tight text-[var(--cc-ink)]">
                                <Link
                                    :href="tenantUrl(`/lugares/${place.slug}`)"
                                    class="transition-colors hover:text-[var(--cc-accent)]"
                                >
                                    {{ place.name }}
                                </Link>
                            </h3>

                            <p class="mt-2 line-clamp-3 flex-1 text-sm leading-relaxed text-[var(--cc-muted)]">
                                {{ place.summary }}
                            </p>

                            <div class="mt-5 border-t border-[var(--cc-border)] pt-3.5">
                                <Link
                                    :href="tenantUrl(`/lugares/${place.slug}`)"
                                    class="inline-flex items-center gap-1.5 text-sm font-semibold text-[var(--cc-ink)] transition-colors group-hover:text-[var(--cc-accent)]"
                                >
                                    <span>{{ t('common.viewPlace') }}</span>
                                    <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
                                </Link>
                            </div>
                        </div>
                    </article>
                </div>
            </section>

            <!-- RECENT PLACES -->
            <section
                v-if="props.recentPlaces.length > 0"
                aria-labelledby="recent-heading"
                class="space-y-6"
            >
                <div class="flex flex-wrap items-end justify-between gap-3 border-b border-[var(--cc-border)] pb-4">
                    <div>
                        <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                            Directorio actualizado
                        </p>
                        <h2
                            id="recent-heading"
                            class="mt-1 font-display text-2xl font-bold tracking-tight text-[var(--cc-ink)]"
                        >
                            Lugares recientes
                        </h2>
                    </div>
                    <Link
                        :href="tenantUrl('/guia')"
                        class="inline-flex items-center gap-1 text-sm font-medium text-[var(--cc-accent)] hover:text-[var(--cc-accent-hover)]"
                    >
                        <span>Ver guía completa</span>
                        <ArrowRight class="h-3.5 w-3.5" aria-hidden="true" />
                    </Link>
                </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <article
                        v-for="place in props.recentPlaces"
                        :key="place.id"
                        class="group flex flex-col overflow-hidden rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] transition-colors hover:border-[var(--cc-accent)]"
                    >
                        <Link
                            :href="tenantUrl(`/lugares/${place.slug}`)"
                            class="flex flex-1 flex-col p-5"
                        >
                            <div class="flex items-start gap-3.5">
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
                                    <h3 class="font-display text-base font-semibold leading-snug text-[var(--cc-ink)] transition-colors group-hover:text-[var(--cc-accent)]">
                                        {{ place.name }}
                                    </h3>
                                    <p class="line-clamp-2 text-sm leading-relaxed text-[var(--cc-muted)]">
                                        {{ place.summary }}
                                    </p>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center justify-between border-t border-[var(--cc-border)]/70 pt-3 text-xs">
                                <span class="truncate text-[var(--cc-muted)]">
                                    {{ placeCategories(place)[0]?.name ?? 'Punto de interés' }}
                                </span>
                                <span class="inline-flex shrink-0 items-center gap-1 font-semibold text-[var(--cc-accent)]">
                                    <span>{{ t('common.explore') }}</span>
                                    <ArrowRight class="h-3 w-3" aria-hidden="true" />
                                </span>
                            </div>
                        </Link>
                    </article>
                </div>
            </section>

            <!-- EMPTY STATE WHEN NO PLACES AT ALL -->
            <AppCard
                v-if="props.featuredPlaces.length === 0 && props.recentPlaces.length === 0"
                class="border-dashed text-center"
            >
                <div class="mx-auto flex max-w-sm flex-col items-center gap-3 py-6">
                    <div
                        class="flex h-11 w-11 items-center justify-center rounded-full border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] text-[var(--cc-muted)]"
                        aria-hidden="true"
                    >
                        <Compass class="h-5 w-5" />
                    </div>
                    <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                        Guía en preparación
                    </h2>
                    <p class="text-sm text-[var(--cc-muted)]">
                        Aún no hay lugares publicados en {{ tenantName }}. Vuelve pronto o consulta el mapa general.
                    </p>
                    <Link
                        :href="tenantUrl('/guia')"
                        class="mt-1 inline-flex items-center gap-1.5 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 py-2 text-sm font-medium text-[var(--cc-ink)] hover:bg-[var(--cc-surface-muted)]"
                    >
                        <span>Ir a la guía</span>
                        <ArrowRight class="h-4 w-4" aria-hidden="true" />
                    </Link>
                </div>
            </AppCard>

            <!-- TOWN EDITORIAL / HISTORY BLOCK -->
            <section
                v-if="hasEditorialSection"
                aria-labelledby="about-heading"
                class="grid grid-cols-1 gap-6 border-t border-[var(--cc-border)] pt-12 sm:pt-14"
                :class="showHistoryBlock && tenant?.settings.longDescription ? 'lg:grid-cols-2' : ''"
            >
                <AppCard v-if="tenant?.settings.longDescription" class="space-y-3">
                    <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                        Sobre el municipio
                    </p>
                    <h2
                        id="about-heading"
                        class="font-display text-2xl font-bold tracking-tight text-[var(--cc-ink)]"
                    >
                        Conoce {{ tenantName }}
                    </h2>
                    <p class="whitespace-pre-line text-sm leading-7 text-[var(--cc-muted)] sm:text-base">
                        {{ tenant.settings.longDescription }}
                    </p>
                </AppCard>

                <AppCard
                    v-if="showHistoryBlock || (!tenant?.settings.longDescription && tenant?.settings.history)"
                    class="space-y-3"
                >
                    <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-accent)] uppercase">
                        {{ t('tenant.historyTitle') }}
                    </p>
                    <h2
                        :id="!tenant?.settings.longDescription ? 'about-heading' : undefined"
                        class="font-display text-2xl font-bold tracking-tight text-[var(--cc-ink)]"
                    >
                        Raíces y patrimonio
                    </h2>
                    <p class="whitespace-pre-line text-sm leading-7 text-[var(--cc-muted)] sm:text-base">
                        {{ tenant?.settings.history }}
                    </p>
                </AppCard>
            </section>
        </div>
    </TenantLayout>
</template>
