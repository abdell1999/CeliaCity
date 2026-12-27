<script setup lang="ts">
import AppBadge from '@/Components/UI/AppBadge.vue';
import PlatformLayout from '@/Layouts/PlatformLayout.vue';
import type { PlatformTenantSummary, ThemeKey } from '@/types';
import { Head, Link } from '@inertiajs/vue3';
import {
    Accessibility,
    ArrowDown,
    ArrowRight,
    ChevronDown,
    Compass,
    Layers,
    ShieldCheck,
} from 'lucide-vue-next';

export interface PlatformHomeProps {
    tenants: PlatformTenantSummary[];
}

const props = defineProps<PlatformHomeProps>();

const themeLabels: Record<ThemeKey, string> = {
    editorial: 'editorial',
    patrimonio: 'patrimonio',
    atlas: 'atlas',
};

const demoAccounts = [
    { email: 'admin@purullena.example', scope: 'Admin · Purullena' },
    { email: 'admin@macael.example', scope: 'Admin · Macael' },
    { email: 'editor@macael.example', scope: 'Editor · Macael' },
];

const pillars = [
    {
        icon: Layers,
        code: '01',
        title: 'Arquitectura DDD + Multi-tenant',
        description:
            'Contextos delimitados (Tenancy, Identity, Catalog, Media, Community) con aislamiento estricto por municipio en modo ruta, subdominio o instancia única.',
    },
    {
        icon: ShieldCheck,
        code: '02',
        title: 'Seguridad endurecida sin XSS/IDOR',
        description:
            'Sanitización HTML en servidor, políticas de acceso por tenant y rol, consultas parametrizadas, protección CSRF y rate limiting en formularios y subidas.',
    },
    {
        icon: Accessibility,
        code: '03',
        title: 'Accesibilidad WCAG 2.2 AA + 3 temas',
        description:
            'Navegación por teclado, skip links, contraste verificado en modo claro y oscuro, y sistema de tokens semánticos con tres identidades visuales.',
    },
];

function isAbsoluteUrl(url: string): boolean {
    return /^https?:\/\//i.test(url);
}
</script>

<template>
    <Head title="Guías municipales abiertas" />

    <PlatformLayout>
        <section class="border-b border-[var(--cc-border)] pb-12 sm:pb-16">
            <p class="mb-4 inline-flex items-center gap-2 font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                <span class="inline-block h-1.5 w-1.5 rounded-full bg-[var(--cc-accent)]" aria-hidden="true" />
                <span>CeliaCity v2 · Plataforma multi-tenant</span>
            </p>

            <h1 class="max-w-3xl font-display text-4xl font-bold tracking-tight text-[var(--cc-ink)] sm:text-5xl sm:leading-[1.1]">
                Guías municipales abiertas, rápidas y sin fricción
            </h1>

            <p class="mt-5 max-w-2xl text-base leading-relaxed text-[var(--cc-muted)] sm:text-lg">
                CMS open-source diseñado para ayuntamientos y comarcas: arquitectura DDD multi-tenant,
                accesibilidad WCAG 2.2 AA y experiencia editorial construida con Laravel 12, Inertia 2 y Vue 3.
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a
                    href="#municipios"
                    class="inline-flex items-center gap-2 rounded-[var(--cc-radius)] border border-transparent bg-[var(--cc-accent)] px-4 py-2.5 text-sm font-medium text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                >
                    <span>Explorar municipios</span>
                    <ArrowDown class="h-4 w-4" aria-hidden="true" />
                </a>
                <Link
                    href="/login"
                    class="inline-flex items-center gap-2 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 py-2.5 text-sm font-medium text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                >
                    <span>Acceder al panel</span>
                </Link>
            </div>
        </section>

        <section id="municipios" aria-labelledby="municipios-heading" class="py-12 sm:py-16">
            <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                        Directorio público
                    </p>
                    <h2 id="municipios-heading" class="mt-1 font-display text-2xl font-bold tracking-tight text-[var(--cc-ink)]">
                        Municipios activos
                    </h2>
                </div>
                <span class="font-mono text-xs text-[var(--cc-muted)]">
                    {{ String(props.tenants.length).padStart(2, '0') }}
                    {{ props.tenants.length === 1 ? 'guía publicada' : 'guías publicadas' }}
                </span>
            </div>

            <div
                v-if="props.tenants.length > 0"
                class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3"
            >
                <article
                    v-for="item in props.tenants"
                    :key="item.slug"
                    class="group flex flex-col overflow-hidden rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] transition-colors hover:border-[var(--cc-accent)]"
                >
                    <div
                        :data-theme="item.theme === 'editorial' ? undefined : item.theme"
                        class="relative aspect-[16/10] overflow-hidden border-b border-[var(--cc-border)] bg-[var(--cc-surface-muted)]"
                    >
                        <img
                            v-if="item.coverUrl"
                            :src="item.coverUrl"
                            :alt="`Vista de ${item.name}`"
                            class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]"
                            loading="lazy"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center p-6"
                            :style="{
                                backgroundImage:
                                    'radial-gradient(color-mix(in srgb, var(--cc-accent) 26%, transparent) 1px, transparent 1px)',
                                backgroundSize: '18px 18px',
                                backgroundColor: 'color-mix(in srgb, var(--cc-accent) 8%, var(--cc-surface-muted))',
                            }"
                            aria-hidden="true"
                        >
                            <div
                                class="flex h-14 w-14 items-center justify-center rounded-[var(--cc-radius)] border bg-[var(--cc-surface)]"
                                :style="{
                                    borderColor: 'color-mix(in srgb, var(--cc-accent) 35%, transparent)',
                                    color: 'var(--cc-accent)',
                                }"
                            >
                                <Compass class="h-6 w-6" />
                            </div>
                        </div>

                        <div class="absolute top-3 right-3 rounded-[var(--cc-radius)] bg-[var(--cc-surface)]/92 backdrop-blur-sm">
                            <AppBadge variant="accent" class="font-mono">
                                {{ themeLabels[item.theme] ?? item.theme }}
                            </AppBadge>
                        </div>
                    </div>

                    <div class="flex flex-1 flex-col p-5 sm:p-6">
                        <div class="space-y-1">
                            <h3 class="font-display text-xl font-bold tracking-tight text-[var(--cc-ink)]">
                                {{ item.name }}
                            </h3>
                            <p v-if="item.tagline" class="text-sm font-medium text-[var(--cc-accent)]">
                                {{ item.tagline }}
                            </p>
                        </div>

                        <p class="mt-3 flex-1 text-sm leading-relaxed text-[var(--cc-muted)]">
                            {{ item.shortDescription }}
                        </p>

                        <div class="mt-5 border-t border-[var(--cc-border)] pt-4">
                            <a
                                v-if="isAbsoluteUrl(item.url)"
                                :href="item.url"
                                class="inline-flex items-center gap-1.5 text-sm font-semibold text-[var(--cc-ink)] transition-colors group-hover:text-[var(--cc-accent)]"
                            >
                                <span>Explorar guía</span>
                                <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
                            </a>
                            <Link
                                v-else
                                :href="item.url"
                                class="inline-flex items-center gap-1.5 text-sm font-semibold text-[var(--cc-ink)] transition-colors group-hover:text-[var(--cc-accent)]"
                            >
                                <span>Explorar guía</span>
                                <ArrowRight class="h-4 w-4 transition-transform group-hover:translate-x-0.5" aria-hidden="true" />
                            </Link>
                        </div>
                    </div>
                </article>
            </div>

            <div
                v-else
                class="rounded-[var(--cc-radius)] border border-dashed border-[var(--cc-border)] bg-[var(--cc-surface)] p-8 text-center"
            >
                <p class="text-sm text-[var(--cc-muted)]">
                    No hay municipios activos publicados en este momento.
                </p>
            </div>
        </section>

        <section
            aria-labelledby="arquitectura-heading"
            class="border-t border-[var(--cc-border)] py-12 sm:py-16"
        >
            <div class="mb-8">
                <p class="font-mono text-xs font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                    Ingeniería v2
                </p>
                <h2 id="arquitectura-heading" class="mt-1 font-display text-2xl font-bold tracking-tight text-[var(--cc-ink)]">
                    Qué mejora frente a v1
                </h2>
            </div>

            <div class="grid grid-cols-1 gap-px overflow-hidden rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-border)] md:grid-cols-3">
                <div
                    v-for="pillar in pillars"
                    :key="pillar.code"
                    class="flex flex-col gap-3 bg-[var(--cc-surface)] p-6"
                >
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs text-[var(--cc-muted)]">{{ pillar.code }}</span>
                        <component :is="pillar.icon" class="h-4 w-4 text-[var(--cc-accent)]" aria-hidden="true" />
                    </div>
                    <h3 class="font-display text-base font-semibold text-[var(--cc-ink)]">
                        {{ pillar.title }}
                    </h3>
                    <p class="text-sm leading-relaxed text-[var(--cc-muted)]">
                        {{ pillar.description }}
                    </p>
                </div>
            </div>
        </section>

        <section class="pt-2">
            <details class="group rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)]">
                <summary
                    class="flex cursor-pointer list-none items-center justify-between gap-4 px-5 py-3.5 text-sm font-medium text-[var(--cc-ink)] select-none hover:bg-[var(--cc-surface-muted)]"
                >
                    <span class="font-mono text-xs tracking-wide text-[var(--cc-muted)] uppercase">
                        Cuentas demo en entorno local
                    </span>
                    <ChevronDown
                        class="h-4 w-4 shrink-0 text-[var(--cc-muted)] transition-transform group-open:rotate-180"
                        aria-hidden="true"
                    />
                </summary>
                <div class="border-t border-[var(--cc-border)] px-5 py-4 text-sm text-[var(--cc-muted)]">
                    <ul class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <li
                            v-for="account in demoAccounts"
                            :key="account.email"
                            class="rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] px-3 py-2"
                        >
                            <p class="font-mono text-xs text-[var(--cc-ink)]">{{ account.email }}</p>
                            <p class="mt-0.5 text-xs text-[var(--cc-muted)]">{{ account.scope }}</p>
                        </li>
                    </ul>
                    <p class="mt-3 text-xs leading-relaxed">
                        Contraseña configurada mediante <code class="rounded bg-[var(--cc-surface-muted)] px-1.5 py-0.5 font-mono text-[var(--cc-ink)]">DEMO_USER_PASSWORD</code>
                        en <code class="rounded bg-[var(--cc-surface-muted)] px-1.5 py-0.5 font-mono text-[var(--cc-ink)]">.env</code>
                        (en entorno local consulta <code class="rounded bg-[var(--cc-surface-muted)] px-1.5 py-0.5 font-mono text-[var(--cc-ink)]">DemoUsersSeeder</code>).
                    </p>
                </div>
            </details>
        </section>
    </PlatformLayout>
</template>
