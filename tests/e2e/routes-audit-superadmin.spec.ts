import { expect, test } from '@playwright/test';

const SUPERADMIN_EMAIL = process.env.E2E_SUPERADMIN_EMAIL ?? 'superadmin@celiacity.example';
const DEMO_PASSWORD = process.env.DEMO_USER_PASSWORD ?? 'ChangeMe123!';

test.describe('Guided routes, GPX, audit log, superadmin and PWA', () => {
    test('browses Macael guided route and exports valid GPX 1.1', async ({ page, request }) => {
        const errors: string[] = [];
        page.on('pageerror', (err) => errors.push(err.message));

        await page.goto('/t/macael/rutas');
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
        await expect(page.getByRole('heading', { name: 'Ruta del Mármol' })).toBeVisible();

        await page.getByRole('link', { name: /ver ruta/i }).first().click();
        await expect(page).toHaveURL(/\/t\/macael\/rutas\/ruta-del-marmol/);
        await expect(page.getByRole('heading', { level: 1, name: 'Ruta del Mármol' })).toBeVisible();
        await expect(page.locator('ol li')).toHaveCount(5);

        const gpxRes = await request.get('/t/macael/rutas/ruta-del-marmol/gpx');
        expect(gpxRes.status()).toBe(200);
        expect(gpxRes.headers()['content-type']).toContain('application/gpx+xml');
        const gpxBody = await gpxRes.text();
        expect(gpxBody).toContain('<rte>');
        expect(gpxBody).toContain('<rtept ');

        expect(errors).toEqual([]);
    });

    test('exposes valid PWA webmanifest with proper MIME type', async ({ request }) => {
        const res = await request.get('/manifest.webmanifest');
        expect(res.status()).toBe(200);
        expect(res.headers()['content-type']).toContain('application/manifest+json');
        const body = (await res.json()) as { name?: string; display?: string };
        expect(body.name).toBe('CeliaCity');
        expect(body.display).toBe('standalone');
    });

    test('allows superadmin to view municipalities and tenant audit log', async ({ page }) => {
        await page.goto('/login');
        await page.getByRole('button', { name: 'Solo necesarias' }).click().catch(() => {});

        await page.locator('input[type="email"]').fill(SUPERADMIN_EMAIL);
        await page.locator('input[type="password"]').fill(DEMO_PASSWORD);
        await page.getByRole('button', { name: /entrar/i }).click();
        await page.waitForURL((url) => !url.pathname.endsWith('/login'));

        await page.goto('/superadmin/municipios');
        await expect(page.getByRole('heading', { level: 1, name: /municipios/i })).toBeVisible();
        await expect(page.getByRole('cell', { name: 'macael', exact: true })).toBeVisible();
        await expect(page.getByRole('cell', { name: 'purullena', exact: true })).toBeVisible();

        await page.goto('/t/macael/admin/actividad');
        await expect(page.getByRole('heading', { level: 1, name: /actividad/i })).toBeVisible();
    });
});
