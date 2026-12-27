import {
    parseConsentCookie,
    readConsentFromCookieString,
    serializeConsentCookie,
} from '@/composables/useCookieConsent';
import { describe, expect, it } from 'vitest';

describe('useCookieConsent cookie helpers', () => {
    it('serializes and parses valid consent values', () => {
        const accepted = serializeConsentCookie({ version: 'v1', externalMaps: true });
        expect(accepted).toBe('v1:maps=1');
        expect(parseConsentCookie(accepted)).toEqual({ version: 'v1', externalMaps: true });

        const rejected = serializeConsentCookie({ version: 'v1', externalMaps: false });
        expect(rejected).toBe('v1:maps=0');
        expect(parseConsentCookie(rejected)).toEqual({ version: 'v1', externalMaps: false });
    });

    it('returns null for missing, outdated, or malformed values', () => {
        expect(parseConsentCookie(null)).toBeNull();
        expect(parseConsentCookie(undefined)).toBeNull();
        expect(parseConsentCookie('')).toBeNull();
        expect(parseConsentCookie('v0:maps=1')).toBeNull();
        expect(parseConsentCookie('v1:maps=yes')).toBeNull();
        expect(parseConsentCookie('garbage')).toBeNull();
    });

    it('extracts cc_consent from a full document.cookie string', () => {
        expect(
            readConsentFromCookieString('cc_locale=es; cc_consent=v1%3Amaps%3D1; other=value'),
        ).toEqual({ version: 'v1', externalMaps: true });

        expect(readConsentFromCookieString('cc_locale=en; cc_consent=v1:maps=0')).toEqual({
            version: 'v1',
            externalMaps: false,
        });

        expect(readConsentFromCookieString('cc_locale=ar; foo=bar')).toBeNull();
    });
});
