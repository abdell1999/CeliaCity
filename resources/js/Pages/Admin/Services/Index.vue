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

interface Srv {
    id: string;
    name: string;
    category: 'emergency' | 'health' | 'municipal' | 'culture' | 'transport';
    phone: string;
    address: string;
    hours: string;
    sortOrder: number;
}

const props = defineProps<{ services: Srv[] }>();
const { t } = useI18n();
const { tenantUrl } = useTenantUrl();
const open = ref(false);
const editing = ref<Srv | null>(null);
const form = useForm({ name: '', category: 'municipal' as Srv['category'], phone: '', address: '', hours: '', sortOrder: 0 });

function openCreate(): void { editing.value = null; form.reset(); form.category = 'municipal'; open.value = true; }
function openEdit(item: Srv): void {
    editing.value = item;
    form.name = item.name;
    form.category = item.category;
    form.phone = item.phone;
    form.address = item.address;
    form.hours = item.hours;
    form.sortOrder = item.sortOrder;
    open.value = true;
}
function submit(): void {
    const opts = { preserveScroll: true, onSuccess: () => { open.value = false; editing.value = null; } };
    if (editing.value) form.put(tenantUrl(`/admin/servicios/${editing.value.id}`), opts);
    else form.post(tenantUrl('/admin/servicios'), opts);
}
function remove(id: string): void { router.delete(tenantUrl(`/admin/servicios/${id}`), { preserveScroll: true }); }
</script>

<template>
    <Head :title="`${t('services.nav')} · Admin`" />
    <AdminLayout>
        <div class="space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h1 class="text-2xl font-bold tracking-tight">{{ t('services.title') }}</h1>
                <AppButton variant="primary" @click="openCreate"><Plus class="size-4" /><span>{{ t('services.newService') }}</span></AppButton>
            </div>
            <AppCard :padded="false">
                <table class="w-full text-start text-sm">
                    <tbody class="divide-y divide-[var(--cc-border)]">
                        <tr v-for="item in props.services" :key="item.id">
                            <td class="px-4 py-3 font-medium">{{ item.name }}</td>
                            <td class="px-4 py-3"><AppBadge tone="neutral">{{ t(`services.categories.${item.category}`) }}</AppBadge></td>
                            <td class="px-4 py-3 font-mono text-xs">{{ item.phone || '—' }}</td>
                            <td class="px-4 py-3 text-end">
                                <AppButton size="sm" variant="ghost" @click="openEdit(item)"><Pencil class="size-4" /></AppButton>
                                <AppButton size="sm" variant="ghost" @click="remove(item.id)"><Trash2 class="size-4 text-[var(--cc-danger)]" /></AppButton>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </AppCard>
        </div>
        <AppModal :open="open" :title="editing ? t('common.edit') : t('services.newService')" @close="open = false">
            <form class="space-y-3" @submit.prevent="submit">
                <input v-model="form.name" required maxlength="160" :placeholder="t('adminPages.name')" class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                <select v-model="form.category" class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                    <option value="emergency">{{ t('services.categories.emergency') }}</option>
                    <option value="health">{{ t('services.categories.health') }}</option>
                    <option value="municipal">{{ t('services.categories.municipal') }}</option>
                    <option value="culture">{{ t('services.categories.culture') }}</option>
                    <option value="transport">{{ t('services.categories.transport') }}</option>
                </select>
                <input v-model="form.phone" maxlength="32" placeholder="950128001 / 112" class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 font-mono text-sm">
                <input v-model="form.address" maxlength="255" placeholder="Dirección" class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                <input v-model="form.hours" maxlength="180" :placeholder="t('practical.openingHoursPlaceholder')" class="w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm">
                <div class="flex justify-end gap-2 pt-2">
                    <AppButton type="button" variant="secondary" @click="open = false">{{ t('common.cancel') }}</AppButton>
                    <AppButton type="submit" variant="primary" :loading="form.processing">{{ t('adminPages.saveChanges') }}</AppButton>
                </div>
            </form>
        </AppModal>
    </AdminLayout>
</template>
