<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import AppButton from '@/Components/UI/AppButton.vue';
import AppCard from '@/Components/UI/AppCard.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import TenantLayout from '@/Layouts/TenantLayout.vue';
import type { SharedPageProps } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Mail, MapPin, Send } from 'lucide-vue-next';
import { computed } from 'vue';

const { t } = useI18n();
const page = usePage<SharedPageProps>();
const { tenantUrl } = useTenantUrl();

const tenant = computed(() => page.props.tenant);
const tenantName = computed(() => tenant.value?.name ?? 'CeliaCity');
const contactEmail = computed(() => tenant.value?.settings.contactEmail ?? '');

const form = useForm({
    name: '',
    email: '',
    subject: '',
    body: '',
});

const coordsLabel = computed(() => {
    const lat = tenant.value?.settings.mapCenterLat;
    const lng = tenant.value?.settings.mapCenterLng;

    if (typeof lat !== 'number' || typeof lng !== 'number') {
        return null;
    }

    return `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
});

function submit(): void {
    form.post(tenantUrl('/contacto'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
    });
}
</script>

<template>
    <Head :title="`Contacto · ${tenantName}`">
        <meta
            name="description"
            :content="`Ponte en contacto con el equipo municipal de ${tenantName}.`"
        />
    </Head>

    <TenantLayout>
        <div class="space-y-8">
            <header class="space-y-2 border-b border-[var(--cc-border)] pb-6">
                <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                    Atención ciudadana · {{ tenantName }}
                </p>
                <h1 class="font-display text-3xl font-bold tracking-tight text-[var(--cc-ink)] sm:text-4xl">
                    Contacto
                </h1>
                <p class="max-w-2xl text-sm leading-relaxed text-[var(--cc-muted)] sm:text-base">
                    ¿Tienes dudas, sugerencias o información para actualizar la guía de {{ tenantName }}? Envíanos un mensaje y te responderemos lo antes posible.
                </p>
            </header>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-start">
                <AppCard>
                    <form class="space-y-5" novalidate @submit.prevent="submit">
                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <div class="space-y-1.5">
                                <label
                                    for="contact-name"
                                    class="block text-sm font-medium text-[var(--cc-ink)]"
                                >
                                    {{ t('tenant.contactName') }}
                                </label>
                                <input
                                    id="contact-name"
                                    v-model="form.name"
                                    type="text"
                                    name="name"
                                    autocomplete="name"
                                    required
                                    :aria-invalid="form.errors.name ? 'true' : undefined"
                                    :aria-describedby="form.errors.name ? 'contact-name-error' : undefined"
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
                                    id="contact-name-error"
                                    role="alert"
                                    class="text-xs font-medium text-[var(--cc-danger)]"
                                >
                                    {{ form.errors.name }}
                                </p>
                            </div>

                            <div class="space-y-1.5">
                                <label
                                    for="contact-email"
                                    class="block text-sm font-medium text-[var(--cc-ink)]"
                                >
                                    {{ t('tenant.contactEmail') }}
                                </label>
                                <input
                                    id="contact-email"
                                    v-model="form.email"
                                    type="email"
                                    name="email"
                                    autocomplete="email"
                                    required
                                    :aria-invalid="form.errors.email ? 'true' : undefined"
                                    :aria-describedby="form.errors.email ? 'contact-email-error' : undefined"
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
                                    id="contact-email-error"
                                    role="alert"
                                    class="text-xs font-medium text-[var(--cc-danger)]"
                                >
                                    {{ form.errors.email }}
                                </p>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label
                                for="contact-subject"
                                class="block text-sm font-medium text-[var(--cc-ink)]"
                            >
                                {{ t('tenant.contactSubject') }}
                            </label>
                            <input
                                id="contact-subject"
                                v-model="form.subject"
                                type="text"
                                name="subject"
                                required
                                :aria-invalid="form.errors.subject ? 'true' : undefined"
                                :aria-describedby="form.errors.subject ? 'contact-subject-error' : undefined"
                                placeholder="Motivo de tu mensaje"
                                class="w-full rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2 text-sm text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                :class="
                                    form.errors.subject
                                        ? 'border-[var(--cc-danger)]'
                                        : 'border-[var(--cc-border)]'
                                "
                            />
                            <p
                                v-if="form.errors.subject"
                                id="contact-subject-error"
                                role="alert"
                                class="text-xs font-medium text-[var(--cc-danger)]"
                            >
                                {{ form.errors.subject }}
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <label
                                for="contact-body"
                                class="block text-sm font-medium text-[var(--cc-ink)]"
                            >
                                {{ t('tenant.contactMessage') }}
                            </label>
                            <textarea
                                id="contact-body"
                                v-model="form.body"
                                name="body"
                                rows="6"
                                required
                                :aria-invalid="form.errors.body ? 'true' : undefined"
                                :aria-describedby="form.errors.body ? 'contact-body-error' : undefined"
                                placeholder="Escribe tu consulta o sugerencia con todo el detalle posible…"
                                class="w-full resize-y rounded-[var(--cc-radius)] border bg-[var(--cc-surface)] px-3.5 py-2.5 text-sm leading-relaxed text-[var(--cc-ink)] placeholder:text-[var(--cc-muted)] focus:border-[var(--cc-accent)]"
                                :class="
                                    form.errors.body
                                        ? 'border-[var(--cc-danger)]'
                                        : 'border-[var(--cc-border)]'
                                "
                            />
                            <p
                                v-if="form.errors.body"
                                id="contact-body-error"
                                role="alert"
                                class="text-xs font-medium text-[var(--cc-danger)]"
                            >
                                {{ form.errors.body }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--cc-border)] pt-4">
                            <p class="text-xs text-[var(--cc-muted)]">
                                Todos los campos son obligatorios.
                            </p>
                            <AppButton type="submit" :loading="form.processing" :disabled="form.processing">
                                <Send v-if="!form.processing" class="h-4 w-4" aria-hidden="true" />
                                <span>{{ form.processing ? t('tenant.contactSending') : t('tenant.contactSend') }}</span>
                            </AppButton>
                        </div>
                    </form>
                </AppCard>

                <aside aria-label="Datos de contacto del municipio" class="space-y-4">
                    <AppCard class="space-y-5">
                        <div class="space-y-1">
                            <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                                Canal oficial
                            </p>
                            <h2 class="font-display text-lg font-semibold text-[var(--cc-ink)]">
                                {{ tenantName }}
                            </h2>
                        </div>

                        <dl class="space-y-4 text-sm">
                            <div v-if="contactEmail" class="space-y-1">
                                <dt class="flex items-center gap-1.5 font-medium text-[var(--cc-ink)]">
                                    <Mail class="h-4 w-4 text-[var(--cc-accent)]" aria-hidden="true" />
                                    <span>{{ t('tenant.contactEmail') }}</span>
                                </dt>
                                <dd>
                                    <a
                                        :href="`mailto:${contactEmail}`"
                                        class="break-all text-[var(--cc-accent)] underline-offset-4 hover:text-[var(--cc-accent-hover)] hover:underline"
                                    >
                                        {{ contactEmail }}
                                    </a>
                                </dd>
                            </div>

                            <div v-if="coordsLabel" class="space-y-1">
                                <dt class="flex items-center gap-1.5 font-medium text-[var(--cc-ink)]">
                                    <MapPin class="h-4 w-4 text-[var(--cc-accent)]" aria-hidden="true" />
                                    <span>Centro del mapa</span>
                                </dt>
                                <dd class="font-mono text-xs text-[var(--cc-muted)]">
                                    {{ coordsLabel }}
                                </dd>
                            </div>
                        </dl>

                        <p class="border-t border-[var(--cc-border)] pt-4 text-xs leading-relaxed text-[var(--cc-muted)]">
                            Si detectas algún dato desactualizado en un lugar de la guía, indica su nombre en el asunto para agilizar la revisión.
                        </p>
                    </AppCard>
                </aside>
            </div>
        </div>
    </TenantLayout>
</template>
