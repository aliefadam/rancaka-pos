import { expect, test } from '@playwright/test';

async function login(page, username = 'e2e.transfer.sender') {
    await page.goto('/login');
    await page.getByLabel('Username').fill(username);
    await page.getByLabel('Password').fill('Playwright123!');
    await page.getByRole('button', { name: /masuk/i }).click();
    await expect(page).not.toHaveURL(/\/login$/);
}

async function openPos(page) {
    await page.goto('/tenant/pos');
    await expect(page.getByRole('heading', { name: 'Keranjang' })).toBeVisible();
}

const toasts = (page) => page.locator('.app-toast');

test('L-01 dan L-03 pop-up tunai menampilkan kembalian dengan satu notifikasi', async ({ page }) => {
    await login(page);
    await openPos(page);
    await page.getByRole('button', { name: /E2E Air Mineral/ }).click();
    await page.getByPlaceholder('Jumlah uang diterima').fill('20000');
    await page.getByRole('button', { name: /\bBayar$/ }).click();

    const dialog = page.getByRole('dialog', { name: 'Transaksi Selesai!' });
    await expect(dialog.getByRole('heading', { name: 'Transaksi Selesai!' })).toBeVisible();
    await expect(dialog.getByText('Rp 12.000')).toBeVisible();
    await expect(dialog.getByText('Rp 20.000')).toBeVisible();
    await expect(dialog.getByText('Kembalian')).toBeVisible();
    await expect(dialog.getByText('Rp 8.000')).toBeVisible();
    await expect(toasts(page)).toHaveCount(1);
    await expect(toasts(page)).toContainText(/Transaksi TRX.* berhasil\./);
    if (process.env.SHOT) await page.screenshot({ path: process.env.SHOT + '/l01.png' });
});

test('L-03 menahan transaksi dua kali memunculkan satu notifikasi per aksi', async ({ page }) => {
    await login(page);
    await openPos(page);

    for (const expected of [1, 2]) {
        await page.getByRole('button', { name: /E2E Air Mineral/ }).click();
        await page.getByRole('button', { name: /\bTahan$/ }).click();
        await expect(page.getByText('Keranjang kosong')).toBeVisible();
        await expect(toasts(page)).toHaveCount(expected);
    }
    // Memuat ulang data saat jendela kembali fokus tidak boleh mengulang notifikasi.
    await expect(toasts(page)).toHaveCount(0, { timeout: 8000 });
    await page.evaluate(() => window.dispatchEvent(new Event('focus')));
    await page.waitForTimeout(1000);
    await expect(toasts(page)).toHaveCount(0);
});
