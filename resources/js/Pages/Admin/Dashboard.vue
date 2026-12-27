<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import AppCard from '@/Components/UI/AppCard.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { AdminDashboardStats, SharedPageProps } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Archive,
    ArrowUpRight,
    CheckCircle2,
    FileEdit,
    FolderTree,
    Images,
    MapPin,
    MessageSquare,
    Plus,
    Upload,
} from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps<{
    stats: AdminDashboardStats;
}>();

const page = usePage<SharedPageProps>();
const { tenantUrl } = useTenantUrl();

const tenantName = computed(() => page.props.tenant?.name ?? 'CeliaCity');

const totalPlaces = computed(
    () => props.stats.publishedPlaces + props.stats.draftPlaces + props.stats.archivedPlaces,
);

const statCards = computed(() => [
    {
        label: 'Publicados',
        value: props.stats.publishedPlaces,
        description: 'Lugares visibles en la guía pública',
        href: tenantUrl('/admin/lugares?estado=published'),
        icon: CheckCircle2,
        tone: 'var(--cc-success)',
    },
    {
        label: 'Borradores',
        value: props.stats.draftPlaces,
        description: 'Lugares pendientes de publicación',
        href: tenantUrl('/admin/lugares?estado=draft'),
        icon: FileEdit,
        tone: 'var(--cc-warning)',
    },
    {
        label: 'Archivados',
        value: props.stats.archivedPlaces,
        description: 'Lugares retirados de la guía',
        href: tenantUrl('/admin/lugares?estado=archived'),
        icon: Archive,
        tone: 'var(--cc-muted)',
    },
    {
        label: 'Categorías',
        value: props.stats.categories,
        description: 'Clasificaciones del catálogo local',
        href: tenantUrl('/admin/categorias'),
        icon: FolderTree,
        tone: 'var(--cc-accent)',
    },
    {
        label: 'Recursos',
        value: props.stats.mediaAssets,
        description: 'Imágenes y archivos multimedia',
        href: tenantUrl('/admin/recursos'),
        icon: Images,
        tone: 'var(--cc-accent)',
    },
    {
        label: 'Comentarios pendientes',
        value: props.stats.pendingComments,
        description: 'Aportaciones por moderar',
        href: tenantUrl('/admin/comentarios'),
        icon: MessageSquare,
        tone: props.stats.pendingComments > 0 ? 'var(--cc-warning)' : 'var(--cc-muted)',
    },
]);
const { t } = useI18n();
</script>

<template>
    <Head :title="`Panel · ${tenantName}`" />

    <AdminLayout>
        <div class="space-y-8">
            <header class="flex flex-col gap-4 border-b border-[var(--cc-border)] pb-6 sm:flex-row sm:items-end sm:justify-between">
                <div class="space-y-1.5">
                    <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                        Panel editorial · {{ tenantName }}
                    </p>
                    <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)]">
                        Resumen
                    </h1>
                    <p class="text-sm text-[var(--cc-muted)]">
                        {{ totalPlaces }} {{ totalPlaces === 1 ? 'lugar registrado' : 'lugares registrados' }} en el catálogo municipal.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="tenantUrl('/admin/lugares/crear')"
                        class="inline-flex items-center gap-2 rounded-[var(--cc-radius)] border border-transparent bg-[var(--cc-accent)] px-4 py-2 text-sm font-medium whitespace-nowrap text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                    >
                        <Plus class="h-4 w-4" aria-hidden="true" />
                        <span>{{ t('adminPages.newPlace') }}</span>
                    </Link>
                    <Link
                        :href="tenantUrl('/guia')"
                        class="inline-flex items-center gap-1.5 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3.5 py-2 text-sm font-medium whitespace-nowrap text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                    >
                        <span>Ver guía pública</span>
                        <ArrowUpRight class="h-4 w-4" aria-hidden="true" />
                    </Link>
                </div>
            </header>

            <section aria-label="Métricas del municipio">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <Link
                        v-for="card in statCards"
                        :key="card.label"
                        :href="card.href"
                        class="group block rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] p-5 transition-colors hover:border-[var(--cc-accent)] hover:bg-[var(--cc-surface-muted)]"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <span class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                                {{ card.label }}
                            </span>
                            <span
                                class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[var(--cc-radius)]"
                                :style="{
                                    color: card.tone,
                                    backgroundColor: `color-mix(in srgb, ${card.tone} 12%, transparent)`,
                                }"
                                aria-hidden="true"
                            >
                                <component :is="card.icon" class="h-4 w-4" />
                            </span>
                        </div>

                        <p class="mt-3 font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)] tabular-nums">
                            {{ card.value }}
                        </p>

                        <div class="mt-2 flex items-center justify-between gap-2">
                            <span class="text-xs text-[var(--cc-muted)]">
                                {{ card.description }}
                            </span>
                            <ArrowUpRight
                                class="h-4 w-4 shrink-0 text-[var(--cc-muted)] transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-[var(--cc-accent)]"
                                aria-hidden="true"
                            />
                        </div>
                    </Link>
                </div>
            </section>

            <AppCard class="space-y-4">
                <div class="space-y-1">
                    <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                        {{ t('adminPages.quickActions') }}
                    </h2>
                    <p class="text-sm text-[var(--cc-muted)]">
                        Atajos frecuentes para mantener la guía actualizada.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <Link
                        :href="tenantUrl('/admin/lugares/crear')"
                        class="inline-flex items-center justify-center gap-2 rounded-[var(--cc-radius)] border border-transparent bg-[var(--cc-accent)] px-4 py-2.5 text-sm font-medium text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                    >
                        <MapPin class="h-4 w-4" aria-hidden="true" />
                        <span>{{ t('adminPages.newPlace') }}</span>
                    </Link>

                    <Link
                        :href="tenantUrl('/admin/comentarios')"
                        class="inline-flex items-center justify-center gap-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 py-2.5 text-sm font-medium text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                    >
                        <MessageSquare class="h-4 w-4" aria-hidden="true" />
                        <span>Moderar comentarios</span>
                    </Link>

                    <Link
                        :href="tenantUrl('/admin/recursos')"
                        class="inline-flex items-center justify-center gap-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 py-2.5 text-sm font-medium text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                    >
                        <Upload class="h-4 w-4" aria-hidden="true" />
                        <span>Subir imagen</span>
                    </Link>

                    <Link
                        :href="tenantUrl('/guia')"
                        class="inline-flex items-center justify-center gap-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 py-2.5 text-sm font-medium text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                    >
                        <ArrowUpRight class="h-4 w-4" aria-hidden="true" />
                        <span>Ver guía pública</span>
                    </Link>
                </div>
            </AppCard>
        </div>
    </AdminLayout>
</template>
