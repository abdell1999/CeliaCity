import { expect, test } from '@playwright/test';

const ADMIN_EMAIL = process.env.E2E_ADMIN_EMAIL ?? 'admin@macael.example';
const ADMIN_PASSWORD = process.env.DEMO_USER_PASSWORD ?? 'ChangeMe123!';

test.describe('Admin authentication and multilingual place authoring', () => {
    test('logs in, creates a place with EN/AR translations in Awesome Editor, verifies persistence, and cleans up', async ({
        page,
    }) => {
        const suffix = Date.now().toString(36);
        const slug = `e2e-mirador-${suffix}`;
        const esName = `Mirador E2E ${suffix}`;
        const enName = `E2E Viewpoint ${suffix}`;

        await page.goto('/login');
        await page.getByRole('button', { name: 'Solo necesarias' }).click().catch(() => {});

        await page.locator('input[type="email"]').fill(ADMIN_EMAIL);
        await page.locator('input[type="password"]').fill(ADMIN_PASSWORD);
        await page.getByRole('button', { name: /entrar/i }).click();

        await page.waitForURL((url) => !url.pathname.endsWith('/login'));

        await page.goto('/t/macael/admin/lugares/crear');
        await expect(page.getByRole('heading', { level: 1, name: /nuevo lugar/i })).toBeVisible();

        // Fill base Spanish fields
        await page.locator('#place-name').fill(esName);
        await page.locator('#place-slug').fill(slug);
        await page.locator('#place-summary').fill('Resumen temporal de prueba E2E.');

        // Switch to English tab and fill translation
        await page.getByRole('tab', { name: /english/i }).click();
        await page.locator('#place-name-en').fill(enName);
        await page.locator('#place-summary-en').fill('Temporary E2E test summary.');
        await expect(page.locator('.cc-awesome-editor-wrap')).toBeVisible();

        // Switch to Arabic tab and verify RTL editor wrapper
        await page.getByRole('tab', { name: /العربية/i }).click();
        await expect(page.locator('#place-name-ar')).toBeVisible();
        await expect(page.locator('div[dir="rtl"] #place-name-ar')).toBeVisible();

        // Save place
        await page.getByRole('button', { name: /guardar|crear/i }).first().click();
        await page.waitForURL(/\/t\/macael\/admin\/lugares$/);
        await expect(page.getByText(esName)).toBeVisible();

        // Re-open the created place and verify EN translation persisted
        const row = page.locator('tr', { hasText: esName });
        await row.getByRole('link', { name: /editar/i }).click();
        await page.waitForURL(/\/editar$/);
        await page.getByRole('tab', { name: /english/i }).click();
        await expect(page.locator('#place-name-en')).toHaveValue(enName);

        // Clean up: go back to places list and delete temporary E2E place
        await page.goto('/t/macael/admin/lugares');
        const createdRow = page.locator('tr', { hasText: esName });
        await createdRow.getByRole('button', { name: /eliminar/i }).click();
        const dialog = page.getByRole('dialog');
        await expect(dialog).toBeVisible();
        await dialog.getByRole('button', { name: /eliminar/i }).click();
        await expect(page.getByRole('link', { name: esName })).toBeHidden();
    });
});
