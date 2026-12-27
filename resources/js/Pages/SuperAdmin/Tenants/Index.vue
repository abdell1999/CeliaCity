<script setup lang="ts">
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import type { ContentLocale, ThemeKey } from '@/types';
import { Head, useForm } from '@inertiajs/vue3';
import { ExternalLink, Pencil, Plus } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

interface ManagedTenant {
    id: string;
    slug: string;
    customDomain: string | null;
    name: string;
    tagline: string | null;
    status: 'active' | 'suspended' | 'archived';
    theme: ThemeKey;
    defaultLocale: ContentLocale;
    contactEmail: string;
    mapCenterLat: number;
    mapCenterLng: number;
    publicUrl: string;
}

const props = defineProps<{
    tenants: ManagedTenant[];
    themes: ThemeKey[];
    statuses: Array<'active' | 'suspended' | 'archived'>;
}>();

const { t } = useI18n();

const createOpen = ref(false);
const editing = ref<ManagedTenant | null>(null);

const createForm = useForm({
    name: '',
    slug: '',
    tagline: '',
    customDomain: '',
    theme: 'editorial' as ThemeKey,
    contactEmail: '',
    mapCenterLat: 37.33,
    mapCenterLng: -2.29,
    defaultLocale: 'es' as ContentLocale,
});

const editForm = useForm({
    name: '',
    tagline: '',
    customDomain: '',
    theme: 'editorial' as ThemeKey,
    status: 'active' as 'active' | 'suspended' | 'archived',
});

function openCreate(): void {
    createForm.reset();
    createForm.clearErrors();
    createOpen.value = true;
}

function openEdit(item: ManagedTenant): void {
    editing.value = item;
    editForm.clearErrors();
    editForm.name = item.name;
    editForm.tagline = item.tagline ?? '';
    editForm.customDomain = item.customDomain ?? '';
    editForm.theme = item.theme;
    editForm.status = item.status;
}

function submitCreate(): void {
    createForm.post('/superadmin/municipios', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
        },
    });
}

function submitEdit(): void {
    if (!editing.value) return;
    editForm.patch(`/superadmin/municipios/${editing.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editing.value = null;
        },
    });
}

function statusTone(status: string): 'success' | 'warning' | 'neutral' {
    if (status === 'active') return 'success';
    if (status === 'suspended') return 'warning';
    return 'neutral';
}
</script>

<template>
    <Head :title="`${t('superadmin.title')} · CeliaCity`" />

    <PlatformLayout>
        <div class="space-y-6">
            <header class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="font-mono text-xs uppercase tracking-wider text-[var(--cc-muted)]">
                        SuperAdmin
                    </p>
                    <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)]">
                        {{ t('superadmin.title') }}
                    </h1>
                    <p class="mt-1 text-sm text-[var(--cc-muted)]">
                        {{ t('superadmin.subtitle') }}
                    </p>
                </div>

                <AppButton variant="primary" @click="openCreate">
                    <Plus class="size-4" aria-hidden="true" />
                    <span>{{ t('superadmin.newTenant') }}</span>
                </AppButton>
            </header>

            <AppCard :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-start text-sm">
                        <thead class="border-b border-[var(--cc-border)] bg-[var(--cc-surface-muted)] text-xs font-semibold uppercase tracking-wider text-[var(--cc-muted)]">
                            <tr>
                                <th class="px-4 py-3 text-start">{{ t('adminPages.name') }}</th>
                                <th class="px-4 py-3 text-start">Slug</th>
                                <th class="px-4 py-3 text-start">{{ t('superadmin.domain') }}</th>
                                <th class="px-4 py-3 text-start">{{ t('superadmin.theme') }}</th>
                                <th class="px-4 py-3 text-start">{{ t('superadmin.status') }}</th>
                                <th class="px-4 py-3 text-end">{{ t('adminPages.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--cc-border)]">
                            <tr v-for="item in props.tenants" :key="item.id">
                                <td class="px-4 py-3 font-medium">
                                    {{ item.name }}
                                    <span class="block text-xs font-normal text-[var(--cc-muted)]">{{ item.defaultLocale.toUpperCase() }}</span>
                                </td>
                                <td class="px-4 py-3 font-mono text-xs">{{ item.slug }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-[var(--cc-muted)]">
                                    {{ item.customDomain || '—' }}
                                </td>
                                <td class="px-4 py-3">
                                    <AppBadge tone="neutral">{{ item.theme }}</AppBadge>
                                </td>
                                <td class="px-4 py-3">
                                    <AppBadge :tone="statusTone(item.status)">
                                        {{ t(`superadmin.statuses.${item.status}`) }}
                                    </AppBadge>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-1">
                                        <a
                                            v-if="item.status === 'active'"
                                            :href="item.publicUrl"
                                            class="inline-flex items-center gap-1 rounded-[var(--cc-radius)] px-2.5 py-1.5 text-xs font-medium text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]"
                                        >
                                            <ExternalLink class="size-3.5" aria-hidden="true" />
                                            <span>{{ t('nav.publicSite') }}</span>
                                        </a>
                                        <AppButton size="sm" variant="ghost" @click="openEdit(item)">
                                            <Pencil class="size-3.5" aria-hidden="true" />
                                            <span>{{ t('common.edit') }}</span>
                                        </AppButton>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </AppCard>
        </div>

        <AppModal :open="createOpen" :title="t('superadmin.newTenant')" max-width="lg" @close="createOpen = false">
            <form class="space-y-4" @submit.prevent="submitCreate">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="t-name" class="block text-sm font-medium">{{ t('adminPages.name') }}</label>
                        <input id="t-name" v-model="createForm.name" type="text" required maxlength="120" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="t-slug" class="block text-sm font-medium">Slug</label>
                        <input id="t-slug" v-model="createForm.slug" type="text" required maxlength="80" placeholder="guadix" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 font-mono text-sm">
                        <p v-if="createForm.errors.slug" role="alert" class="mt-1 text-xs text-[var(--cc-danger)]">{{ createForm.errors.slug }}</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="t-email" class="block text-sm font-medium">{{ t('tenant.contactEmail') }}</label>
                        <input id="t-email" v-model="createForm.contactEmail" type="email" required maxlength="255" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="t-domain" class="block text-sm font-medium">{{ t('superadmin.domain') }}</label>
                        <input id="t-domain" v-model="createForm.customDomain" type="text" maxlength="255" placeholder="guia.municipio.es" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 font-mono text-sm">
                    </div>
                </div>
                <div>
                    <label for="t-tagline" class="block text-sm font-medium">Tagline</label>
                    <input id="t-tagline" v-model="createForm.tagline" type="text" maxlength="255" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                    <div>
                        <label for="t-theme" class="block text-sm font-medium">{{ t('superadmin.theme') }}</label>
                        <select id="t-theme" v-model="createForm.theme" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                            <option v-for="th in props.themes" :key="th" :value="th">{{ th }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="t-locale" class="block text-sm font-medium">{{ t('nav.language') }}</label>
                        <select id="t-locale" v-model="createForm.defaultLocale" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                            <option value="es">ES</option>
                            <option value="en">EN</option>
                            <option value="ar">AR</option>
                        </select>
                    </div>
                    <div>
                        <label for="t-lat" class="block text-sm font-medium">{{ t('adminPages.latitude') }}</label>
                        <input id="t-lat" v-model.number="createForm.mapCenterLat" type="number" step="any" required class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 font-mono text-sm">
                    </div>
                    <div>
                        <label for="t-lng" class="block text-sm font-medium">{{ t('adminPages.longitude') }}</label>
                        <input id="t-lng" v-model.number="createForm.mapCenterLng" type="number" step="any" required class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 font-mono text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <AppButton type="button" variant="secondary" @click="createOpen = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit" variant="primary" :loading="createForm.processing">{{ t('superadmin.createBtn') }}</AppButton>
                </div>
            </form>
        </AppModal>

        <AppModal :open="editing !== null" :title="t('superadmin.editTenant')" @close="editing = null">
            <form class="space-y-4" @submit.prevent="submitEdit">
                <div>
                    <label for="e-name" class="block text-sm font-medium">{{ t('adminPages.name') }}</label>
                    <input id="e-name" v-model="editForm.name" type="text" required maxlength="120" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="e-tagline" class="block text-sm font-medium">Tagline</label>
                    <input id="e-tagline" v-model="editForm.tagline" type="text" maxlength="255" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="e-domain" class="block text-sm font-medium">{{ t('superadmin.domain') }}</label>
                    <input id="e-domain" v-model="editForm.customDomain" type="text" maxlength="255" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 font-mono text-sm">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="e-theme" class="block text-sm font-medium">{{ t('superadmin.theme') }}</label>
                        <select id="e-theme" v-model="editForm.theme" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                            <option v-for="th in props.themes" :key="th" :value="th">{{ th }}</option>
                        </select>
                    </div>
                    <div>
                        <label for="e-status" class="block text-sm font-medium">{{ t('superadmin.status') }}</label>
                        <select id="e-status" v-model="editForm.status" class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                            <option v-for="st in props.statuses" :key="st" :value="st">{{ t(`superadmin.statuses.${st}`) }}</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <AppButton type="button" variant="secondary" @click="editing = null">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit" variant="primary" :loading="editForm.processing">{{ t('adminPages.saveChanges') }}</AppButton>
                </div>
            </form>
        </AppModal>
    </PlatformLayout>
</template>
