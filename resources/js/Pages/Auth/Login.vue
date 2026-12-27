<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LogIn } from 'lucide-vue-next';

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit(): void {
    form.post('/login', {
        onFinish: () => {
            form.reset('password');
        },
    });
}
const { t } = useI18n();
</script>

<template>
    <Head :title="t('auth.loginTitle')">
        <meta name="description" content="Accede a tu cuenta de CeliaCity para gestionar guías municipales o publicar reseñas." />
    </Head>

    <PlatformLayout>
        <div class="mx-auto flex w-full max-w-md flex-col gap-6 py-4 sm:py-8">
            <header class="space-y-2 text-center">
                <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                    Acceso · CeliaCity
                </p>
                <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)]">
                    {{ t('auth.loginTitle') }}
                </h1>
                <p class="text-sm text-[var(--cc-muted)]">
                    Introduce tus credenciales para continuar.
                </p>
            </header>

            <AppCard>
                <form class="space-y-5" novalidate @submit.prevent="submit">
                    <div class="space-y-1.5">
                        <label
                            for="login-email"
                            class="block text-sm font-medium text-[var(--cc-ink)]"
                        >
                            {{ t('auth.email') }}
                        </label>
                        <input
                            id="login-email"
                            v-model="form.email"
                            type="email"
                            name="email"
                            autocomplete="email"
                            required
                            autofocus
                            :aria-invalid="form.errors.email ? 'true' : undefined"
                            :aria-describedby="form.errors.email ? 'login-email-error' : undefined"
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
                            id="login-email-error"
                            role="alert"
                            class="text-xs font-medium text-[var(--cc-danger)]"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>

                    <div class="space-y-1.5">
                        <label
                            for="login-password"
                            class="block text-sm font-medium text-[var(--cc-ink)]"
                        >
                            {{ t('auth.password') }}
                        </label>
                        <input
                            id="login-password"
                            v-model="form.password"
                            type="password"
                            name="password"
                            autocomplete="current-password"
                            required
                            :aria-invalid="form.errors.password ? 'true' : undefined"
                            :aria-describedby="form.errors.password ? 'login-password-error' : undefined"
                            placeholder="••••••••"
                            class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                            :class="
                                form.errors.password
                                    ? 'border-[var(--cc-danger)]'
                                    : 'border-[var(--cc-border)]'
                            "
                        />
                        <p
                            v-if="form.errors.password"
                            id="login-password-error"
                            role="alert"
                            class="text-xs font-medium text-[var(--cc-danger)]"
                        >
                            {{ form.errors.password }}
                        </p>
                    </div>

                    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-[var(--cc-ink)]">
                        <input
                            v-model="form.remember"
                            type="checkbox"
                            name="remember"
                            class="h-4 w-4 rounded-[var(--cc-radius)] border border-[var(--cc-border)] accent-[var(--cc-accent)]"
                        />
                        <span>Mantener sesión iniciada</span>
                    </label>

                    <AppButton
                        type="submit"
                        class="w-full"
                        :loading="form.processing"
                        :disabled="form.processing"
                    >
                        <LogIn v-if="!form.processing" class="h-4 w-4" aria-hidden="true" />
                        <span>{{ form.processing ? 'Entrando…' : 'Entrar' }}</span>
                    </AppButton>
                </form>
            </AppCard>

            <p class="text-center text-sm text-[var(--cc-muted)]">
                ¿Aún no tienes cuenta?
                <Link
                    href="/register"
                    class="font-medium text-[var(--cc-accent)] underline-offset-4 hover:text-[var(--cc-accent-hover)] hover:underline"
                >
                    Crear una cuenta
                </Link>
            </p>
        </div>
    </PlatformLayout>
</template>
