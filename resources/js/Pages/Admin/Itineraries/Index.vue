<script setup lang="ts">
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { AdminItinerary, ContentLocale, ItineraryDifficulty, PlaceSummary, SharedPageProps } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';

const props = defineProps<{
    itineraries: AdminItinerary[];
    places: PlaceSummary[];
}>();

const { t } = useI18n();
const page = usePage<SharedPageProps>();
const { tenantUrl } = useTenantUrl();
const defaultLocale = computed<ContentLocale>(() => page.props.tenant?.settings.defaultLocale ?? 'es');
const secondaryLocales = computed<ContentLocale[]>(() =>
    (page.props.tenant?.settings.enabledLocales ?? ['es', 'en', 'ar']).filter((c) => c !== defaultLocale.value),
);
const localeLabels: Record<ContentLocale, string> = { es: 'Español', en: 'English', ar: 'العربية' };
function emptyItinTranslations(): Record<ContentLocale, { name: string; summary: string }> {
    return { es: { name: '', summary: '' }, en: { name: '', summary: '' }, ar: { name: '', summary: '' } };
}

const formOpen = ref(false);
const editing = ref<AdminItinerary | null>(null);
const deleting = ref<AdminItinerary | null>(null);
const deleteProcessing = ref(false);

const form = useForm({
    name: '',
    slug: '',
    summary: '',
    difficulty: 'easy' as ItineraryDifficulty,
    durationMinutes: 60,
    distanceKm: 1.5,
    isPublished: true,
    sortOrder: 0,
    placeIds: [] as string[],
    translations: emptyItinTranslations(),
});

const placeNameById = computed(() => {
    const map = new Map<string, string>();
    for (const p of props.places) map.set(p.id, p.name);
    return map;
});

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.clearErrors();
    form.difficulty = 'easy';
    form.durationMinutes = 60;
    form.distanceKm = 1.5;
    form.isPublished = true;
    form.placeIds = [];
    form.translations = emptyItinTranslations();
    formOpen.value = true;
}

function openEdit(item: AdminItinerary): void {
    editing.value = item;
    form.clearErrors();
    form.name = item.name;
    form.slug = item.slug;
    form.summary = item.summary;
    form.difficulty = item.difficulty;
    form.durationMinutes = item.durationMinutes;
    form.distanceKm = item.distanceKm;
    form.isPublished = item.isPublished;
    form.sortOrder = item.sortOrder;
    form.placeIds = [...item.placeIds];
    form.translations = {
        es: { name: item.translations?.es?.name ?? '', summary: item.translations?.es?.summary ?? '' },
        en: { name: item.translations?.en?.name ?? '', summary: item.translations?.en?.summary ?? '' },
        ar: { name: item.translations?.ar?.name ?? '', summary: item.translations?.ar?.summary ?? '' },
    };
    formOpen.value = true;
}

function togglePlace(placeId: string): void {
    if (form.placeIds.includes(placeId)) {
        form.placeIds = form.placeIds.filter((id) => id !== placeId);
    } else {
        form.placeIds = [...form.placeIds, placeId];
    }
}

function moveStop(index: number, delta: -1 | 1): void {
    const nextIndex = index + delta;
    if (nextIndex < 0 || nextIndex >= form.placeIds.length) return;
    const copy = [...form.placeIds];
    const [moved] = copy.splice(index, 1);
    if (!moved) return;
    copy.splice(nextIndex, 0, moved);
    form.placeIds = copy;
}

function submit(): void {
    const opts = {
        preserveScroll: true,
        onSuccess: () => {
            formOpen.value = false;
            editing.value = null;
        },
    };
    if (editing.value) {
        form.put(tenantUrl(`/admin/rutas/${editing.value.id}`), opts);
    } else {
        form.post(tenantUrl('/admin/rutas'), opts);
    }
}

function confirmDelete(): void {
    if (!deleting.value) return;
    deleteProcessing.value = true;
    router.delete(tenantUrl(`/admin/rutas/${deleting.value.id}`), {
        preserveScroll: true,
        onFinish: () => {
            deleteProcessing.value = false;
            deleting.value = null;
        },
    });
}
</script>

<template>
    <Head :title="`${t('admin.routes')} · Admin`" />

    <AdminLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">{{ t('admin.routes') }}</h1>
                    <p class="mt-1 text-sm text-[var(--cc-muted)]">
                        {{ t('itineraries.adminSubtitle') }}
                    </p>
                </div>
                <AppButton variant="primary" @click="openCreate">
                    <Plus class="size-4" aria-hidden="true" />
                    <span>{{ t('itineraries.newRoute') }}</span>
                </AppButton>
            </div>

            <AppCard :padded="false">
                <div v-if="props.itineraries.length === 0" class="p-8 text-center text-sm text-[var(--cc-muted)]">
                    {{ t('itineraries.empty') }}
                </div>
                <div v-else class="overflow-x-auto">
                    <table class="w-full text-start text-sm">
                        <thead class="border-b border-[var(--cc-border)] bg-[var(--cc-surface-muted)] text-xs font-semibold uppercase tracking-wider text-[var(--cc-muted)]">
                            <tr>
                                <th class="px-4 py-3 text-start">{{ t('adminPages.name') }}</th>
                                <th class="px-4 py-3 text-start">{{ t('itineraries.stopsLabel') }}</th>
                                <th class="px-4 py-3 text-start">{{ t('itineraries.distanceLabel') }}</th>
                                <th class="px-4 py-3 text-start">{{ t('itineraries.durationLabel') }}</th>
                                <th class="px-4 py-3 text-end">{{ t('adminPages.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--cc-border)]">
                            <tr v-for="item in props.itineraries" :key="item.id">
                                <td class="px-4 py-3 font-medium">
                                    {{ item.name }}
                                    <AppBadge v-if="!item.isPublished" tone="neutral" class="ms-2">
                                        {{ t('status.draft') }}
                                    </AppBadge>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs">{{ item.placeIds.length }}</td>
                                <td class="px-4 py-3 text-xs">{{ item.distanceKm.toFixed(1) }} km</td>
                                <td class="px-4 py-3 text-xs">{{ item.durationMinutes }} min</td>
                                <td class="px-4 py-3">
                                    <div class="flex justify-end gap-1">
                                        <AppButton size="sm" variant="ghost" @click="openEdit(item)">
                                            <Pencil class="size-4" aria-hidden="true" />
                                            <span>{{ t('common.edit') }}</span>
                                        </AppButton>
                                        <AppButton size="sm" variant="ghost" @click="deleting = item">
                                            <Trash2 class="size-4 text-[var(--cc-danger)]" aria-hidden="true" />
                                            <span>{{ t('common.delete') }}</span>
                                        </AppButton>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </AppCard>
        </div>

        <AppModal
            :open="formOpen"
            :title="editing ? t('itineraries.editRoute') : t('itineraries.newRoute')"
            max-width="lg"
            @close="formOpen = false"
        >
            <form class="space-y-4" @submit.prevent="submit">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="r-name" class="block text-sm font-medium">{{ t('adminPages.name') }}</label>
                        <input id="r-name" v-model="form.name" type="text" required maxlength="180" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="r-slug" class="block text-sm font-medium">{{ t('adminPages.slugOptional') }}</label>
                        <input id="r-slug" v-model="form.slug" type="text" maxlength="160" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 font-mono text-sm">
                    </div>
                </div>

                <div>
                    <label for="r-summary" class="block text-sm font-medium">{{ t('adminPages.summary') }}</label>
                    <textarea id="r-summary" v-model="form.summary" rows="2" required maxlength="320" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm" />
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div>
                        <label for="r-diff" class="block text-sm font-medium">{{ t('itineraries.difficultyLabel') }}</label>
                        <select id="r-diff" v-model="form.difficulty" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                            <option value="easy">{{ t('itineraries.difficulty.easy') }}</option>
                            <option value="moderate">{{ t('itineraries.difficulty.moderate') }}</option>
                            <option value="hard">{{ t('itineraries.difficulty.hard') }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="r-dur" class="block text-sm font-medium">{{ t('itineraries.durationLabel') }} (min)</label>
                        <input id="r-dur" v-model.number="form.durationMinutes" type="number" min="1" max="1440" required class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="r-dist" class="block text-sm font-medium">{{ t('itineraries.distanceLabel') }} (km)</label>
                        <input id="r-dist" v-model.number="form.distanceKm" type="number" step="0.1" min="0" max="500" required class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm">
                    <input v-model="form.isPublished" type="checkbox" class="size-4 accent-[var(--cc-accent)]">
                    <span>{{ t('status.published') }}</span>
                </label>

                <div v-if="form.placeIds.length > 0" class="space-y-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] p-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[var(--cc-muted)]">
                        {{ t('itineraries.orderedStops') }}
                    </p>
                    <div
                        v-for="(pid, idx) in form.placeIds"
                        :key="pid"
                        class="flex items-center justify-between gap-2 rounded-[var(--cc-radius)] bg-[var(--cc-surface)] px-3 py-1.5 text-xs"
                    >
                        <span><strong>{{ idx + 1 }}.</strong> {{ placeNameById.get(pid) ?? pid }}</span>
                        <span class="flex items-center gap-1">
                            <button type="button" class="p-1 text-[var(--cc-muted)] hover:text-[var(--cc-ink)]" :disabled="idx === 0" @click="moveStop(idx, -1)">
                                <ArrowUp class="size-3.5" aria-hidden="true" />
                            </button>
                            <button type="button" class="p-1 text-[var(--cc-muted)] hover:text-[var(--cc-ink)]" :disabled="idx === form.placeIds.length - 1" @click="moveStop(idx, 1)">
                                <ArrowDown class="size-3.5" aria-hidden="true" />
                            </button>
                        </span>
                    </div>
                </div>

                <fieldset class="max-h-48 overflow-y-auto rounded-[var(--cc-radius)] border border-[var(--cc-border)] p-3">
                    <legend class="px-1 text-xs font-semibold text-[var(--cc-muted)]">{{ t('itineraries.selectStops') }}</legend>
                    <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
                        <label v-for="p in props.places" :key="p.id" class="flex cursor-pointer items-center gap-2 text-xs">
                            <input
                                type="checkbox"
                                :checked="form.placeIds.includes(p.id)"
                                class="size-3.5 accent-[var(--cc-accent)]"
                                @change="togglePlace(p.id)"
                            >
                            <span class="truncate">{{ p.name }}</span>
                        </label>
                    </div>
                </fieldset>

                <div v-if="secondaryLocales.length > 0" class="space-y-3 border-t border-[var(--cc-border)] pt-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-[var(--cc-muted)]">
                        {{ t('adminPages.translationsOptional') }}
                    </p>
                    <div
                        v-for="loc in secondaryLocales"
                        :key="loc"
                        :dir="loc === 'ar' ? 'rtl' : 'ltr'"
                        class="grid grid-cols-1 gap-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] p-3"
                    >
                        <input
                            v-model="form.translations[loc].name"
                            type="text"
                            maxlength="180"
                            :placeholder="`${t('adminPages.name')} (${localeLabels[loc]})`"
                            class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-1.5 text-sm"
                        >
                        <textarea
                            v-model="form.translations[loc].summary"
                            rows="2"
                            maxlength="320"
                            :placeholder="`${t('adminPages.summary')} (${localeLabels[loc]})`"
                            class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-1.5 text-sm"
                        />
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <AppButton type="button" variant="secondary" @click="formOpen = false">
                        {{ t('common.cancel') }}
                    </AppButton>
                    <AppButton type="submit" variant="primary" :loading="form.processing">
                        {{ t('adminPages.saveChanges') }}
                    </AppButton>
                </div>
            </form>
        </AppModal>

        <AppModal :open="deleting !== null" :title="t('common.delete')" @close="deleting = null">
            <p class="text-sm text-[var(--cc-muted)]">
                {{ deleting?.name }}
            </p>
            <div class="mt-4 flex justify-end gap-2">
                <AppButton variant="secondary" @click="deleting = null">{{ t('common.cancel') }}</AppButton>
                <AppButton variant="danger" :loading="deleteProcessing" @click="confirmDelete">{{ t('common.delete') }}</AppButton>
            </div>
        </AppModal>
    </AdminLayout>
</template>
