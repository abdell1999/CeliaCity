import 'leaflet/dist/leaflet.css';
import '../css/app.css';

import { installThemeFlow } from '@/composables/useTheme';
import { createAppI18n, createAppLocalePlugin, SUPPORTED_LOCALES, type SupportedLocale } from '@/i18n';
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h, type DefineComponent } from 'vue';

const appName = import.meta.env.VITE_APP_NAME || 'CeliaCity';

function readServerLocale(): SupportedLocale {
    if (typeof document === 'undefined') {
        return 'es';
    }
    const lang = document.documentElement.lang?.slice(0, 2).toLowerCase();
    return (SUPPORTED_LOCALES as readonly string[]).includes(lang) ? (lang as SupportedLocale) : 'es';
}

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const i18n = createAppI18n(readServerLocale());
        const localePlugin = createAppLocalePlugin(i18n);
        const vueApp = createApp({ render: () => h(App, props) });
        installThemeFlow(vueApp);
        vueApp.use(plugin).use(i18n).use(localePlugin).mount(el);
    },
    progress: {
        color: '#3730a3',
    },
});
