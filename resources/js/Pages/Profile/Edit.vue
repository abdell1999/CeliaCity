<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import AppModal from '@/Components/UI/AppModal.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { KeyRound, Save, Trash2, User } from 'lucide-vue-next';
import { ref, watch } from 'vue';

export interface ProfileUser {
    id: string;
    name: string;
    email: string;
    avatarPath: string | null;
}

const props = defineProps<{
    user: ProfileUser;
}>();

const profileForm = useForm({
    name: props.user.name,
    email: props.user.email,
});

watch(
    () => props.user,
    (nextUser) => {
        profileForm.name = nextUser.name;
        profileForm.email = nextUser.email;
    },
);

const passwordForm = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const deleteModalOpen = ref(false);
const deleteForm = useForm({
    password: '',
});

function submitProfile(): void {
    profileForm.patch('/perfil', {
        preserveScroll: true,
    });
}

function submitPassword(): void {
    passwordForm.put('/perfil/password', {
        preserveScroll: true,
        onSuccess: () => {
            passwordForm.reset();
        },
        onError: () => {
            passwordForm.reset('password', 'password_confirmation');
        },
    });
}

function openDeleteModal(): void {
    deleteForm.reset();
    deleteForm.clearErrors();
    deleteModalOpen.value = true;
}

function closeDeleteModal(): void {
    deleteModalOpen.value = false;
    deleteForm.reset();
    deleteForm.clearErrors();
}

function submitDelete(): void {
    deleteForm.delete('/perfil', {
        preserveScroll: true,
        onSuccess: () => {
            deleteModalOpen.value = false;
        },
        onFinish: () => {
            deleteForm.reset('password');
        },
    });
}
const { t } = useI18n();
</script>

<template>
    <Head :title="t('auth.profileTitle')" />

    <PlatformLayout>
        <div class="mx-auto max-w-3xl space-y-8">
            <header class="space-y-2 border-b border-[var(--cc-border)] pb-6">
                <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                    Cuenta · CeliaCity
                </p>
                <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)]">
                    Mi perfil
                </h1>
                <p class="text-sm text-[var(--cc-muted)]">
                    Actualiza tus datos básicos, gestiona tu contraseña o elimina tu cuenta de forma permanente.
                </p>
            </header>

            <AppCard class="space-y-6">
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[var(--cc-radius)] bg-[var(--cc-surface-muted)] text-[var(--cc-accent)]"
                        aria-hidden="true"
                    >
                        <User class="h-4 w-4" />
                    </div>
                    <div class="space-y-0.5">
                        <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                            Información de la cuenta
                        </h2>
                        <p class="text-sm text-[var(--cc-muted)]">
                            Este nombre se mostrará junto a tus comentarios publicados.
                        </p>
                    </div>
                </div>

                <form class="space-y-5" novalidate @submit.prevent="submitProfile">
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label
                                for="profile-name"
                                class="block text-sm font-medium text-[var(--cc-ink)]"
                            >
                                Nombre
                            </label>
                            <input
                                id="profile-name"
                                v-model="profileForm.name"
                                type="text"
                                name="name"
                                autocomplete="name"
                                required
                                maxlength="120"
                                :aria-invalid="profileForm.errors.name ? 'true' : undefined"
                                :aria-describedby="profileForm.errors.name ? 'profile-name-error' : undefined"
                                class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                :class="
                                    profileForm.errors.name
                                        ? 'border-[var(--cc-danger)]'
                                        : 'border-[var(--cc-border)]'
                                "
                            />
                            <p
                                v-if="profileForm.errors.name"
                                id="profile-name-error"
                                role="alert"
                                class="text-xs font-medium text-[var(--cc-danger)]"
                            >
                                {{ profileForm.errors.name }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <label
                                for="profile-email"
                                class="block text-sm font-medium text-[var(--cc-ink)]"
                            >
                                Correo electrónico
                            </label>
                            <input
                                id="profile-email"
                                v-model="profileForm.email"
                                type="email"
                                name="email"
                                autocomplete="email"
                                required
                                maxlength="255"
                                :aria-invalid="profileForm.errors.email ? 'true' : undefined"
                                :aria-describedby="profileForm.errors.email ? 'profile-email-error' : undefined"
                                class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                :class="
                                    profileForm.errors.email
                                        ? 'border-[var(--cc-danger)]'
                                        : 'border-[var(--cc-border)]'
                                "
                            />
                            <p
                                v-if="profileForm.errors.email"
                                id="profile-email-error"
                                role="alert"
                                class="text-xs font-medium text-[var(--cc-danger)]"
                            >
                                {{ profileForm.errors.email }}
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-[var(--cc-border)] pt-4">
                        <AppButton
                            type="submit"
                            :loading="profileForm.processing"
                            :disabled="profileForm.processing"
                        >
                            <Save v-if="!profileForm.processing" class="h-4 w-4" aria-hidden="true" />
                            <span>{{ profileForm.processing ? 'Guardando…' : t('auth.save') }}</span>
                        </AppButton>
                    </div>
                </form>
            </AppCard>

            <AppCard class="space-y-6">
                <div class="flex items-start gap-3">
                    <div
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[var(--cc-radius)] bg-[var(--cc-surface-muted)] text-[var(--cc-accent)]"
                        aria-hidden="true"
                    >
                        <KeyRound class="h-4 w-4" />
                    </div>
                    <div class="space-y-0.5">
                        <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                            {{ t('auth.changePassword') }}
                        </h2>
                        <p class="text-sm text-[var(--cc-muted)]">
                            Usa una contraseña segura que no reutilices en otros servicios.
                        </p>
                    </div>
                </div>

                <form class="space-y-5" novalidate @submit.prevent="submitPassword">
                    <div class="space-y-1.5">
                        <label
                            for="password-current"
                            class="block text-sm font-medium text-[var(--cc-ink)]"
                        >
                            {{ t('auth.currentPassword') }}
                        </label>
                        <input
                            id="password-current"
                            v-model="passwordForm.current_password"
                            type="password"
                            name="current_password"
                            autocomplete="current-password"
                            required
                            :aria-invalid="passwordForm.errors.current_password ? 'true' : undefined"
                            :aria-describedby="
                                passwordForm.errors.current_password
                                    ? 'password-current-error'
                                    : undefined
                            "
                            class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] focus:border-[var(--cc-accent)]"
                            :class="
                                passwordForm.errors.current_password
                                    ? 'border-[var(--cc-danger)]'
                                    : 'border-[var(--cc-border)]'
                            "
                        />
                        <p
                            v-if="passwordForm.errors.current_password"
                            id="password-current-error"
                            role="alert"
                            class="text-xs font-medium text-[var(--cc-danger)]"
                        >
                            {{ passwordForm.errors.current_password }}
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <div class="space-y-1.5">
                            <label
                                for="password-new"
                                class="block text-sm font-medium text-[var(--cc-ink)]"
                            >
                                {{ t('auth.newPassword') }}
                            </label>
                            <input
                                id="password-new"
                                v-model="passwordForm.password"
                                type="password"
                                name="password"
                                autocomplete="new-password"
                                required
                                :aria-invalid="passwordForm.errors.password ? 'true' : undefined"
                                :aria-describedby="
                                    passwordForm.errors.password ? 'password-new-error' : undefined
                                "
                                class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] focus:border-[var(--cc-accent)]"
                                :class="
                                    passwordForm.errors.password
                                        ? 'border-[var(--cc-danger)]'
                                        : 'border-[var(--cc-border)]'
                                "
                            />
                            <p
                                v-if="passwordForm.errors.password"
                                id="password-new-error"
                                role="alert"
                                class="text-xs font-medium text-[var(--cc-danger)]"
                            >
                                {{ passwordForm.errors.password }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <label
                                for="password-confirmation"
                                class="block text-sm font-medium text-[var(--cc-ink)]"
                            >
                                Confirmar nueva contraseña
                            </label>
                            <input
                                id="password-confirmation"
                                v-model="passwordForm.password_confirmation"
                                type="password"
                                name="password_confirmation"
                                autocomplete="new-password"
                                required
                                :aria-invalid="passwordForm.errors.password_confirmation ? 'true' : undefined"
                                :aria-describedby="
                                    passwordForm.errors.password_confirmation
                                        ? 'password-confirmation-error'
                                        : undefined
                                "
                                class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] focus:border-[var(--cc-accent)]"
                                :class="
                                    passwordForm.errors.password_confirmation
                                        ? 'border-[var(--cc-danger)]'
                                        : 'border-[var(--cc-border)]'
                                "
                            />
                            <p
                                v-if="passwordForm.errors.password_confirmation"
                                id="password-confirmation-error"
                                role="alert"
                                class="text-xs font-medium text-[var(--cc-danger)]"
                            >
                                {{ passwordForm.errors.password_confirmation }}
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-[var(--cc-border)] pt-4">
                        <AppButton
                            type="submit"
                            :loading="passwordForm.processing"
                            :disabled="passwordForm.processing"
                        >
                            <span>
                                {{ passwordForm.processing ? 'Actualizando…' : 'Actualizar contraseña' }}
                            </span>
                        </AppButton>
                    </div>
                </form>
            </AppCard>

            <AppCard
                class="space-y-4"
                style="border-color: color-mix(in srgb, var(--cc-danger) 40%, var(--cc-border))"
            >
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="space-y-1">
                        <h2 class="font-display text-lg font-semibold text-[var(--cc-danger)]">
                            Eliminar cuenta
                        </h2>
                        <p class="text-sm text-[var(--cc-muted)]">
                            Esta acción es irreversible y eliminará tu acceso y datos asociados de forma permanente.
                        </p>
                    </div>

                    <AppButton variant="danger" @click="openDeleteModal">
                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                        <span>Eliminar cuenta</span>
                    </AppButton>
                </div>
            </AppCard>
        </div>

        <AppModal
            :open="deleteModalOpen"
            :title="t('auth.confirmDeleteAccount')"
            max-width="sm"
            @close="closeDeleteModal"
        >
            <form id="delete-account-form" class="space-y-4" novalidate @submit.prevent="submitDelete">
                <p class="text-sm leading-relaxed text-[var(--cc-muted)]">
                    ¿Seguro que deseas eliminar tu cuenta? Introduce tu contraseña actual para confirmar esta acción permanente.
                </p>

                <div class="space-y-1.5">
                    <label
                        for="delete-password"
                        class="block text-sm font-medium text-[var(--cc-ink)]"
                    >
                        {{ t('auth.currentPassword') }}
                    </label>
                    <input
                        id="delete-password"
                        v-model="deleteForm.password"
                        type="password"
                        name="password"
                        autocomplete="current-password"
                        required
                        :aria-invalid="deleteForm.errors.password ? 'true' : undefined"
                        :aria-describedby="deleteForm.errors.password ? 'delete-password-error' : undefined"
                        placeholder="Introduce tu contraseña"
                        class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                        :class="
                            deleteForm.errors.password
                                ? 'border-[var(--cc-danger)]'
                                : 'border-[var(--cc-border)]'
                        "
                    />
                    <p
                        v-if="deleteForm.errors.password"
                        id="delete-password-error"
                        role="alert"
                        class="text-xs font-medium text-[var(--cc-danger)]"
                    >
                        {{ deleteForm.errors.password }}
                    </p>
                </div>
            </form>

            <template #footer>
                <AppButton variant="secondary" @click="closeDeleteModal">
                    Cancelar
                </AppButton>
                <AppButton
                    type="submit"
                    form="delete-account-form"
                    variant="danger"
                    :loading="deleteForm.processing"
                    :disabled="deleteForm.processing"
                >
                    <span>{{ deleteForm.processing ? 'Eliminando…' : 'Eliminar definitivamente' }}</span>
                </AppButton>
            </template>
        </AppModal>
    </PlatformLayout>
</template>
