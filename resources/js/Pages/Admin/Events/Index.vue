<script setup lang="ts">
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';

interface Ev {
    id: string;
    slug: string;
    title: string;
    summary: string;
    locationName: string;
    startsAt: string;
    endsAt: string;
    isPublished: boolean;
}

const props = defineProps<{ events: Ev[] }>();
const { t } = useI18n();
const { tenantUrl } = useTenantUrl();

const open = ref(false);
const editing = ref<Ev | null>(null);
const form = useForm({ title: '', slug: '', summary: '', locationName: '', startsAt: '', endsAt: '', isPublished: true });

function openCreate(): void {
    editing.value = null;
    form.reset();
    form.isPublished = true;
    open.value = true;
}
function openEdit(item: Ev): void {
    editing.value = item;
    form.title = item.title;
    form.slug = item.slug;
    form.summary = item.summary;
    form.locationName = item.locationName;
    form.startsAt = item.startsAt;
    form.endsAt = item.endsAt;
    form.isPublished = item.isPublished;
    open.value = true;
}
function submit(): void {
    const opts = { preserveScroll: true, onSuccess: () => { open.value = false; editing.value = null; } };
    if (editing.value) form.put(tenantUrl(`/admin/agenda/${editing.value.id}`), opts);
    else form.post(tenantUrl('/admin/agenda'), opts);
}
function remove(id: string): void {
    router.delete(tenantUrl(`/admin/agenda/${id}`), { preserveScroll: true });
}
</script>

<template>
    <Head :title="`${t('civic.eventsNav')} · Admin`" />
    <AdminLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-2xl font-bold tracking-tight">{{ t('civic.eventsTitle') }}</h1>
                <AppButton variant="primary" @click="openCreate"><Plus class="size-4" /><span>{{ t('civic.newEvent') }}</span></AppButton>
            </div>
            <AppCard :padded="false">
                <div v-if="props.events.length === 0" class="p-8 text-center text-sm text-[var(--cc-muted)]">{{ t('civic.eventsEmpty') }}</div>
                <table v-else class="w-full text-start text-sm">
                    <tbody class="divide-y divide-[var(--cc-border)]">
                        <tr v-for="item in props.events" :key="item.id">
                            <td class="px-4 py-3 font-medium">{{ item.title }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-[var(--cc-muted)]">{{ item.startsAt.replace('T', ' ') }}</td>
                            <td class="px-4 py-3 text-end">
                                <AppButton size="sm" variant="ghost" @click="openEdit(item)"><Pencil class="size-4" /></AppButton>
                                <AppButton size="sm" variant="ghost" @click="remove(item.id)"><Trash2 class="size-4 text-[var(--cc-danger)]" /></AppButton>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </AppCard>
        </div>
        <AppModal :open="open" :title="editing ? t('common.edit') : t('civic.newEvent')" @close="open = false">
            <form class="space-y-3" @submit.prevent="submit">
                <input v-model="form.title" required maxlength="180" :placeholder="t('adminPages.name')" class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                <textarea v-model="form.summary" required rows="2" maxlength="320" :placeholder="t('adminPages.summary')" class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm" />
                <input v-model="form.locationName" maxlength="180" placeholder="Lugar" class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                <div class="grid grid-cols-2 gap-3">
                    <input v-model="form.startsAt" required type="datetime-local" class="rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                    <input v-model="form.endsAt" type="datetime-local" class="rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                </div>
                <label class="flex items-center gap-2 text-sm"><input v-model="form.isPublished" type="checkbox" class="accent-[var(--cc-accent)]"><span>{{ t('status.published') }}</span></label>
                <div class="flex justify-end gap-2 pt-2">
                    <AppButton type="button" variant="secondary" @click="open = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit" variant="primary" :loading="form.processing">{{ t('adminPages.saveChanges') }}</AppButton>
                </div>
            </form>
        </AppModal>
    </AdminLayout>
</template>
