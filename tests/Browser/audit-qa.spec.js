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

test('L-04 pencarian menu tersedia di layar HP', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await login(page);
    await page.getByRole('button', { name: 'Cari menu' }).click();
    const search = page.getByPlaceholder('Cari menu...').and(page.locator(':visible'));
    await expect(search).toBeFocused();
    await search.fill('bahan');
    await expect(page.getByRole('button', { name: /Stok bahan/ })).toBeVisible();
    if (process.env.SHOT) await page.screenshot({ path: `${process.env.SHOT}/l04.png` });
    await page.getByRole('button', { name: /Stok bahan/ }).click();
    await expect(page).toHaveURL(/raw-materials/);
    await expect(page.getByRole('button', { name: 'Cari menu' })).toBeVisible();
});

test('L-05 dan L-16 produk jasa berlabel jelas dan tidak ada di pilihan stok', async ({ page }) => {
    await login(page);
    await page.goto('/tenant/products');
    await expect(page.getByText('Stok tidak dilacak').and(page.locator(':visible')).first()).toBeVisible();
    await page.goto('/tenant/stock/products');
    await expect(page.getByText('Stok tidak dilacak')).toBeVisible();

    for (const [button, title] of [['Stok Masuk', 'Stok Masuk'], ['Penyesuaian', 'Penyesuaian Stok']]) {
        await page.getByRole('button', { name: button }).click();
        const dialog = page.getByRole('dialog');
        await expect(dialog.getByRole('heading', { name: title })).toBeVisible();
        await dialog.getByRole('button', { name: /Pilih produk/ }).click();
        await expect(page.getByText(/E2E Air Mineral \(stok:/)).toBeVisible();
        await expect(page.getByText(/E2E Jasa Bungkus \(stok:/)).toHaveCount(0);
        await page.reload();
    }
});

test('L-06, L-07, L-11 riwayat stok berlabel jelas dan bisa disaring', async ({ page }) => {
    await login(page);
    await page.goto('/tenant/stock/products');
    await page.getByRole('button', { name: 'Penyesuaian' }).click();
    const form = page.getByRole('dialog');
    await form.getByRole('button', { name: /Pilih produk/ }).click();
    await page.getByText(/E2E Kopi Botol \(stok:/).click();
    await form.getByLabel(/Jumlah/).fill('1');
    await form.getByRole('button', { name: 'Simpan' }).click();
    await expect(toasts(page)).toHaveCount(1);

    await page.getByRole('button', { name: 'Riwayat', exact: true }).click();
    const dialog = page.getByRole('dialog');
    await expect(dialog.getByRole('cell', { name: 'Terjual', exact: true }).first()).toBeVisible();
    await expect(dialog.getByRole('cell', { name: 'Penyesuaian', exact: true })).toBeVisible();
    await expect(dialog.getByText('keluar-transaksi')).toHaveCount(0);

    // Pilihan filter pertama harus langsung berlaku.
    await dialog.getByRole('button', { name: 'Semua tipe' }).click();
    await page.getByRole('button', { name: 'Penyesuaian', exact: true }).or(page.getByRole('option', { name: 'Penyesuaian' })).last().click();
    await expect(dialog.getByRole('cell', { name: 'Terjual', exact: true })).toHaveCount(0);
    await expect(dialog.getByRole('cell', { name: 'Penyesuaian', exact: true })).toHaveCount(1);
    if (process.env.SHOT) await page.screenshot({ path: `${process.env.SHOT}/l11.png` });
    await dialog.getByRole('button', { name: 'Hapus filter' }).click();
    await expect(dialog.getByRole('cell', { name: 'Terjual', exact: true }).first()).toBeVisible();
    await dialog.getByLabel('Sampai tanggal').fill('01/01/2020');
    await expect(dialog.getByText('Tidak ada mutasi stok yang cocok dengan filter.').first()).toBeVisible();
});

test('L-12 transaksi ditahan memakai nomor urut, bukan ID', async ({ page }) => {
    await login(page);
    await openPos(page);
    await page.getByRole('button', { name: /^Ditahan/ }).click();
    const dialog = page.getByRole('dialog');
    await expect(dialog.getByText(/^Ditahan 1 · \d{2}\.\d{2}$/)).toBeVisible();
    await expect(dialog.getByText(/^Ditahan 2 · \d{2}\.\d{2}$/)).toBeVisible();
    await expect(dialog.getByText(/Transaksi #/)).toHaveCount(0);
    await expect(dialog.getByRole('button', { name: /^Hapus Ditahan 1/ })).toBeVisible();
    if (process.env.SHOT) await page.screenshot({ path: `${process.env.SHOT}/l12.png` });
});

test('L-13 tombol di Akses Karyawan punya nama', async ({ page }) => {
    await login(page);
    await page.goto('/tenant/roles');
    await expect(page.getByRole('button', { name: 'Ubah akses E2E Lihat Kasir' })).toHaveAttribute('title', 'Ubah');
    await expect(page.getByRole('button', { name: 'Hapus akses E2E Lihat Kasir' })).toHaveAttribute('title', 'Hapus');
});

test('L-14 detail transaksi tunai menampilkan uang diterima dan kembalian', async ({ page }) => {
    await login(page);
    await page.goto('/tenant/reports/transactions');
    await page.getByRole('button', { name: /^Lihat transaksi/ }).and(page.locator(':visible')).last().click();
    const dialog = page.getByRole('dialog');
    await expect(dialog.getByText('Uang diterima')).toBeVisible();
    await expect(dialog.getByText('Rp 20.000')).toBeVisible();
    await expect(dialog.getByText('Kembalian')).toBeVisible();
    await expect(dialog.getByText('Rp 8.000')).toBeVisible();
    if (process.env.SHOT) await page.screenshot({ path: `${process.env.SHOT}/l14.png` });
});

test('L-15 tabel sesi kasir muat di layar 1360 px tanpa digeser', async ({ page }) => {
    await page.setViewportSize({ width: 1360, height: 768 });
    await login(page);
    await page.goto('/tenant/reports/shifts');
    await expect(page.getByRole('columnheader', { name: 'Selisih' })).toBeVisible();
    const overflow = await page.locator('table').evaluate((table) => table.parentElement.scrollWidth - table.parentElement.clientWidth);
    expect(overflow).toBeLessThanOrEqual(0);
    if (process.env.SHOT) await page.screenshot({ path: `${process.env.SHOT}/l15.png` });
});
