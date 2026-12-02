import { expect, test } from '@playwright/test';

test('karyawan tanpa izin kasir tidak melihat menu atau tombol jualan', async ({ page }) => {
    await page.goto('/login');
    await page.getByLabel('Username').fill('e2e.dashboard.employee');
    await page.getByLabel('Password').fill('Playwright123!');
    await page.getByRole('button', { name: /masuk/i }).click();
    await expect(page).toHaveURL(/\/tenant\/dashboard/);
    await expect(page.getByRole('link', { name: 'Jualan', exact: true })).toHaveCount(0);
    await expect(page.getByRole('link', { name: /Penjualan bon/ })).toHaveCount(0);
    await expect(page.getByRole('link', { name: /Buka kasir/i })).toHaveCount(0);
});
