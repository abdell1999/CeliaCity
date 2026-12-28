<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import AppBadge from '@/Components/UI/AppBadge.vue';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import type { MemberSummary, TenantRole } from '@/types';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Trash2, UserPlus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

defineProps<{
    members: MemberSummary[];
    roles: TenantRole[];
}>();

const { tenantUrl } = useTenantUrl();
const { t } = useI18n();

const roleLabels = computed<Record<TenantRole, string>>(() => ({
    tenant_admin: t('adminPages.roleAdmin'),
    editor: t('adminPages.roleEditor'),
    member: t('adminPages.roleMember'),
}));

const deletingMember = ref<MemberSummary | null>(null);
const processing = ref(false);

const form = useForm<{
    email: string;
    role: TenantRole;
}>({
    email: '',
    role: 'editor',
});

function submit(): void {
    form.post(tenantUrl('/admin/miembros'), {
        preserveScroll: true,
        onSuccess: () => form.reset('email'),
    });
}

function confirmDelete(): void {
    if (!deletingMember.value) {
        return;
    }
    processing.value = true;
    router.delete(tenantUrl(`/admin/miembros/${deletingMember.value.userId}`), {
        preserveScroll: true,
        onFinish: () => {
            processing.value = false;
            deletingMember.value = null;
        },
    });
}
</script>

<template>
    <Head title="Miembros · Admin" />

    <AdminLayout>
        <div class="space-y-6">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">{{ t('adminPages.membersTitle') }}</h1>
                <p class="mt-1 text-sm text-[var(--cc-muted)]">
                    Asigna permisos de administración o edición a usuarios registrados en este municipio.
                </p>
            </div>

            <AppCard>
                <h2 class="text-base font-semibold">{{ t('adminPages.assignRole') }}</h2>
                <form class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-end" @submit.prevent="submit">
                    <div class="flex-1">
                        <label for="m-email" class="block text-sm font-medium">Correo del usuario</label>
                        <input
                            id="m-email"
                            v-model="form.email"
                            type="email"
                            required
                            placeholder="editor@municipio.example"
                            class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm"
                        >
                        <p v-if="form.errors.email" role="alert" class="mt-1 text-xs text-[var(--cc-danger)]">
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div class="sm:w-52">
                        <label for="m-role" class="block text-sm font-medium">Rol</label>
                        <select
                            id="m-role"
                            v-model="form.role"
                            class="mt-1 w-full rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-sm"
                        >
                            <option v-for="role in roles" :key="role" :value="role">
                                {{ roleLabels[role] }}
                            </option>
                        </select>
                    </div>

                    <AppButton type="submit" variant="primary" :loading="form.processing">
                        <UserPlus class="size-4" aria-hidden="true" />
                        {{ t('adminPages.assignRoleBtn') }}
                    </AppButton>
                </form>
            </AppCard>

            <AppCard :padded="false">
                <div class="overflow-x-auto">
                    <table class="w-full text-start text-sm">
                        <thead class="border-b border-[var(--cc-border)] bg-[var(--cc-surface-muted)] text-xs font-semibold uppercase tracking-wider text-[var(--cc-muted)]">
                            <tr>
                                <th scope="col" class="px-4 py-3">Nombre</th>
                                <th scope="col" class="px-4 py-3">Correo</th>
                                <th scope="col" class="px-4 py-3">Rol</th>
                                <th scope="col" class="px-4 py-3 text-end">{{ t('adminPages.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--cc-border)]">
                            <tr v-for="member in members" :key="member.userId">
                                <td class="px-4 py-3 font-medium">{{ member.name }}</td>
                                <td class="px-4 py-3 font-mono text-xs text-[var(--cc-muted)]">{{ member.email }}</td>
                                <td class="px-4 py-3">
                                    <AppBadge :tone="member.role === 'tenant_admin' ? 'accent' : 'neutral'">
                                        {{ roleLabels[member.role] }}
                                    </AppBadge>
                                </td>
                                <td class="px-4 py-3 text-end">
                                    <AppButton size="sm" variant="danger" @click="deletingMember = member">
                                        <Trash2 class="size-3.5" aria-hidden="true" />
                                        Quitar
                                    </AppButton>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </AppCard>
        </div>

        <AppModal
            :open="deletingMember !== null"
            :title="t('adminPages.removeMember')"
            @close="deletingMember = null"
        >
            <p class="text-sm text-[var(--cc-muted)]">
                ¿Quitar a <strong class="text-[var(--cc-ink)]">{{ deletingMember?.name }}</strong> de este municipio?
            </p>
            <div class="mt-6 flex justify-end gap-2">
                <AppButton type="button" variant="secondary" autofocus @click="deletingMember = null">
                    Cancelar
                </AppButton>
                <AppButton type="button" variant="danger" :loading="processing" @click="confirmDelete">
                    Quitar
                </AppButton>
            </div>
        </AppModal>
    </AdminLayout>
</template>
