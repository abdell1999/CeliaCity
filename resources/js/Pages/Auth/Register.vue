<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { UserPlus } from 'lucide-vue-next';

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post('/register', {
        onFinish: () => {
            form.reset('password', 'password_confirmation');
        },
    });
}
const { t } = useI18n();
</script>

<template>
    <Head :title="t('auth.registerTitle')">
        <meta name="description" content="Crea tu cuenta mínima en CeliaCity para comentar y valorar lugares." />
    </Head>

    <PlatformLayout>
        <div class="mx-auto flex w-full max-w-md flex-col gap-6 py-4 sm:py-8">
            <header class="space-y-2 text-center">
                <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                    Registro · CeliaCity
                </p>
                <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)]">
                    {{ t('auth.registerTitle') }}
                </h1>
                <p class="text-sm text-[var(--cc-muted)]">
                    Solo solicitamos los datos imprescindibles para identificar tu cuenta.
                </p>
            </header>

            <AppCard>
                <form class="space-y-5" novalidate @submit.prevent="submit">
                    <div class="space-y-1.5">
                        <label
                            for="register-name"
                            class="block text-sm font-medium text-[var(--cc-ink)]"
                        >
                            Nombre
                        </label>
                        <input
                            id="register-name"
                            v-model="form.name"
                            type="text"
                            name="name"
                            autocomplete="name"
                            required
                            autofocus
                            maxlength="120"
                            :aria-invalid="form.errors.name ? 'true' : undefined"
                            :aria-describedby="form.errors.name ? 'register-name-error' : undefined"
                            placeholder="Tu nombre"
                            class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                            :class="
                                form.errors.name
                                    ? 'border-[var(--cc-danger)]'
                                    : 'border-[var(--cc-border)]'
                            "
                        />
                        <p
                            v-if="form.errors.name"
                            id="register-name-error"
                            role="alert"
                            class="text-xs font-medium text-[var(--cc-danger)]"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="register-email"
                            class="block text-sm font-medium text-[var(--cc-ink)]"
                        >
                            {{ t('auth.email') }}
                        </label>
                        <input
                            id="register-email"
                            v-model="form.email"
                            type="email"
                            name="email"
                            autocomplete="email"
                            required
                            maxlength="255"
                            :aria-invalid="form.errors.email ? 'true' : undefined"
                            :aria-describedby="form.errors.email ? 'register-email-error' : undefined"
                            placeholder="nombre@ejemplo.es"
                            class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                            :class="
                                form.errors.email
                                    ? 'border-[var(--cc-danger)]'
                                    : 'border-[var(--cc-border)]'
                            "
                        />
                        <p
                            v-if="form.errors.email"
                            id="register-email-error"
                            role="alert"
                            class="text-xs font-medium text-[var(--cc-danger)]"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="register-password"
                            class="block text-sm font-medium text-[var(--cc-ink)]"
                        >
                            {{ t('auth.password') }}
                        </label>
                        <input
                            id="register-password"
                            v-model="form.password"
                            type="password"
                            name="password"
                            autocomplete="new-password"
                            required
                            :aria-invalid="form.errors.password ? 'true' : undefined"
                            :aria-describedby="form.errors.password ? 'register-password-error' : undefined"
                            placeholder="Mínimo 8 caracteres"
                            class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                            :class="
                                form.errors.password
                                    ? 'border-[var(--cc-danger)]'
                                    : 'border-[var(--cc-border)]'
                            "
                        />
                        <p
                            v-if="form.errors.password"
                            id="register-password-error"
                            role="alert"
                            class="text-xs font-medium text-[var(--cc-danger)]"
                        >
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="register-password-confirmation"
                            class="block text-sm font-medium text-[var(--cc-ink)]"
                        >
                            {{ t('auth.confirmPassword') }}
                        </label>
                        <input
                            id="register-password-confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            name="password_confirmation"
                            autocomplete="new-password"
                            required
                            :aria-invalid="form.errors.password_confirmation ? 'true' : undefined"
                            :aria-describedby="
                                form.errors.password_confirmation
                                    ? 'register-password-confirmation-error'
                                    : undefined
                            "
                            placeholder="Repite tu contraseña"
                            class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                            :class="
                                form.errors.password_confirmation
                                    ? 'border-[var(--cc-danger)]'
                                    : 'border-[var(--cc-border)]'
                            "
                        />
                        <p
                            v-if="form.errors.password_confirmation"
                            id="register-password-confirmation-error"
                            role="alert"
                            class="text-xs font-medium text-[var(--cc-danger)]"
                        >
                            {{ form.errors.password_confirmation }}
                        </p>
                    </div>

                    <AppButton
                        type="submit"
                        class="w-full"
                        :loading="form.processing"
                        :disabled="form.processing"
                    >
                        <UserPlus v-if="!form.processing" class="h-4 w-4" aria-hidden="true" />
                        <span>{{ form.processing ? 'Creando cuenta…' : 'Registrarse' }}</span>
                    </AppButton>
                </form>
            </AppCard>

            <p class="text-center text-sm text-[var(--cc-muted)]">
                ¿Ya tienes cuenta?
                <Link
                    href="/login"
                    class="font-medium text-[var(--cc-accent)] underline-offset-4 hover:text-[var(--cc-accent-hover)] hover:underline"
                >
                    Inicia sesión
                </Link>
            </p>
        </div>
    </PlatformLayout>
</template>
