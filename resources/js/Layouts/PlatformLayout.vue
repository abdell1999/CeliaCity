<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import CookieConsent from '@/Components/UI/CookieConsent.vue';
import FlashBanner from '@/Components/UI/FlashBanner.vue';
import { useCookieConsent } from '@/composables/useCookieConsent';
import LocaleSwitcher from '@/Components/UI/LocaleSwitcher.vue';
import ThemeToggle from '@/Components/UI/ThemeToggle.vue';
import { applyDocumentTheme } from '@/composables/useTheme';
import type { SharedPageProps } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';

const page = usePage<SharedPageProps>();
const { t } = useI18n();
const { openSettings } = useCookieConsent();
const user = computed(() => page.props.auth.user);
const mobileMenuOpen = ref(false);

onMounted(() => {
    applyDocumentTheme('editorial');
});

watch(
    () => page.url,
    () => {
        mobileMenuOpen.value = false;
    },
);

function currentPath(url: string): string {
    const base = url.split('?')[0]?.split('#')[0] ?? '/';
    const normalized = base.replace(/\/+$/, '');
    return normalized === '' ? '/' : normalized;
}

function isActive(href: string): boolean {
    return currentPath(page.url) === currentPath(href);
}
</script>

<template>
    <div class="flex min-h-screen flex-col bg-[var(--cc-bg)] text-[var(--cc-ink)]">
        <a href="#main-content" class="skip-link">Saltar al contenido principal</a>

        <header
            class="sticky top-0 z-40 border-b border-[var(--cc-border)] bg-[var(--cc-surface)]/95 backdrop-blur-sm"
        >
            <div class="mx-auto flex h-14 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
                <Link
                    href="/"
                    class="inline-flex items-center gap-2.5 font-mono text-sm font-semibold tracking-tight text-[var(--cc-ink)] transition-colors hover:text-[var(--cc-accent)]"
                >
                    <span
                        class="inline-block h-2.5 w-2.5 rounded-[2px] bg-[var(--cc-accent)]"
                        aria-hidden="true"
                    />
                    <span>CeliaCity</span>
                </Link>

                <nav aria-label="Navegación de plataforma" class="hidden items-center gap-1 sm:flex">
                    <template v-if="user">
                        <Link
                            v-if="user.isSuperAdmin"
                            href="/superadmin/municipios"
                            :aria-current="isActive('/superadmin/municipios') ? 'page' : undefined"
                            class="rounded-[var(--cc-radius)] px-3 py-1.5 text-sm font-medium transition-colors"
                            :class="
                                isActive('/superadmin/municipios')
                                    ? 'bg-[var(--cc-surface-muted)] text-[var(--cc-ink)]'
                                    : 'text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                            "
                        >
                            {{ t('superadmin.nav') }}
                        </Link>
                        <Link
                            href="/perfil"
                            :aria-current="isActive('/perfil') ? 'page' : undefined"
                            class="rounded-[var(--cc-radius)] px-3 py-1.5 text-sm font-medium transition-colors"
                            :class="
                                isActive('/perfil')
                                    ? 'bg-[var(--cc-surface-muted)] text-[var(--cc-ink)]'
                                    : 'text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                            "
                        >
                            {{ t('nav.profile') }}
                        </Link>
                        <Link
                            method="post"
                            as="button"
                            href="/logout"
                            class="cursor-pointer rounded-[var(--cc-radius)] px-3 py-1.5 text-sm font-medium text-[var(--cc-muted)] transition-colors hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]"
                        >
                            {{ t('nav.logout') }}
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            href="/login"
                            :aria-current="isActive('/login') ? 'page' : undefined"
                            class="rounded-[var(--cc-radius)] px-3 py-1.5 text-sm font-medium transition-colors"
                            :class="
                                isActive('/login')
                                    ? 'bg-[var(--cc-surface-muted)] text-[var(--cc-ink)]'
                                    : 'text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                            "
                        >
                            {{ t('nav.login') }}
                        </Link>
                        <Link
                            href="/register"
                            :aria-current="isActive('/register') ? 'page' : undefined"
                            class="ml-1 rounded-[var(--cc-radius)] border border-transparent bg-[var(--cc-accent)] px-3 py-1.5 text-sm font-medium text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                        >
                            {{ t('nav.register') }}
                        </Link>
                    </template>

                    <div class="ml-2 border-l border-[var(--cc-border)] pl-3">
                        <LocaleSwitcher />
                <ThemeToggle />
                    </div>
                </nav>

                <div class="flex items-center gap-2 sm:hidden">
                    <LocaleSwitcher />
                <ThemeToggle />
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-ink)] hover:bg-[var(--cc-surface-muted)]"
                        :aria-expanded="mobileMenuOpen"
                        aria-controls="platform-mobile-nav"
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
                id="platform-mobile-nav"
                aria-label="Navegación móvil de plataforma"
                class="border-t border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 py-3 sm:hidden"
            >
                <div class="flex flex-col gap-1">
                    <template v-if="user">
                        <Link
                            href="/perfil"
                            :aria-current="isActive('/perfil') ? 'page' : undefined"
                            class="rounded-[var(--cc-radius)] px-3 py-2 text-sm font-medium transition-colors"
                            :class="
                                isActive('/perfil')
                                    ? 'bg-[var(--cc-surface-muted)] text-[var(--cc-ink)]'
                                    : 'text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                            "
                        >
                            {{ t('nav.profile') }}
                        </Link>
                        <Link
                            method="post"
                            as="button"
                            href="/logout"
                            class="w-full cursor-pointer rounded-[var(--cc-radius)] px-3 py-2 text-left text-sm font-medium text-[var(--cc-muted)] transition-colors hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]"
                        >
                            {{ t('nav.logout') }}
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            href="/login"
                            :aria-current="isActive('/login') ? 'page' : undefined"
                            class="rounded-[var(--cc-radius)] px-3 py-2 text-sm font-medium transition-colors"
                            :class="
                                isActive('/login')
                                    ? 'bg-[var(--cc-surface-muted)] text-[var(--cc-ink)]'
                                    : 'text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                            "
                        >
                            {{ t('nav.login') }}
                        </Link>
                        <Link
                            href="/register"
                            :aria-current="isActive('/register') ? 'page' : undefined"
                            class="rounded-[var(--cc-radius)] bg-[var(--cc-accent)] px-3 py-2 text-center text-sm font-medium text-[var(--cc-accent-ink)] transition-colors hover:bg-[var(--cc-accent-hover)]"
                        >
                            {{ t('nav.register') }}
                        </Link>
                    </template>
                </div>
            </nav>
        </header>

        <main id="main-content" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-8 sm:px-6 sm:py-12">
            <FlashBanner class="mb-6" />
            <slot />
        </main>

        <footer class="border-t border-[var(--cc-border)] bg-[var(--cc-surface)]">
            <div class="mx-auto flex max-w-6xl flex-col gap-3 px-4 py-6 text-xs text-[var(--cc-muted)] sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p class="font-mono">CeliaCity · CMS municipal open-source · Laravel 12 + Vue 3</p>
                <nav :aria-label="t('legal.navLabel')" class="flex flex-wrap items-center gap-x-4 gap-y-2">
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
            </div>
        </footer>

        <CookieConsent />
    </div>
</template>
