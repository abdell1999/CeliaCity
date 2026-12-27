<script setup lang="ts">
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import PlaceStatusBadge from '@/Components/UI/PlaceStatusBadge.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { Category, PlaceStatus, PlaceSummary, SharedPageProps } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowUpRight,
    Pencil,
    Plus,
    Search,
    Star,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';

type StatusFilter = 'all' | PlaceStatus;

const props = defineProps<{
    places: PlaceSummary[];
    categories: Category[];
}>();

const page = usePage<SharedPageProps>();
const { tenantUrl } = useTenantUrl();

const tenantName = computed(() => page.props.tenant?.name ?? 'CeliaCity');

const domainError = computed(() => {
    const errors = page.props.errors as Record<string, string | undefined> | undefined;
    return errors?.domain ?? null;
});

function readInitialStatus(): StatusFilter {
    const queryString = page.url.split('?')[1] ?? '';
    const params = new URLSearchParams(queryString);
    const raw = params.get('estado');
    if (raw === 'published' || raw === 'draft' || raw === 'archived') {
        return raw;
    }
    return 'all';
}

const searchQuery = ref('');
const statusFilter = ref<StatusFilter>(readInitialStatus());
const busyPlaceId = ref<string | null>(null);
const deleteTarget = ref<PlaceSummary | null>(null);
const deleting = ref(false);

const categoryMap = computed(() => {
    const map = new Map<string, Category>();
    for (const category of props.categories) {
        map.set(category.id, category);
    }
    return map;
});

const statusOptions: Array<{ value: StatusFilter; label: string }> = [
    { value: 'all', label: 'Todos' },
    { value: 'published', label: 'Publicados' },
    { value: 'draft', label: 'Borradores' },
    { value: 'archived', label: 'Archivados' },
];

const filteredPlaces = computed(() => {
    const normalized = searchQuery.value.trim().toLowerCase();

    return props.places.filter((place) => {
        if (statusFilter.value !== 'all' && place.status !== statusFilter.value) {
            return false;
        }

        if (normalized === '') {
            return true;
        }

        const matchesName = place.name.toLowerCase().includes(normalized);
        const matchesSlug = place.slug.toLowerCase().includes(normalized);
        const matchesCategory = place.categoryIds.some((id) =>
            (categoryMap.value.get(id)?.name ?? '').toLowerCase().includes(normalized),
        );

        return matchesName || matchesSlug || matchesCategory;
    });
});

function placeCategories(place: PlaceSummary): Category[] {
    return place.categoryIds
        .map((id) => categoryMap.value.get(id))
        .filter((category): category is Category => category !== undefined);
}

function changeStatus(place: PlaceSummary, nextStatus: PlaceStatus): void {
    busyPlaceId.value = place.id;
    router.patch(
        tenantUrl(`/admin/lugares/${place.id}/estado`),
        { status: nextStatus },
        {
            preserveScroll: true,
            onFinish: () => {
                busyPlaceId.value = null;
            },
        },
    );
}

function openDeleteModal(place: PlaceSummary): void {
    deleteTarget.value = place;
}

function closeDeleteModal(): void {
    if (deleting.value) {
        return;
    }
    deleteTarget.value = null;
}

function confirmDelete(): void {
    if (!deleteTarget.value) {
        return;
    }

    deleting.value = true;
    const id = deleteTarget.value.id;

    router.delete(tenantUrl(`/admin/lugares/${id}`), {
        preserveScroll: true,
        onFinish: () => {
            deleting.value = false;
            deleteTarget.value = null;
        },
    });
}
</script>

<template>
    <Head :title="`Lugares · Panel · ${tenantName}`" />

    <AdminLayout>
        <div class="space-y-6">
            <header class="flex flex-col gap-4 border-b border-[var(--cc-border)] pb-6 sm:flex-row sm:items-end sm:justify-between">
                <div class="space-y-1.5">
                    <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                        Catálogo · {{ tenantName }}
                    </p>
                    <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)]">
                        Lugares
                    </h1>
                    <p class="text-sm text-[var(--cc-muted)]">
                        Gestiona el estado editorial, la ubicación y las categorías de cada lugar.
                    </p>
                </div>

                <Link
                    :href="tenantUrl('/admin/lugares/crear')"
                    class="inline-flex items-center justify-center gap-2 rounded-[var(--cc-radius)] border border-transparent bg-[var(--cc-accent)] px-4 py-2 text-sm font-medium whitespace-nowrap text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                >
                    <Plus class="h-4 w-4" aria-hidden="true" />
                    <span>Nuevo lugar</span>
                </Link>
            </header>

            <div
                v-if="domainError"
                role="alert"
                class="flex items-start gap-2.5 rounded-[var(--cc-radius)] border px-4 py-3 text-sm font-medium text-[var(--cc-danger)]"
                style="
                    border-color: color-mix(in srgb, var(--cc-danger) 35%, transparent);
                    background-color: color-mix(in srgb, var(--cc-danger) 10%, transparent);
                "
            >
                <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
                <span>{{ domainError }}</span>
            </div>

            <AppCard class="space-y-4" :padded="false">
                <div class="flex flex-col gap-3 border-b border-[var(--cc-border)] p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="relative flex-1 sm:max-w-sm">
                        <label for="places-search" class="sr-only">Buscar lugares</label>
                        <Search
                            class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[var(--cc-muted)]"
                            aria-hidden="true"
                        />
                        <input
                            id="places-search"
                            v-model="searchQuery"
                            type="search"
                            placeholder="Buscar por nombre, slug o categoría…"
                            class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] py-2 pr-3 pl-9 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                        />
                    </div>

                    <div
                        role="group"
                        aria-label="Filtrar por estado"
                        class="flex flex-wrap items-center gap-1"
                    >
                        <button
                            v-for="option in statusOptions"
                            :key="option.value"
                            type="button"
                            :aria-pressed="statusFilter === option.value"
                            class="cursor-pointer rounded-[var(--cc-radius)] border px-3 py-1.5 text-xs font-medium transition-colors"
                            :class="
                                statusFilter === option.value
                                    ? 'border-transparent bg-[var(--cc-accent)] text-[var(--cc-accent-ink)]'
                                    : 'border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                            "
                            @click="statusFilter = option.value"
                        >
                            {{ option.label }}
                        </button>
                    </div>
                </div>

                <div v-if="filteredPlaces.length === 0" class="p-8 text-center">
                    <p class="text-sm font-medium text-[var(--cc-ink)]">
                        No se encontraron lugares con los filtros actuales.
                    </p>
                    <p class="mt-1 text-xs text-[var(--cc-muted)]">
                        Prueba con otra búsqueda o crea un nuevo lugar en el catálogo.
                    </p>
                </div>

                <div v-else class="overflow-x-auto">
                    <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                        <caption class="sr-only">
                            Listado de lugares de {{ tenantName }}
                        </caption>
                        <thead>
                            <tr class="border-b border-[var(--cc-border)] bg-[var(--cc-surface-muted)]/60">
                                <th
                                    scope="col"
                                    class="px-4 py-3 font-mono text-[11px] font-medium tracking-wider text-[var(--cc-muted)] uppercase"
                                >
                                    Lugar
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 font-mono text-[11px] font-medium tracking-wider text-[var(--cc-muted)] uppercase"
                                >
                                    Estado
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 font-mono text-[11px] font-medium tracking-wider text-[var(--cc-muted)] uppercase"
                                >
                                    Categorías
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 font-mono text-[11px] font-medium tracking-wider text-[var(--cc-muted)] uppercase"
                                >
                                    Transiciones
                                </th>
                                <th
                                    scope="col"
                                    class="px-4 py-3 text-right font-mono text-[11px] font-medium tracking-wider text-[var(--cc-muted)] uppercase"
                                >
                                    Acciones
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--cc-border)]">
                            <tr
                                v-for="place in filteredPlaces"
                                :key="place.id"
                                class="align-top transition-colors hover:bg-[var(--cc-surface-muted)]/40"
                            >
                                <td class="px-4 py-3.5">
                                    <div class="flex items-start gap-2">
                                        <Star
                                            v-if="place.isFeatured"
                                            class="mt-0.5 h-4 w-4 shrink-0 fill-[var(--cc-warning)] text-[var(--cc-warning)]"
                                            aria-label="Lugar destacado"
                                        />
                                        <div class="min-w-0">
                                            <Link
                                                :href="tenantUrl(`/admin/lugares/${place.id}/editar`)"
                                                class="font-medium text-[var(--cc-ink)] transition-colors hover:text-[var(--cc-accent)]"
                                            >
                                                {{ place.name }}
                                            </Link>
                                            <p class="mt-0.5 font-mono text-xs text-[var(--cc-muted)]">
                                                /{{ place.slug }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-3.5">
                                    <PlaceStatusBadge :status="place.status" />
                                </td>

                                <td class="px-4 py-3.5">
                                    <div
                                        v-if="placeCategories(place).length > 0"
                                        class="flex flex-wrap gap-1"
                                    >
                                        <AppBadge
                                            v-for="cat in placeCategories(place)"
                                            :key="cat.id"
                                            variant="neutral"
                                        >
                                            {{ cat.name }}
                                        </AppBadge>
                                    </div>
                                    <span v-else class="text-xs text-[var(--cc-muted)]">
                                        Sin categoría
                                    </span>
                                </td>

                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <AppButton
                                            v-if="place.status === 'draft'"
                                            size="sm"
                                            variant="secondary"
                                            :disabled="busyPlaceId === place.id"
                                            :loading="busyPlaceId === place.id"
                                            @click="changeStatus(place, 'published')"
                                        >
                                            Publicar
                                        </AppButton>
                                        <AppButton
                                            v-if="place.status === 'published' || place.status === 'archived'"
                                            size="sm"
                                            variant="secondary"
                                            :disabled="busyPlaceId === place.id"
                                            @click="changeStatus(place, 'draft')"
                                        >
                                            Pasar a borrador
                                        </AppButton>
                                        <AppButton
                                            v-if="place.status === 'draft' || place.status === 'published'"
                                            size="sm"
                                            variant="ghost"
                                            :disabled="busyPlaceId === place.id"
                                            @click="changeStatus(place, 'archived')"
                                        >
                                            Archivar
                                        </AppButton>
                                    </div>
                                </td>

                                <td class="px-4 py-3.5">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <Link
                                            v-if="place.status === 'published'"
                                            :href="tenantUrl(`/lugares/${place.slug}`)"
                                            class="inline-flex items-center gap-1 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-2.5 py-1.5 text-xs font-medium whitespace-nowrap text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                                        >
                                            <span>Ver</span>
                                            <ArrowUpRight class="h-3.5 w-3.5" aria-hidden="true" />
                                        </Link>

                                        <Link
                                            :href="tenantUrl(`/admin/lugares/${place.id}/editar`)"
                                            class="inline-flex items-center gap-1 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-2.5 py-1.5 text-xs font-medium whitespace-nowrap text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                                        >
                                            <Pencil class="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Editar</span>
                                        </Link>

                                        <button
                                            type="button"
                                            class="inline-flex cursor-pointer items-center gap-1 rounded-[var(--cc-radius)] border border-transparent px-2.5 py-1.5 text-xs font-medium whitespace-nowrap text-[var(--cc-danger)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                                            :aria-label="`Eliminar ${place.name}`"
                                            @click="openDeleteModal(place)"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" aria-hidden="true" />
                                            <span>Eliminar</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </AppCard>

            <p class="text-xs text-[var(--cc-muted)]">
                Mostrando {{ filteredPlaces.length }} de {{ props.places.length }}
                {{ props.places.length === 1 ? 'lugar' : 'lugares' }}.
            </p>
        </div>

        <AppModal
            :open="deleteTarget !== null"
            title="Eliminar lugar"
            max-width="sm"
            @close="closeDeleteModal"
        >
            <p class="text-sm leading-relaxed text-[var(--cc-muted)]">
                ¿Seguro que deseas eliminar
                <strong class="font-semibold text-[var(--cc-ink)]">{{ deleteTarget?.name }}</strong>?
                Esta acción no se puede deshacer.
            </p>

            <template #footer>
                <AppButton variant="secondary" :disabled="deleting" @click="closeDeleteModal">
                    Cancelar
                </AppButton>
                <AppButton
                    variant="danger"
                    :loading="deleting"
                    :disabled="deleting"
                    @click="confirmDelete"
                >
                    <span>{{ deleting ? 'Eliminando…' : 'Eliminar lugar' }}</span>
                </AppButton>
            </template>
        </AppModal>
    </AdminLayout>
</template>
