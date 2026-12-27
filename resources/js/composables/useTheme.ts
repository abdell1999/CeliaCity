import type { ThemeKey } from '@/types';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

export type ColorSchemePreference = 'system' | 'light' | 'dark';
export type ResolvedColorScheme = 'light' | 'dark';

const STORAGE_KEY = 'color-scheme';
const MEDIA_QUERY = '(prefers-color-scheme: dark)';

function readStoredPreference(): ColorSchemePreference {
    if (typeof window === 'undefined') {
        return 'system';
    }

    try {
        const stored = window.localStorage.getItem(STORAGE_KEY);
        if (stored === 'light' || stored === 'dark') {
            return stored;
        }
    } catch {
        // Storage may be unavailable or blocked.
    }

    return 'system';
}

function writeStoredPreference(pref: ColorSchemePreference): void {
    if (typeof window === 'undefined') {
        return;
    }

    try {
        if (pref === 'system') {
            window.localStorage.removeItem(STORAGE_KEY);
        } else {
            window.localStorage.setItem(STORAGE_KEY, pref);
        }
    } catch {
        // Storage may be unavailable or blocked.
    }
}

function getSystemScheme(): ResolvedColorScheme {
    if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
        return 'light';
    }

    return window.matchMedia(MEDIA_QUERY).matches ? 'dark' : 'light';
}

function applySchemeToDom(pref: ColorSchemePreference): void {
    if (typeof document === 'undefined') {
        return;
    }

    const meta = document.querySelector('meta[name="color-scheme"]');
    if (meta) {
        meta.setAttribute('content', pref === 'system' ? 'light dark' : pref);
    }

    const root = document.documentElement;
    root.classList.remove('light', 'dark');
    if (pref === 'light' || pref === 'dark') {
        root.classList.add(pref);
    }
}

export function applyDocumentTheme(theme: ThemeKey): void {
    if (typeof document === 'undefined') {
        return;
    }

    const root = document.documentElement;
    if (theme === 'editorial') {
        root.removeAttribute('data-theme');
    } else {
        root.setAttribute('data-theme', theme);
    }
}

const preference = ref<ColorSchemePreference>('system');
const systemScheme = ref<ResolvedColorScheme>('light');

function syncFromEnvironment(): void {
    systemScheme.value = getSystemScheme();
    preference.value = readStoredPreference();
    applySchemeToDom(preference.value);
}

export function useTheme() {
    const resolvedScheme = computed<ResolvedColorScheme>(() =>
        preference.value === 'system' ? systemScheme.value : preference.value,
    );

    function setPreference(next: ColorSchemePreference): void {
        preference.value = next;
        writeStoredPreference(next);
        applySchemeToDom(next);
    }

    function toggleScheme(): void {
        const target: ResolvedColorScheme = resolvedScheme.value === 'dark' ? 'light' : 'dark';
        const currentSystem = getSystemScheme();
        systemScheme.value = currentSystem;

        if (target === currentSystem) {
            setPreference('system');
        } else {
            setPreference(target);
        }
    }

    function handleStorage(event: StorageEvent): void {
        if (event.key !== STORAGE_KEY && event.key !== null) {
            return;
        }

        const next: ColorSchemePreference =
            event.newValue === 'light' || event.newValue === 'dark' ? event.newValue : 'system';
        preference.value = next;
        applySchemeToDom(next);
    }

    function handleMediaChange(event: MediaQueryListEvent): void {
        systemScheme.value = event.matches ? 'dark' : 'light';
        // Intentionally preserve any explicit stored preference on OS scheme change.
    }

    let mediaQueryList: MediaQueryList | null = null;

    onMounted(() => {
        syncFromEnvironment();

        window.addEventListener('storage', handleStorage);

        if (typeof window.matchMedia === 'function') {
            mediaQueryList = window.matchMedia(MEDIA_QUERY);
            if (typeof mediaQueryList.addEventListener === 'function') {
                mediaQueryList.addEventListener('change', handleMediaChange);
            }
        }
    });

    onBeforeUnmount(() => {
        if (typeof window !== 'undefined') {
            window.removeEventListener('storage', handleStorage);
        }

        if (mediaQueryList && typeof mediaQueryList.removeEventListener === 'function') {
            mediaQueryList.removeEventListener('change', handleMediaChange);
        }
    });

    return {
        preference,
        systemScheme,
        resolvedScheme,
        setPreference,
        toggleScheme,
        applyDocumentTheme,
    };
}
