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

test('L-09 kas aktual kosong dan selisih baru tampil setelah diisi', async ({ page }) => {
    await login(page);
    await openPos(page);
    await page.getByRole('button', { name: 'Mulai sesi' }).click();
    await page.getByLabel(/Uang di laci saat mulai/).fill('200000');
    await page.getByRole('button', { name: 'Mulai sesi kasir' }).click();
    await page.getByRole('button', { name: 'Tutup sesi' }).click();

    const cash = page.getByLabel(/Kas Aktual di Laci/);
    await expect(cash).toHaveValue('');
    await expect(page.getByText('Selisih Kas')).toHaveCount(0);
    await expect(page.getByText(/Kas kurang/)).toHaveCount(0);
    await expect(page.getByRole('button', { name: 'Isi Kas Aktual Dulu' })).toBeDisabled();

    await cash.fill('150000');
    await expect(page.getByText('Kas kurang Rp 50.000')).toBeVisible();
    await expect(page.getByText('Selisih Kas')).toBeVisible();
    await cash.fill('200000');
    await expect(page.getByRole('button', { name: 'Tutup Sesi Kasir' })).toBeEnabled();
});

test('L-10 harga di atas batas langsung diberi pesan', async ({ page }) => {
    await login(page);
    await page.goto('/tenant/products');
    await page.getByRole('button', { name: /Tambah Produk/ }).first().click();
    const price = page.getByLabel(/Harga jual/);
    await price.fill('999999999999');
    await expect(page.getByText('Harga maksimal Rp 99.999.999.')).toBeVisible();
    await price.fill('99999999');
    await expect(page.getByText('Harga maksimal Rp 99.999.999.')).toHaveCount(0);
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
