import ar from '@/locales/ar.json';
import en from '@/locales/en.json';
import es from '@/locales/es.json';
import { cookieStorage } from 'locale-flow';
import { createLocalePlugin } from 'locale-flow/vue';
import { createI18n } from 'vue-i18n';

export const SUPPORTED_LOCALES = ['es', 'en', 'ar'] as const;
export type SupportedLocale = (typeof SUPPORTED_LOCALES)[number];
export const LOCALE_COOKIE_NAME = 'cc_locale';

export function createAppI18n(initialLocale: SupportedLocale = 'es') {
    return createI18n({
        legacy: false,
        locale: initialLocale,
        fallbackLocale: 'es',
        messages: {
            es,
            en,
            ar,
        },
    });
}

export function createAppLocalePlugin(i18n: ReturnType<typeof createAppI18n>) {
    return createLocalePlugin({
        available: SUPPORTED_LOCALES,
        fallback: 'es',
        storage: cookieStorage(LOCALE_COOKIE_NAME, {
            maxAge: 60 * 60 * 24 * 365,
            path: '/',
            sameSite: 'lax',
        }),
        i18n,
    });
}
