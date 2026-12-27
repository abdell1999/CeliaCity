<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import type { Category, PlaceSummary, SharedPageProps } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, ChevronRight, Layers, MapPin, Sparkles } from 'lucide-vue-next';
import { computed } from 'vue';

const { t } = useI18n();
export interface CategoryShowProps {
    category: Category;
    places: PlaceSummary[];
}

const props = defineProps<CategoryShowProps>();

const page = usePage<SharedPageProps>();
const { tenantUrl } = useTenantUrl();

const tenantName = computed(() => page.props.tenant?.name ?? 'CeliaCity');

const resultCountLabel = computed(() => {
    const count = props.places.length;
    if (count === 1) {
        return '1 lugar publicado';
    }
    return `${count} lugares publicados`;
});
</script>

<template>
    <Head :title="`${props.category.name} · ${tenantName}`">
        <meta
            name="description"
            :content="`Descubre los lugares de la categoría ${props.category.name} en ${tenantName}.`"
        />
    </Head>

    <TenantLayout>
        <div class="space-y-8">
            <nav aria-label="Ruta de navegación" class="text-sm text-[var(--cc-muted)]">
                <ol class="flex flex-wrap items-center gap-1.5">
                    <li>
                        <Link
                            :href="tenantUrl('/')"
                            class="transition-colors hover:text-[var(--cc-accent)]"
                        >
                            Inicio
                        </Link>
                    </li>
                    <li aria-hidden="true">
                        <ChevronRight class="h-3.5 w-3.5" />
                    </li>
                    <li aria-current="page" class="font-medium text-[var(--cc-ink)]">
                        {{ props.category.name }}
                    </li>
                </ol>
            </nav>

            <header class="flex flex-col gap-3 border-b border-[var(--cc-border)] pb-6 sm:flex-row sm:items-end sm:justify-between">
                <div class="space-y-2">
                    <div class="inline-flex items-center gap-2 font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                        <Layers class="h-3.5 w-3.5 text-[var(--cc-accent)]" aria-hidden="true" />
                        <span>Categoría · {{ tenantName }}</span>
                    </div>
                    <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)] sm:text-4xl">
                        {{ props.category.name }}
                    </h1>
                </div>

                <p class="font-mono text-xs text-[var(--cc-muted)]" aria-live="polite">
                    {{ resultCountLabel }}
                </p>
            </header>

            <div
                v-if="props.places.length > 0"
                class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3"
            >
                <article
                    v-for="place in props.places"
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

                        <div
                            v-if="place.isFeatured"
                            class="absolute top-3 left-3 rounded-[var(--cc-radius)] bg-[var(--cc-surface)]/92 backdrop-blur-sm"
                        >
                            <AppBadge variant="accent">
                                <Sparkles class="h-3 w-3" aria-hidden="true" />
                                <span>Destacado</span>
                            </AppBadge>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col p-5">
                        <h2 class="font-display text-lg font-bold tracking-tight text-[var(--cc-ink)]">
                            <Link
                                :href="tenantUrl(`/lugares/${place.slug}`)"
                                class="transition-colors hover:text-[var(--cc-accent)]"
                            >
                                {{ place.name }}
                            </Link>
                        </h2>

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

            <AppCard v-else class="border-dashed text-center">
                <div class="mx-auto flex max-w-sm flex-col items-center gap-3 py-8">
                    <div
                        class="flex h-11 w-11 items-center justify-center rounded-full border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] text-[var(--cc-muted)]"
                        aria-hidden="true"
                    >
                        <MapPin class="h-5 w-5" />
                    </div>
                    <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                        No hay lugares en esta categoría
                    </h2>
                    <p class="text-sm text-[var(--cc-muted)]">
                        Todavía no se ha publicado ningún punto de interés en «{{ props.category.name }}».
                    </p>
                    <Link
                        :href="tenantUrl('/guia')"
                        class="mt-1 inline-flex items-center gap-1.5 rounded-[var(--cc-radius)] border border-transparent bg-[var(--cc-accent)] px-4 py-2 text-sm font-medium text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                    >
                        <ArrowLeft class="h-4 w-4" aria-hidden="true" />
                        <span>Volver a la guía</span>
                    </Link>
                </div>
            </AppCard>
        </div>
    </TenantLayout>
</template>
