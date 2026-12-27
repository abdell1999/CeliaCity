import type { ThemeKey } from '@/types';
import {
    applyTheme,
    createThemeController,
    localStorageStorage,
    type ResolvedTheme,
    type ThemePreference,
    type ThemeState,
} from 'theme-flow';
import { useTheme as useThemeFlow } from 'theme-flow/vue';
import type { App } from 'vue';
import { provideTheme } from 'theme-flow/vue';

export type ColorSchemePreference = ThemePreference;
export type ResolvedColorScheme = ResolvedTheme;

function applyWithColorSchemeMeta(state: ThemeState): void {
    applyTheme(state, {
        target: 'html',
        darkClass: 'dark',
        lightClass: 'light',
        colorScheme: true,
    });

    if (typeof document === 'undefined') {
        return;
    }

    const meta = document.querySelector('meta[name="color-scheme"]');
    if (meta) {
        meta.setAttribute('content', state.preference === 'system' ? 'light dark' : state.preference);
    }
}

export const themeController = createThemeController({
    storage: localStorageStorage('color-scheme'),
    default: 'system',
    apply: applyWithColorSchemeMeta,
});

export function installThemeFlow(app: App): void {
    provideTheme(app, themeController);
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

export function useTheme() {
    const flow = useThemeFlow(themeController);

    function toggleScheme(): void {
        const target: ResolvedTheme = flow.resolved.value === 'dark' ? 'light' : 'dark';
        if (target === (flow.systemDark.value ? 'dark' : 'light')) {
            void flow.setPreference('system');
        } else {
            void flow.setPreference(target);
        }
    }

    return {
        preference: flow.preference,
        systemDark: flow.systemDark,
        resolvedScheme: flow.resolved,
        ready: flow.ready,
        setPreference: flow.setPreference,
        toggleScheme,
        applyDocumentTheme,
    };
}
