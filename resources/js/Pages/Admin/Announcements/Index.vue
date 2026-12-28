<script setup lang="ts">
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

interface Ann {
    id: string;
    title: string;
    body: string;
    severity: 'info' | 'warning' | 'urgent';
    isPinned: boolean;
    isPublished: boolean;
    expiresAt: string;
}

const props = defineProps<{ announcements: Ann[] }>();
const { t } = useI18n();
const { tenantUrl } = useTenantUrl();

const open = ref(false);
const editing = ref<Ann | null>(null);
const form = useForm({ title: '', body: '', severity: 'info' as Ann['severity'], isPinned: false, isPublished: true, expiresAt: '' });

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.severity = 'info';
    form.isPublished = true;
    open.value = true;
}
function openEdit(item: Ann): void {
    editing.value = item;
    form.title = item.title;
    form.body = item.body;
    form.severity = item.severity;
    form.isPinned = item.isPinned;
    form.isPublished = item.isPublished;
    form.expiresAt = item.expiresAt;
    open.value = true;
}
function submit(): void {
    const opts = { preserveScroll: true, onSuccess: () => { open.value = false; editing.value = null; } };
    if (editing.value) form.put(tenantUrl(`/admin/avisos/${editing.value.id}`), opts);
    else form.post(tenantUrl('/admin/avisos'), opts);
}
function remove(id: string): void {
    router.delete(tenantUrl(`/admin/avisos/${id}`), { preserveScroll: true });
}
</script>

<template>
    <Head :title="`${t('civic.announcementsNav')} · Admin`" />
    <AdminLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-2xl font-bold tracking-tight">{{ t('civic.announcementsTitle') }}</h1>
                <AppButton variant="primary" @click="openCreate"><Plus class="size-4" /><span>{{ t('civic.newAnnouncement') }}</span></AppButton>
            </div>
            <AppCard :padded="false">
                <div v-if="props.announcements.length === 0" class="p-8 text-center text-sm text-[var(--cc-muted)]">{{ t('civic.announcementsEmpty') }}</div>
                <table v-else class="w-full text-start text-sm">
                    <tbody class="divide-y divide-[var(--cc-border)]">
                        <tr v-for="item in props.announcements" :key="item.id">
                            <td class="px-4 py-3 font-medium">
                                {{ item.title }}
                                <AppBadge v-if="item.isPinned" tone="warning" class="ms-2">{{ t('civic.pinned') }}</AppBadge>
                            </td>
                            <td class="px-4 py-3"><AppBadge tone="neutral">{{ t(`civic.severity.${item.severity}`) }}</AppBadge></td>
                            <td class="px-4 py-3 text-end">
                                <AppButton size="sm" variant="ghost" @click="openEdit(item)"><Pencil class="size-4" /></AppButton>
                                <AppButton size="sm" variant="ghost" @click="remove(item.id)"><Trash2 class="size-4 text-[var(--cc-danger)]" /></AppButton>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </AppCard>
        </div>
        <AppModal :open="open" :title="editing ? t('common.edit') : t('civic.newAnnouncement')" @close="open = false">
            <form class="space-y-3" @submit.prevent="submit">
                <input v-model="form.title" required maxlength="180" :placeholder="t('adminPages.name')" class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                <textarea v-model="form.body" required rows="4" class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm" />
                <div class="grid grid-cols-2 gap-3">
                    <select v-model="form.severity" class="rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                        <option value="info">{{ t('civic.severity.info') }}</option>
                        <option value="warning">{{ t('civic.severity.warning') }}</option>
                        <option value="urgent">{{ t('civic.severity.urgent') }}</option>
                    </select>
                    <input v-model="form.expiresAt" type="date" class="rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                </div>
                <div class="flex gap-4 text-sm">
                    <label class="flex items-center gap-2"><input v-model="form.isPinned" type="checkbox" class="accent-[var(--cc-accent)]"><span>{{ t('civic.pinned') }}</span></label>
                    <label class="flex items-center gap-2"><input v-model="form.isPublished" type="checkbox" class="accent-[var(--cc-accent)]"><span>{{ t('status.published') }}</span></label>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <AppButton type="button" variant="secondary" @click="open = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit" variant="primary" :loading="form.processing">{{ t('adminPages.saveChanges') }}</AppButton>
                </div>
            </form>
        </AppModal>
    </AdminLayout>
</template>
