import { computed, ref } from 'vue';

export const CONSENT_COOKIE_NAME = 'cc_consent';
export const CONSENT_VERSION = 'v1';
const COOKIE_MAX_AGE_SECONDS = 365 * 24 * 60 * 60;

export interface ConsentPreferences {
    version: string;
    externalMaps: boolean;
}

export function serializeConsentCookie(prefs: ConsentPreferences): string {
    return `${prefs.version}:maps=${prefs.externalMaps ? '1' : '0'}`;
}

export function parseConsentCookie(raw: string | null | undefined): ConsentPreferences | null {
    if (!raw) {
        return null;
    }

    const trimmed = raw.trim();
    const match = /^v1:maps=([01])$/.exec(trimmed);
    if (!match) {
        return null;
    }

    return {
        version: CONSENT_VERSION,
        externalMaps: match[1] === '1',
    };
}

export function readConsentFromCookieString(cookieString: string): ConsentPreferences | null {
    if (!cookieString) {
        return null;
    }

    const prefix = `${CONSENT_COOKIE_NAME}=`;
    const parts = cookieString.split(';');
    for (const part of parts) {
        const item = part.trim();
        if (item.startsWith(prefix)) {
            const value = item.slice(prefix.length);
            try {
                return parseConsentCookie(decodeURIComponent(value));
            } catch {
                return parseConsentCookie(value);
            }
        }
    }

    return null;
}

const consentState = ref<ConsentPreferences | null>(null);
const settingsOpen = ref(false);
let initialized = false;

function ensureInitialized(): void {
    if (initialized || typeof document === 'undefined') {
        return;
    }

    initialized = true;
    consentState.value = readConsentFromCookieString(document.cookie);
}

function persistConsent(externalMaps: boolean): void {
    const next: ConsentPreferences = {
        version: CONSENT_VERSION,
        externalMaps,
    };

    consentState.value = next;

    if (typeof document !== 'undefined') {
        const encoded = encodeURIComponent(serializeConsentCookie(next));
        const secure = typeof window !== 'undefined' && window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = `${CONSENT_COOKIE_NAME}=${encoded}; Path=/; Max-Age=${COOKIE_MAX_AGE_SECONDS}; SameSite=Lax${secure}`;
    }

    settingsOpen.value = false;
}

export function useCookieConsent() {
    ensureInitialized();

    const hasDecided = computed(() => consentState.value !== null);
    const allowsExternalMaps = computed(() => consentState.value?.externalMaps === true);

    function acceptAll(): void {
        persistConsent(true);
    }

    function acceptNecessary(): void {
        persistConsent(false);
    }

    function setExternalMaps(allowed: boolean): void {
        persistConsent(allowed);
    }

    function openSettings(): void {
        settingsOpen.value = true;
    }

    function closeSettings(): void {
        settingsOpen.value = false;
    }

    return {
        consentState,
        hasDecided,
        allowsExternalMaps,
        settingsOpen,
        acceptAll,
        acceptNecessary,
        setExternalMaps,
        openSettings,
        closeSettings,
    };
}
