<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import FlashBanner from '@/Components/UI/FlashBanner.vue';
import LocaleSwitcher from '@/Components/UI/LocaleSwitcher.vue';
import ThemeToggle from '@/Components/UI/ThemeToggle.vue';
import { useTenantUrl } from '@/composables/useTenantUrl';
import { applyDocumentTheme } from '@/composables/useTheme';
import type { SharedPageProps } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    FolderTree,
    Images,
    Calendar,
    History,
    Megaphone,
    Phone,
    LayoutDashboard,
    Route,
    LogOut,
    MapPin,
    Menu,
    MessageSquare,
    Settings,
    User,
    Users,
    X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const page = usePage<SharedPageProps>();
const { t } = useI18n();
const { tenantUrl } = useTenantUrl();

const tenant = computed(() => page.props.tenant);
const user = computed(() => page.props.auth.user);
const drawerOpen = ref(false);

const canManageTenant = computed(() => {
    if (!user.value) {
        return false;
    }

    return user.value.isSuperAdmin || user.value.tenantRole === 'tenant_admin';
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
        drawerOpen.value = false;
    },
);

function handleKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && drawerOpen.value) {
        drawerOpen.value = false;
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

const contentNavItems = computed(() => [
    {
        label: t('admin.overview'),
        href: tenantUrl('/admin'),
        icon: LayoutDashboard,
        exact: true,
    },
    {
        label: t('admin.places'),
        href: tenantUrl('/admin/lugares'),
        icon: MapPin,
        exact: false,
    },
    {
        label: t('admin.categories'),
        href: tenantUrl('/admin/categorias'),
        icon: FolderTree,
        exact: false,
    },
    {
        label: t('admin.routes'),
        href: tenantUrl('/admin/rutas'),
        icon: Route,
        exact: false,
    },
    {
        label: t('civic.eventsNav'),
        href: tenantUrl('/admin/agenda'),
        icon: Calendar,
        exact: false,
    },
    {
        label: t('civic.announcementsNav'),
        href: tenantUrl('/admin/avisos'),
        icon: Megaphone,
        exact: false,
    },
    {
        label: t('services.nav'),
        href: tenantUrl('/admin/servicios'),
        icon: Phone,
        exact: false,
    },
    {
        label: t('admin.media'),
        href: tenantUrl('/admin/recursos'),
        icon: Images,
        exact: false,
    },
    {
        label: t('admin.comments'),
        href: tenantUrl('/admin/comentarios'),
        icon: MessageSquare,
        exact: false,
    },
]);

const adminNavItems = computed(() => [
    {
        label: t('admin.settings'),
        href: tenantUrl('/admin/ajustes'),
        icon: Settings,
        exact: false,
    },
    {
        label: t('admin.members'),
        href: tenantUrl('/admin/miembros'),
        icon: Users,
        exact: false,
    },
    {
        label: t('admin.audit'),
        href: tenantUrl('/admin/actividad'),
        icon: History,
        exact: false,
    },
]);

function isActive(href: string, exact: boolean): boolean {
    const target = normalizePath(href);
    if (exact) {
        return currentPath.value === target;
    }

    return currentPath.value === target || currentPath.value.startsWith(`${target}/`);
}
</script>

<template>
    <div class="flex min-h-screen flex-col bg-[var(--cc-bg)] text-[var(--cc-ink)]">
        <a href="#main-content" class="skip-link">{{ t('nav.skipToMain') }}</a>

        <header
            class="sticky top-0 z-40 flex h-14 items-center justify-between gap-3 border-b border-[var(--cc-border)] bg-[var(--cc-surface)] px-4 sm:px-6"
        >
            <div class="flex min-w-0 items-center gap-3">
                <button
                    type="button"
                    class="inline-flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] text-[var(--cc-ink)] hover:bg-[var(--cc-surface-muted)] lg:hidden"
                    :aria-expanded="drawerOpen"
                    aria-controls="admin-sidebar"
                    :aria-label="drawerOpen ? 'Cerrar menú del panel' : 'Abrir menú del panel'"
                    @click="drawerOpen = !drawerOpen"
                >
                    <X v-if="drawerOpen" class="h-4 w-4" aria-hidden="true" />
                    <Menu v-else class="h-4 w-4" aria-hidden="true" />
                </button>

                <Link
                    :href="tenantUrl('/admin')"
                    class="flex min-w-0 items-center gap-2.5 text-[var(--cc-ink)] transition-colors hover:text-[var(--cc-accent)]"
                >
                    <span
                        class="inline-block h-2.5 w-2.5 shrink-0 rounded-[2px] bg-[var(--cc-accent)]"
                        aria-hidden="true"
                    />
                    <span class="truncate font-display text-sm font-semibold sm:text-base">
                        {{ tenant?.name ?? 'CeliaCity' }}
                    </span>
                    <span
                        class="hidden rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface-muted)] px-1.5 py-0.5 font-mono text-[11px] font-medium text-[var(--cc-muted)] sm:inline"
                    >
                        Admin
                    </span>
                </Link>
            </div>

            <div class="flex items-center gap-2 sm:gap-3">
                <Link
                    :href="tenantUrl('/')"
                    class="inline-flex items-center gap-1 rounded-[var(--cc-radius)] border border-[var(--cc-border)] bg-[var(--cc-surface)] px-2.5 py-1.5 text-xs font-medium whitespace-nowrap text-[var(--cc-ink)] transition-colors hover:bg-[var(--cc-surface-muted)] sm:px-3 sm:text-sm"
                >
                    <span class="hidden sm:inline">{{ t('nav.publicSite') }}</span>
                    <span class="sm:hidden">Sitio</span>
                    <ArrowUpRight class="h-3.5 w-3.5" aria-hidden="true" />
                </Link>

                <LocaleSwitcher />
                <ThemeToggle />

                <div
                    v-if="user"
                    class="flex items-center gap-2 border-s border-[var(--cc-border)] ps-2 sm:gap-3 sm:ps-3"
                >
                    <span class="hidden max-w-[10rem] truncate text-sm text-[var(--cc-muted)] md:inline">
                        {{ user.name }}
                    </span>
                    <Link
                        method="post"
                        as="button"
                        href="/logout"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-[var(--cc-radius)] px-2.5 py-1.5 text-sm font-medium whitespace-nowrap text-[var(--cc-muted)] transition-colors hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]"
                        :aria-label="t('nav.logout')"
                    >
                        <LogOut class="h-4 w-4" aria-hidden="true" />
                        <span class="hidden sm:inline">Salir</span>
                    </Link>
                </div>
            </div>
        </header>

        <div class="relative flex flex-1">
            <div
                v-if="drawerOpen"
                class="fixed inset-0 z-30 bg-black/45 lg:hidden"
                aria-hidden="true"
                @click="drawerOpen = false"
            />

            <aside
                id="admin-sidebar"
                :class="[
                    drawerOpen ? 'flex translate-x-0' : 'hidden lg:flex',
                    'fixed inset-y-14 left-0 z-30 w-60 shrink-0 flex-col border-e border-[var(--cc-border)] bg-[var(--cc-surface)] lg:static lg:inset-auto',
                ]"
            >
                <nav :aria-label="t('admin.sidebarLabel')" class="flex flex-1 flex-col gap-5 p-3">
                    <div>
                        <p class="mb-2 px-3 font-mono text-[11px] font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                            Contenido
                        </p>
                        <ul class="space-y-0.5">
                            <li v-for="item in contentNavItems" :key="item.href">
                                <Link
                                    :href="item.href"
                                    :aria-current="isActive(item.href, item.exact) ? 'page' : undefined"
                                    class="flex items-center gap-2.5 rounded-[var(--cc-radius)] px-3 py-2 text-sm font-medium transition-colors"
                                    :class="
                                        isActive(item.href, item.exact)
                                            ? 'bg-[var(--cc-surface-muted)] text-[var(--cc-accent)]'
                                            : 'text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                                    "
                                >
                                    <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                                    <span>{{ item.label }}</span>
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div v-if="canManageTenant">
                        <p class="mb-2 px-3 font-mono text-[11px] font-medium tracking-wider text-[var(--cc-muted)] uppercase">
                            Administración
                        </p>
                        <ul class="space-y-0.5">
                            <li v-for="item in adminNavItems" :key="item.href">
                                <Link
                                    :href="item.href"
                                    :aria-current="isActive(item.href, item.exact) ? 'page' : undefined"
                                    class="flex items-center gap-2.5 rounded-[var(--cc-radius)] px-3 py-2 text-sm font-medium transition-colors"
                                    :class="
                                        isActive(item.href, item.exact)
                                            ? 'bg-[var(--cc-surface-muted)] text-[var(--cc-accent)]'
                                            : 'text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                                    "
                                >
                                    <component :is="item.icon" class="h-4 w-4 shrink-0" aria-hidden="true" />
                                    <span>{{ item.label }}</span>
                                </Link>
                            </li>
                        </ul>
                    </div>

                    <div class="mt-auto border-t border-[var(--cc-border)] pt-3">
                        <Link
                            href="/perfil"
                            :aria-current="isActive('/perfil', true) ? 'page' : undefined"
                            class="flex items-center gap-2.5 rounded-[var(--cc-radius)] px-3 py-2 text-sm font-medium transition-colors"
                            :class="
                                isActive('/perfil', true)
                                    ? 'bg-[var(--cc-surface-muted)] text-[var(--cc-accent)]'
                                    : 'text-[var(--cc-muted)] hover:bg-[var(--cc-surface-muted)] hover:text-[var(--cc-ink)]'
                            "
                        >
                            <User class="h-4 w-4 shrink-0" aria-hidden="true" />
                            <span>Mi perfil</span>
                        </Link>
                    </div>
                </nav>
            </aside>

            <main id="main-content" tabindex="-1" class="min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div class="mx-auto max-w-5xl">
                    <FlashBanner class="mb-6" />
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
