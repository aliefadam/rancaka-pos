import { expect, test } from '@playwright/test';

async function login(page, username = 'e2e.transfer.sender') {
    await page.goto('/login');
    await page.getByLabel('Username').fill(username);
    await page.getByLabel('Password').fill('Playwright123!');
    await page.getByRole('button', { name: /masuk/i }).click();
    await expect(page).not.toHaveURL(/\/login$/);
    await page.goto('/tenant/pos');
    await expect(page.getByRole('heading', { name: 'Keranjang' })).toBeVisible();
}

async function addProduct(page, name) {
    await page.getByRole('button', { name: new RegExp(name) }).click();
}

test('KSR-02 keranjang kosong ringkas dan catatan serta diskon tertutup per barang', async ({ page }) => {
    await login(page);
    await expect(page.getByText('Keranjang kosong')).toBeVisible();
    await expect(page.getByText('Diskon transaksi')).toBeHidden();
    await expect(page.getByPlaceholder('Jumlah uang diterima')).toBeHidden();

    await addProduct(page, 'E2E Air Mineral');
    await addProduct(page, 'E2E Kopi Botol');
    const firstDetails = page.getByRole('button', { name: /catatan & diskon untuk E2E Air Mineral/i });
    const secondDetails = page.getByRole('button', { name: /Catatan & diskon untuk E2E Kopi Botol/ });
    await expect(firstDetails).toHaveAttribute('aria-expanded', 'false');
    await expect(secondDetails).toHaveAttribute('aria-expanded', 'false');
    await expect(page.getByRole('textbox', { name: 'Catatan E2E Air Mineral' })).toBeHidden();
    await firstDetails.click();
    await expect(firstDetails).toHaveAttribute('aria-expanded', 'true');
    await expect(secondDetails).toHaveAttribute('aria-expanded', 'false');
    await page.getByRole('textbox', { name: 'Catatan E2E Air Mineral' }).fill('Tanpa es');
    await firstDetails.click();
    await firstDetails.click();
    await expect(page.getByRole('textbox', { name: 'Catatan E2E Air Mineral' })).toHaveValue('Tanpa es');
});

test('KSR-03 barang satu harga tidak menampilkan pilihan harga', async ({ page }) => {
    await login(page);
    await addProduct(page, 'E2E Air Mineral');
    await expect(page.getByRole('dialog', { name: 'E2E Air Mineral' })).toHaveCount(0);
    await expect(page.getByText('Harga utama', { exact: true })).toHaveCount(0);
});

test('KSR-05 jasa tanpa stok tidak menampilkan angka stok atau pesan stok pada pemilih harga', async ({ page }) => {
    await login(page);
    const service = page.getByRole('button', { name: /E2E Jasa Bungkus/ });
    await expect(service).not.toContainText('95');
    await expect(service).not.toContainText('tersedia');
    await service.click();
    const dialog = page.getByRole('dialog', { name: 'E2E Jasa Bungkus' });
    await expect(dialog.getByRole('heading', { name: 'E2E Jasa Bungkus' })).toBeVisible();
    await expect(dialog).not.toContainText(/stok/i);
    await dialog.getByRole('button', { name: /Paket/ }).click();
    await expect(page.getByRole('textbox', { name: 'Jumlah E2E Jasa Bungkus' })).toBeVisible();
});

test('KSR-06 pilihan uang tunai hanya menampilkan nominal yang cukup', async ({ page }) => {
    await login(page);
    await addProduct(page, 'E2E Air Mineral');
    await expect(page.getByRole('button', { name: 'Rp 50rb' })).toBeVisible();
    await expect(page.getByRole('button', { name: 'Rp 100rb' })).toBeVisible();
    await page.getByRole('textbox', { name: 'Jumlah E2E Air Mineral' }).fill('5');
    await expect(page.getByRole('button', { name: 'Rp 50rb' })).toHaveCount(0);
    await page.getByRole('button', { name: 'Rp 100rb' }).click();
    await expect(page.getByPlaceholder('Jumlah uang diterima')).toHaveValue('100.000');
});

test('AKS-02 izin lihat kasir saja menonaktifkan tindakan penjualan dan menjelaskan alasannya', async ({ page }) => {
    await login(page, 'e2e.pos.readonly');
    await addProduct(page, 'E2E Air Mineral');
    await expect(page.getByRole('button', { name: /\bTahan$/ })).toBeDisabled();
    await expect(page.getByRole('button', { name: /\bBayar$/ })).toBeDisabled();
    await expect(page.getByText(/tidak (memiliki|punya) izin|hanya (dapat|bisa) melihat/i)).toBeVisible();
});
