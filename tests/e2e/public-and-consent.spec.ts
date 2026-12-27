import { expect, test } from '@playwright/test';

test.describe('Public experience, legal compliance, i18n and theme', () => {
    test('renders platform home with active municipalities and no console errors', async ({ page }) => {
        const errors: string[] = [];
        page.on('pageerror', (err) => errors.push(err.message));
        page.on('console', (msg) => {
            if (msg.type() === 'error') {
                errors.push(msg.text());
            }
        });

        await page.goto('/');
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Purullena' })).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Macael' })).toBeVisible();
        await expect(page.getByRole('region', { name: /privacidad/i })).toBeVisible();

        expect(errors).toEqual([]);
    });

    test('blocks OpenStreetMap tiles until explicit consent and unlocks on accept', async ({ page }) => {
        const osmRequests: string[] = [];
        page.on('request', (req) => {
            if (req.url().includes('tile.openstreetmap.org')) {
                osmRequests.push(req.url());
            }
        });

        await page.goto('/t/purullena/guia');

        // Banner visible on first visit; reject optional cookies.
        await page.getByRole('button', { name: 'Solo necesarias' }).click();
        await expect(page.getByRole('region', { name: /privacidad/i })).toBeHidden();

        const cookiesAfterReject = await page.context().cookies();
        const consentAfterReject = cookiesAfterReject.find((c) => c.name === 'cc_consent');
        expect(decodeURIComponent(consentAfterReject?.value ?? '')).toBe('v1:maps=0');

        // Switch to map view on guide page.
        const mapTab = page.getByRole('button', { name: /^mapa$/i });
        if (await mapTab.isVisible()) {
            await mapTab.click();
        }

        await expect(page.getByText(/bloqueado por privacidad/i)).toBeVisible();
        expect(osmRequests).toEqual([]);

        // Click "Cargar mapa" to explicitly authorize OpenStreetMap.
        await page.getByRole('button', { name: 'Cargar mapa' }).click();

        const cookiesAfterAccept = await page.context().cookies();
        const consentAfterAccept = cookiesAfterAccept.find((c) => c.name === 'cc_consent');
        expect(decodeURIComponent(consentAfterAccept?.value ?? '')).toBe('v1:maps=1');
        await expect(page.locator('.leaflet-container')).toBeVisible();
    });

    test('serves legal pages with real storage inventory table', async ({ page }) => {
        await page.goto('/legal/aviso-legal');
        await expect(page.getByRole('heading', { level: 1, name: /aviso legal/i })).toBeVisible();

        await page.getByRole('link', { name: /política de privacidad/i }).first().click();
        await expect(page).toHaveURL(/\/legal\/privacidad/);
        await expect(page.getByRole('heading', { level: 1, name: /privacidad/i })).toBeVisible();

        await page.getByRole('link', { name: /política de cookies/i }).first().click();
        await expect(page).toHaveURL(/\/legal\/cookies/);
        await expect(page.getByRole('cell', { name: 'celiacity_session' })).toBeVisible();
        await expect(page.getByRole('cell', { name: 'cc_consent' })).toBeVisible();
        await expect(page.getByRole('cell', { name: 'color-scheme' })).toBeVisible();
    });

    test('switches locale to Arabic RTL and back to English LTR cleanly', async ({ page }) => {
        await page.goto('/');
        await page.getByRole('button', { name: 'Solo necesarias' }).click();

        const select = page.getByRole('combobox').first();
        await select.selectOption('ar');
        await expect(page.locator('html')).toHaveAttribute('lang', 'ar');
        await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');

        await page.reload();
        await expect(page.locator('html')).toHaveAttribute('lang', 'ar');
        await expect(page.locator('html')).toHaveAttribute('dir', 'rtl');

        await page.getByRole('combobox').first().selectOption('en');
        await expect(page.locator('html')).toHaveAttribute('lang', 'en');
        await expect(page.locator('html')).toHaveAttribute('dir', 'ltr');
    });

    test('toggles color theme and persists in localStorage', async ({ page }) => {
        await page.goto('/');
        await page.getByRole('button', { name: 'Solo necesarias' }).click();

        const toggleBtn = page.getByRole('button', { name: /activar modo/i });
        await toggleBtn.click();

        const stored = await page.evaluate(() => window.localStorage.getItem('color-scheme'));
        expect(stored === 'light' || stored === 'dark').toBeTruthy();
    });
});
