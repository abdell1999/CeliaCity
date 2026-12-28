<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import CookieConsent from '@/Components/UI/CookieConsent.vue';
import FlashBanner from '@/Components/UI/FlashBanner.vue';
import { useCookieConsent } from '@/composables/useCookieConsent';
import LocaleSwitcher from '@/Components/UI/LocaleSwitcher.vue';
import ThemeToggle from '@/Components/UI/ThemeToggle.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import { applyDocumentTheme } from '@/composables/useTheme';
import type { SharedPageProps } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, LayoutDashboard, Mail, Menu, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const page = usePage<SharedPageProps>();
const { t } = useI18n();
const { openSettings } = useCookieConsent();
const { tenantUrl } = useTenantUrl();

const tenant = computed(() => page.props.tenant);
const user = computed(() => page.props.auth.user);
const tenancyMode = computed(() => page.props.tenancyMode);
const mobileMenuOpen = ref(false);

const canAccessPanel = computed(() => {
    if (!user.value) {
        return false;
    }

    return (
        user.value.isSuperAdmin ||
        user.value.tenantRole === 'tenant_admin' ||
        user.value.tenantRole === 'editor'
    );
});

watch(
    () => page.props.tenant?.theme,
    (theme) => {
        applyDocumentTheme(theme ?? 'editorial');
    },
    { immediate: true },
);

watch(
    () => page.url,
    () => {
        mobileMenuOpen.value = false;
    },
);

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && mobileMenuOpen.value) {
        mobileMenuOpen.value = false;
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleKeydown);
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', handleKeydown);
});

function normalizePath(url: string): string {
    const base = url.split('?')[0]?.split('#')[0] ?? '/';
    const stripped = base.replace(/\/+$/, '');
    return stripped === '' ? '/' : stripped;
}

const currentPath = computed(() => normalizePath(page.url));

const navLinks = computed(() => {
    const items = [
        { label: t('nav.home'), href: tenantUrl('/'), match: 'home' as const },
        { label: t('nav.guide'), href: tenantUrl('/guia'), match: 'guide' as const },
        { label: t('nav.routes'), href: tenantUrl('/rutas'), match: 'prefix' as const },
        { label: t('civic.eventsNav'), href: tenantUrl('/agenda'), match: 'prefix' as const },
        { label: t('civic.announcementsNav'), href: tenantUrl('/avisos'), match: 'prefix' as const },
        { label: t('services.nav'), href: tenantUrl('/servicios'), match: 'prefix' as const },
        { label: t('search.nav'), href: tenantUrl('/buscar'), match: 'prefix' as const },
        { label: t('nav.contact'), href: tenantUrl('/contacto'), match: 'prefix' as const },
    ];

    if (canAccessPanel.value) {
        items.push({ label: t('nav.panel'), href: tenantUrl('/admin'), match: 'prefix' as const });
    }

    return items;
});

function isNavActive(item: { href: string; match: 'home' | 'guide' | 'prefix' }): boolean {
    const target = normalizePath(item.href);

    if (item.match === 'home') {
        return currentPath.value === target;
    }

    if (item.match === 'guide') {
        const placesPrefix = normalizePath(tenantUrl('/lugares'));
        const categoriesPrefix = normalizePath(tenantUrl('/categorias'));

        return (
            currentPath.value === target ||
            currentPath.value.startsWith(`${target}/`) ||
            currentPath.value.startsWith(`${placesPrefix}/`) ||
            currentPath.value.startsWith(`${categoriesPrefix}/`)
        );
    }

    return currentPath.value === target || currentPath.value.startsWith(`${target}/`);
}

function isSimpleActive(href: string): boolean {
    return currentPath.value === normalizePath(href);
}
</script>

<template>
    <div class="flex min-h-screen flex-col bg-[var(--cc-bg)] text-[var(--cc-ink)]">
        <a href="#main-content" class="skip-link">{{ t('nav.skipToMain') }}</a>

        <header
            class="sticky top-0 z-40 border-b border-[var(--cc-border)] bg-[var(--cc-surface)]/95 backdrop-blur-sm"
        >
            <div class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <Link
                    :href="tenantUrl('/')"
                    class="inline-flex min-w-0 items-center gap-2.5 text-[var(--cc-ink)] transition-colors hover:text-[var(--cc-accent)]"
                >
                    <span
                        class="inline-block h-2.5 w-2.5 shrink-0 rounded-[2px] bg-[var(--cc-accent)]"
                        aria-hidden="true"
                    />
                    <span class="truncate font-display text-base font-semibold tracking-tight">
                        {{ tenant?.name ?? 'CeliaCity' }}
                    </span>
                </Link>

                <nav :aria-label="t('nav.mainNav')" class="hidden items-center gap-1 md:flex">
                    <Link
                        v-for="item in navLinks"
                        :key="item.href"
                        :href="item.href"
                        :aria-current="isNavActive(item) ? 'page' : undefined"
                        class="inline-flex items-center gap-1.5 rounded-[var(--cc-radius)] px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-colors"
                        :class="
                            isNavActive(item)
                                ? 'bg-[var(--cc-surface-muted)] text-[var(--cc-ink)]'
                                : 'text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                        "
                    >
                        <LayoutDashboard
                            v-if="item.label === 'Panel'"
                            class="h-3.5 w-3.5"
                            aria-hidden="true"
                        />
                        <span>{{ item.label }}</span>
                    </Link>

                    <div class="mx-2 h-4 w-px bg-[var(--cc-border)]" aria-hidden="true" />

                    <template v-if="user">
                        <Link
                            href="/perfil"
                            :aria-current="isSimpleActive('/perfil') ? 'page' : undefined"
                            class="rounded-[var(--cc-radius)] px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-colors"
                            :class="
                                isSimpleActive('/perfil')
                                    ? 'bg-[var(--cc-surface-muted)] text-[var(--cc-ink)]'
                                    : 'text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                            "
                        >
                            Perfil
                        </Link>
                        <Link
                            method="post"
                            as="button"
                            href="/logout"
                            class="cursor-pointer rounded-[var(--cc-radius)] px-3 py-1.5 text-sm font-medium whitespace-nowrap text-[var(--cc-muted)] transition-colors hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]"
                        >
                            {{ t('nav.logout') }}
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            href="/login"
                            :aria-current="isSimpleActive('/login') ? 'page' : undefined"
                            class="rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-1.5 text-sm font-medium whitespace-nowrap text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                        >
                            Entrar
                        </Link>
                    </template>

                    <div class="ms-2">
                        <LocaleSwitcher />
                <ThemeToggle />
                    </div>
                </nav>

                <div class="flex items-center gap-2 md:hidden">
                    <LocaleSwitcher />
                <ThemeToggle />
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-ink)] hover:bg-[var(--cc-surface-muted)]"
                        :aria-expanded="mobileMenuOpen"
                        aria-controls="tenant-mobile-nav"
                        :aria-label="mobileMenuOpen ? 'Cerrar menú' : 'Abrir menú'"
                        @click="mobileMenuOpen = !mobileMenuOpen"
                    >
                        <X v-if="mobileMenuOpen" class="h-4 w-4" aria-hidden="true" />
                        <Menu v-else class="h-4 w-4" aria-hidden="true" />
                    </button>
                </div>
            </div>

            <nav
                v-if="mobileMenuOpen"
                id="tenant-mobile-nav"
                :aria-label="t('nav.mainNav')"
                class="border-t border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 py-3 md:hidden"
            >
                <div class="flex flex-col gap-1">
                    <Link
                        v-for="item in navLinks"
                        :key="item.href"
                        :href="item.href"
                        :aria-current="isNavActive(item) ? 'page' : undefined"
                        class="inline-flex items-center gap-2 rounded-[var(--cc-radius)] px-3 py-2 text-sm font-medium transition-colors"
                        :class="
                            isNavActive(item)
                                ? 'bg-[var(--cc-surface-muted)] text-[var(--cc-ink)]'
                                : 'text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                        "
                    >
                        <LayoutDashboard
                            v-if="item.label === 'Panel'"
                            class="h-4 w-4"
                            aria-hidden="true"
                        />
                        <span>{{ item.label }}</span>
                    </Link>

                    <div class="my-1.5 border-t border-[var(--cc-border)]" aria-hidden="true" />

                    <template v-if="user">
                        <Link
                            href="/perfil"
                            :aria-current="isSimpleActive('/perfil') ? 'page' : undefined"
                            class="rounded-[var(--cc-radius)] px-3 py-2 text-sm font-medium transition-colors"
                            :class="
                                isSimpleActive('/perfil')
                                    ? 'bg-[var(--cc-surface-muted)] text-[var(--cc-ink)]'
                                    : 'text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                            "
                        >
                            Perfil
                        </Link>
                        <Link
                            method="post"
                            as="button"
                            href="/logout"
                            class="w-full cursor-pointer rounded-[var(--cc-radius)] px-3 py-2 text-start text-sm font-medium text-[var(--cc-muted)] transition-colors hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]"
                        >
                            {{ t('nav.logout') }}
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            href="/login"
                            class="rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-3 py-2 text-center text-sm font-medium text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)]"
                        >
                            Entrar
                        </Link>
                    </template>
                </div>
            </nav>
        </header>

        <div
            v-if="page.props.pinnedAnnouncement"
            class="border-b border-[var(--cc-border)] bg-[var(--cc-surface-muted)]"
        >
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-2 text-xs sm:px-6">
                <span class="truncate font-medium text-[var(--cc-ink)]">
                    {{ page.props.pinnedAnnouncement.title }}
                </span>
                <Link
                    :href="tenantUrl('/avisos')"
                    class="shrink-0 font-semibold text-[var(--cc-accent)] hover:underline underline-offset-4"
                >
                    {{ t('civic.readMore') }}
                </Link>
            </div>
        </div>

        <main id="main-content" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 sm:py-10">
            <FlashBanner class="mb-6" />
            <slot />
        </main>

        <footer class="border-t border-[var(--cc-border)] bg-[var(--cc-surface)]">
            <div class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-8 sm:flex-row sm:items-end sm:justify-between sm:px-6">
                <div class="space-y-1.5">
                    <p class="font-display text-base font-semibold text-[var(--cc-ink)]">
                        {{ tenant?.name ?? 'CeliaCity' }}
                    </p>
                    <p v-if="tenant?.tagline" class="max-w-md text-sm text-[var(--cc-muted)]">
                        {{ tenant.tagline }}
                    </p>
                    <a
                        v-if="tenant?.settings?.contactEmail"
                        :href="`mailto:${tenant.settings.contactEmail}`"
                        class="inline-flex items-center gap-1.5 pt-1 text-sm text-[var(--cc-accent)] underline-offset-4 hover:text-[var(--cc-accent-hover)] hover:underline"
                    >
                        <Mail class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>{{ tenant.settings.contactEmail }}</span>
                    </a>
                </div>

                <div class="flex flex-col items-start gap-2 sm:items-end">
                    <Link
                        v-if="tenancyMode !== 'single'"
                        href="/"
                        class="inline-flex items-center gap-1.5 font-mono text-xs text-[var(--cc-muted)] transition-colors hover:text-[var(--cc-ink)]"
                    >
                        <ArrowLeft class="h-3.5 w-3.5" aria-hidden="true" />
                        <span>{{ t('nav.allTowns') }}</span>
                    </Link>
                    <nav :aria-label="t('legal.navLabel')" class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-[var(--cc-muted)]">
                        <Link href="/legal/aviso-legal" class="transition-colors hover:text-[var(--cc-ink)] hover:underline underline-offset-4">
                            {{ t('legal.noticeTitle') }}
                        </Link>
                        <Link href="/legal/privacidad" class="transition-colors hover:text-[var(--cc-ink)] hover:underline underline-offset-4">
                            {{ t('legal.privacyTitle') }}
                        </Link>
                        <Link href="/legal/cookies" class="transition-colors hover:text-[var(--cc-ink)] hover:underline underline-offset-4">
                            {{ t('legal.cookiesTitle') }}
                        </Link>
                        <button
                            type="button"
                            class="cursor-pointer transition-colors hover:text-[var(--cc-ink)] hover:underline underline-offset-4"
                            @click="openSettings"
                        >
                            {{ t('legal.manageCookies') }}
                        </button>
                    </nav>
                    <p class="font-mono text-xs text-[var(--cc-muted)]">
                        {{ t('tenant.footerTagline') }}
                    </p>
                </div>
            </div>
        </footer>

        <CookieConsent />
    </div>
</template>
