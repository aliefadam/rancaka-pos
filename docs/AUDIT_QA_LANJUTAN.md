# Audit QA Lanjutan — Rancaka POS

- Aplikasi: Rancaka POS v1.3.0 — https://rancaka.id
- Tenant / akun: Rumah Anabul Petshop, akun test (nama tampilan "Rina", role pemilik)
- Tanggal pengujian: Senin, 7 Desember 2026, 20.20–20.40 WIB
- Acuan: Laporan Audit QA 3 Agustus 2026 (rancaka.dokterkoding.com, 49 temuan) dan daftar perbaikan untuk video tutorial per 1 Desember 2026
- Cakupan: Hanya temuan yang masih kurang. Temuan yang sudah beres diringkas di Bagian 1.

Sumber: `Laporan_Audit_QA_Lanjutan_Rancaka_POS.docx`. Dokumen ini adalah versi kerja; status pengerjaan dicatat di sini.

Arti status (sama dengan `PRD_UX_REVIEW_ULANG.md`): **Belum** = belum dikerjakan; **Perlu diuji** = sudah dikerjakan dan lolos tes otomatis, menunggu pengecekan pemilik proyek; **Selesai** = sudah dicek oleh pemilik proyek.

## 1. Ringkasan

Kelima temuan KRITIS dari audit Agustus sudah beres. Masih ada 16 hal yang perlu ditindaklanjuti: **2 Tinggi, 8 Sedang, 6 Rendah** (termasuk 4 temuan baru dari pengujian hari ini). Setiap temuan di Bagian 3 disertai tangkapan layar sebagai bukti; area yang dimaksud ditandai kotak kuning.

Untuk produksi video tutorial, penghambat utamanya tinggal **L-01 (pop-up tanpa kembalian)** dan **L-03 (notifikasi ganda)**, karena keduanya tampil di adegan transaksi pertama (Video 2).

**Sudah beres dan terverifikasi:** K-01 sampai K-05 (debug tidak bocor, stok bahan baku dibatasi di kasir, pembatalan mengembalikan bahan baku, struk batal bertanda "TRANSAKSI DIBATALKAN", sesi tidak bisa ditutup bila ada transaksi ditahan); T-01 (alasan + password wajib saat membatalkan); T-02 dan S-15 (kas aktual wajib, selisih kas, QRIS dipisah); T-06; T-09 (matriks akses lengkap, izin batal tidak aktif bawaan untuk Kasir); T-11; T-12; T-13; S-01; S-02; S-04; S-05; S-06; S-09 (Riwayat transaksi); S-20; serta perbaikan video: form Tambah Produk, placeholder, "Invalid Date", angka terpotong di laporan, dan angka "5.0000" di Cek stok.

## 2. Daftar Temuan dan Status

| Kode | Tingkat | Temuan | Acuan lama | Status audit | Pengerjaan |
|---|---|---|---|---|---|
| L-01 | Tinggi | Pop-up "Transaksi Selesai" tidak menampilkan kembalian | Catatan video (1 Des) | Belum diperbaiki | Perlu diuji |
| L-02 | Tinggi | Ringkasan Pembayaran di Riwayat Transaksi ikut menghitung transaksi yang dibatalkan | Temuan baru | Baru | Perlu diuji |
| L-03 | Sedang | Notifikasi ganda untuk satu aksi | S-08 | Belum diperbaiki | Perlu diuji |
| L-04 | Sedang | Kolom "Cari menu" tidak tersedia di layar HP | Catatan video (1 Des) | Belum diperbaiki | Perlu diuji |
| L-05 | Sedang | Produk yang tidak melacak stok muncul di pilihan Penyesuaian Stok | T-04 | Belum diperbaiki | Perlu diuji |
| L-06 | Sedang | Pengembalian stok akibat pembatalan dicatat bertipe "penyesuaian" | T-08 | Belum diperbaiki | Perlu diuji |
| L-07 | Sedang | Riwayat mutasi tidak punya catatan stok awal | T-07 | Belum diperbaiki | Perlu diuji |
| L-08 | Sedang | Data bahan baku di halaman Produk selalu bertanda stok menipis | T-05 | Belum diperbaiki | Perlu diuji |
| L-09 | Sedang | Kas aktual di dialog Tutup Sesi sudah terisi 0 | Temuan baru | Baru | Perlu diuji |
| L-10 | Sedang | Batas maksimum harga produk tidak divalidasi di form | K-01 (sisa) | Sebagian | Perlu diuji |
| L-11 | Rendah | Riwayat mutasi tanpa filter, label tipe mentah | S-18 | Belum diperbaiki | Perlu diuji |
| L-12 | Rendah | ID internal tampil di daftar Transaksi Ditahan | S-21 | Belum diperbaiki | Perlu diuji |
| L-13 | Rendah | Tombol ikon tanpa nama di halaman Akses Karyawan | S-09 (sisa) | Sebagian | Perlu diuji |
| L-14 | Rendah | Detail Transaksi tidak menampilkan uang diterima dan kembalian | Temuan baru | Baru | Perlu diuji |
| L-15 | Rendah | Tabel Riwayat Sesi Kasir harus digeser ke samping | Temuan baru | Baru | Perlu diuji |
| L-16 | Rendah | Label "Tanpa stok" untuk produk jasa | T-03 (sisa) | Sebagian | Perlu diuji |

## 3. Rincian Temuan

### Tingkat Tinggi

#### L-01 — Pop-up "Transaksi Selesai" tidak menampilkan kembalian

- Status: **Perlu diuji**
- Tingkat: Tinggi
- Acuan / status audit: Catatan video (1 Des) · Belum diperbaiki
- Lokasi: Kasir › Jualan
- Langkah: Masukkan 2× Pedigree Pouch Chicken 130g (Rp 19.000), metode Tunai, uang diterima Rp 20.000, lalu Bayar (TRX20261207-0001).
- Hasil: Pop-up hanya berisi "Transaksi Selesai!" dan tombol Cetak via Rancaka Print / Buka Struk / Tutup. Kembalian Rp 1.000 hanya terlihat di keranjang sebelum Bayar dan di struk.
- Dampak: Kasir harus mengingat kembalian sebelum menekan Bayar; rawan salah kembalian saat ramai. Menjadi penghambat Video Tutorial 2.
- Rekomendasi: Tampilkan Total, Uang diterima, dan Kembalian (huruf besar) di pop-up untuk pembayaran tunai.
- Implementasi: Pop-up di `Pos/Index.jsx` menampilkan Total, Uang diterima, dan Kembalian (huruf besar) untuk pembayaran tunai. Angkanya dikirim server setelah transaksi tersimpan (`PosController.php`). Tes: `AuditQaLanjutanTest.php`, `audit-qa.spec.js`.

![Gambar 1](audit-qa-lanjutan/gambar-01.png)

*Gambar 1. Keranjang sebelum Bayar: kembalian Rp 1.000 hanya tampil di sini*

![Gambar 2](audit-qa-lanjutan/gambar-02.png)

*Gambar 2. Pop-up setelah Bayar: tidak ada uang diterima maupun kembalian*

#### L-02 — Ringkasan Pembayaran di Riwayat Transaksi ikut menghitung transaksi yang dibatalkan

- Status: **Perlu diuji**
- Tingkat: Tinggi
- Acuan / status audit: Temuan baru · Baru
- Lokasi: Kasir › Riwayat transaksi (kartu Ringkasan Pembayaran)
- Langkah: Batalkan TRX20261207-0002 (Tunai Rp 60.000), lalu muat ulang halaman.
- Hasil: Kartu Tunai tetap "17 · Rp 2.045.000" (angka sebelum pembatalan). Seharusnya 16 · Rp 1.985.000. Beranda sudah benar (penjualan hari ini Rp 44.000, 2 transaksi).
- Dampak: Angka antarmenu tidak cocok; rekap kas dari halaman ini akan lebih besar dari uang sebenarnya.
- Rekomendasi: Kecualikan status Dibatalkan dari ringkasan pembayaran, atau tampilkan terpisah ("Dibatalkan: 1 · Rp 60.000").
- Implementasi: Ringkasan pembayaran hanya menghitung transaksi selesai (`TransactionHistoryController.php`); yang dibatalkan ditulis terpisah di bawah kartu, misalnya "Dibatalkan: 1 · Rp 60.000". Tes: `AuditQaLanjutanTest.php`.

![Gambar 3](audit-qa-lanjutan/gambar-03.png)

*Gambar 3. Ringkasan Tunai tetap 17 · Rp 2.045.000 walau TRX20261207-0002 sudah Dibatalkan*

![Gambar 4](audit-qa-lanjutan/gambar-04.png)

*Gambar 4. Beranda pada saat yang sama: penjualan hari ini Rp 44.000 dari 2 transaksi (benar)*

### Tingkat Sedang

#### L-03 — Notifikasi ganda untuk satu aksi

- Status: **Perlu diuji**
- Tingkat: Sedang
- Acuan / status audit: S-08 · Belum diperbaiki
- Lokasi: Kasir › Jualan
- Langkah: Bayar transaksi; atau tekan Tahan pada keranjang berisi 1 produk.
- Hasil: Saat bayar muncul dua toast: "Transaksi TRX… berhasil." dan "Pembayaran berhasil.". Saat Tahan muncul "Transaksi ditahan." dua kali, padahal yang tersimpan hanya satu transaksi.
- Dampak: Membingungkan pengguna (terkesan aksi terjadi dua kali) dan mengganggu rekaman video.
- Rekomendasi: Satu toast per aksi. Periksa apakah handler sukses terpanggil dua kali (flash message server + toast klien).
- Implementasi: Penyebabnya pesan server dan pesan dari halaman tampil bersamaan. Kini hanya pesan server yang dipakai saat Bayar dan Tahan, juga saat menyimpan Pengaturan toko, Branding, dan Media yang punya masalah sama. Pesan yang sama dua kali berturut-turut tetap tampil karena `flash.id`. Tes: `AuditQaLanjutanTest.php`, `audit-qa.spec.js`.

![Gambar 5](audit-qa-lanjutan/gambar-02.png)

*Gambar 5. Dua notifikasi sekaligus setelah Bayar (pojok kanan atas)*

![Gambar 6](audit-qa-lanjutan/gambar-06.png)

*Gambar 6. "Transaksi ditahan." muncul dua kali untuk satu transaksi*

#### L-04 — Kolom "Cari menu" tidak tersedia di layar HP

- Status: **Perlu diuji**
- Tingkat: Sedang
- Acuan / status audit: Catatan video (1 Des) · Belum diperbaiki
- Lokasi: Header, lebar < 640 px (diuji 390 px)
- Langkah: Buka Beranda di lebar 390 px, lalu buka menu hamburger.
- Hasil: Input "Cari menu..." tersembunyi (lebar 0) di header maupun di dalam menu hamburger. Tidak ada ikon pencarian pengganti.
- Dampak: Fitur pencarian menu hilang total bagi pengguna HP.
- Rekomendasi: Tampilkan ikon kaca pembesar di header HP yang membuka kolom pencarian, atau taruh kolom cari di bagian atas menu hamburger.
- Implementasi: Di layar HP header punya tombol kaca pembesar yang membuka kolom "Cari menu..." beserta hasilnya (`AdminLayout.jsx`). Tes: `audit-qa.spec.js` pada lebar 390 px.

![Gambar 7](audit-qa-lanjutan/gambar-07.png)

*Gambar 7. Lebar 390 px: header (kiri) dan menu hamburger (kanan) tanpa kolom Cari menu*

#### L-05 — Produk yang tidak melacak stok muncul di pilihan Penyesuaian Stok

- Status: **Perlu diuji**
- Tingkat: Sedang
- Acuan / status audit: T-04 · Belum diperbaiki
- Lokasi: Produk & Stok › Stok › Penyesuaian
- Langkah: Buka dialog Penyesuaian, klik pilihan Produk.
- Hasil: Grooming Kucing (Mandi + Potong Kuku) dan Penitipan Pet Hotel / hari tampil sebagai "(stok: 0 pcs)", padahal di daftar ditulis "Tanpa stok".
- Dampak: Penyesuaian atas produk jasa tidak bermakna dan dua istilah berbeda untuk kondisi yang sama.
- Rekomendasi: Saring pilihan agar hanya produk dengan pelacakan stok aktif. Hal yang sama terjadi di dialog Stok Masuk (sudah dicek).
- Implementasi: Pilihan produk di Stok Masuk dan Penyesuaian hanya memuat produk yang stoknya dilacak (`StockPage.jsx`), dan server menolak produk lainnya (`ProductStockController.php`). Tes: `AuditQaLanjutanTest.php`, `audit-qa.spec.js`.

![Gambar 8](audit-qa-lanjutan/gambar-08.png)

*Gambar 8. Produk jasa tampil sebagai "(stok: 0 pcs)" di pilihan Penyesuaian Stok*

#### L-06 — Pengembalian stok akibat pembatalan dicatat bertipe "penyesuaian"

- Status: **Perlu diuji**
- Tingkat: Sedang
- Acuan / status audit: T-08 · Belum diperbaiki
- Lokasi: Riwayat Mutasi Stok Bahan Baku (dan produk)
- Langkah: Batalkan transaksi berisi produk berresep (TRX20261207-0002).
- Hasil: Muncul +50 ml Shampoo Grooming Curah bertipe "penyesuaian" dengan keterangan "Pembatalan transaksi … (Kasir: Rina; Alasan: Tes QA pembatalan)". Stok sudah kembali dengan benar.
- Dampak: Pembatalan tercampur dengan koreksi stok manual; sulit dipisahkan saat audit.
- Rekomendasi: Tambahkan tipe mutasi khusus "pembatalan" atau "retur".
- Implementasi: Tipe mutasi baru "Pembatalan" dipakai saat transaksi dibatalkan (`TransactionVoidService.php`). Migrasi `2026_12_22_000000` juga memindahkan catatan pembatalan lama ke tipe ini. Tes: `AuditQaLanjutanTest.php`.

![Gambar 9](audit-qa-lanjutan/gambar-09.png)

*Gambar 9. Pengembalian stok karena pembatalan bertipe "penyesuaian"*

#### L-07 — Riwayat mutasi tidak punya catatan stok awal

- Status: **Perlu diuji**
- Tingkat: Sedang
- Acuan / status audit: T-07 · Belum diperbaiki
- Lokasi: Riwayat Mutasi Stok Bahan Baku
- Langkah: Buka riwayat Shampoo Grooming Curah.
- Hasil: 7 catatan: 6 keluar-transaksi dan 1 penyesuaian; tidak ada catatan masuk untuk stok pembukaan. Stok 4.700 ml tidak bisa dicocokkan dengan jumlah mutasi.
- Dampak: Riwayat tidak dapat direkonsiliasi.
- Rekomendasi: Catat mutasi "stok awal" saat produk/bahan baku dibuat dengan stok awal > 0.
- Implementasi: Mutasi "Stok awal" dicatat saat produk atau bahan baku dibuat, diimpor, atau diisi dari data contoh. Perubahan stok lewat form Edit kini juga tercatat sebagai penyesuaian, karena sebelumnya tidak meninggalkan jejak. Tes: `AuditQaLanjutanTest.php`.
- Catatan: Barang lama belum punya catatan stok awal. Lihat dulu hasilnya dengan `php artisan stock:backfill-opening`, lalu simpan dengan `php artisan stock:backfill-opening --apply`. Angkanya dihitung dari stok saat ini dikurangi seluruh mutasi; stok barang tidak berubah.

![Gambar 10](audit-qa-lanjutan/gambar-10.png)

*Gambar 10. Kolom Tipe: hanya keluar-transaksi dan penyesuaian, tanpa catatan stok awal*

#### L-08 — Data bahan baku di halaman Produk selalu bertanda stok menipis

- Status: **Perlu diuji**
- Tingkat: Sedang
- Acuan / status audit: T-05 · Belum diperbaiki
- Lokasi: Respons /tenant/products (prop rawMaterials)
- Langkah: Periksa data halaman Produk.
- Hasil: Ketiga bahan baku bernilai is_low_stock = true, termasuk Kantong Plastik Belanja (300 pcs) dan Shampoo Grooming Curah (4.700 ml). Di /tenant/raw-materials nilainya benar (hanya Pasir Curah 3 kg). Belum terlihat di tampilan.
- Dampak: Berisiko menampilkan peringatan palsu bila data ini dipakai di form resep.
- Rekomendasi: Sertakan kolom stock pada query bahan baku di controller Produk.
- Implementasi: Kolom `stock` disertakan di data bahan baku halaman Produk (`ProductController.php`). Tes: `AuditQaLanjutanTest.php`.

![Gambar 11](audit-qa-lanjutan/gambar-11.png)

*Gambar 11. Stok sebenarnya: Kantong Plastik 300 pcs dan Shampoo 4.700 ml (tidak menipis), namun data halaman Produk menandai is_low_stock = true*

Data /tenant/products → rawMaterials: Kantong Plastik Belanja is_low_stock=true · Pasir Curah untuk Penitipan is_low_stock=true · Shampoo Grooming Curah is_low_stock=true

#### L-09 — Kas aktual di dialog Tutup Sesi sudah terisi 0

- Status: **Perlu diuji**
- Tingkat: Sedang
- Acuan / status audit: Temuan baru · Baru
- Lokasi: Kasir › Tutup sesi
- Langkah: Buka dialog Tutup Sesi Kasir.
- Hasil: Kolom "Kas Aktual di Laci" langsung berisi 0 sehingga langsung muncul "Kas kurang Rp 219.000" dan Selisih Kas -Rp 219.000 sebelum kasir menghitung uang.
- Dampak: Kasir bisa menutup sesi tanpa menghitung uang, dan selisih palsu tercatat.
- Rekomendasi: Biarkan kolom kosong dan wajib diisi; tampilkan selisih setelah angka diketik.
- Implementasi: Kas Aktual di `CloseShiftModal.jsx` mulai kosong; selisih baru tampil setelah angka diketik dan tombol tutup sesi nonaktif selama kosong. Server tetap mewajibkan isian ini. Tes: `AuditQaLanjutanTest.php`, `audit-qa.spec.js`.

![Gambar 12](audit-qa-lanjutan/gambar-12.png)

*Gambar 12. Kas aktual sudah berisi 0 dan selisih -Rp 219.000 langsung tampil*

#### L-10 — Batas maksimum harga produk tidak divalidasi di form

- Status: **Perlu diuji**
- Tingkat: Sedang
- Acuan / status audit: K-01 (sisa) · Sebagian
- Lokasi: Produk › Tambah Produk
- Langkah: Isi harga 999999999999, kosongkan nama, simpan.
- Hasil: Tidak ada lagi error 500 dan halaman debug tidak bocor (sudah beres). Namun hanya Nama dan Kategori yang diberi pesan; harga 999.999.999.999 tidak ditolak.
- Dampak: Harga tidak wajar bisa tersimpan atau memicu error saat nama diisi.
- Rekomendasi: Terapkan aturan numeric|min:0|max:99999999 dengan pesan "Harga maksimal Rp 99.999.999".
- Implementasi: Harga jual, pilihan harga, dan harga di file impor dibatasi Rp 99.999.999 dengan pesan "Harga maksimal Rp 99.999.999." yang langsung tampil di form (`ProductController.php`, `ProductFormModal.jsx`). Harga 999.999.999.999 juga ditolak server saat isian lain valid. Tes: `AuditQaLanjutanTest.php`, `ProductManagementTest.php`, `audit-qa.spec.js`.
- Catatan: Batas ini menggantikan batas lama Rp 999.999.999.999 (perubahan 6 Agustus 2026). Produk lama yang harganya di atas batas tidak bisa disimpan ulang sebelum harganya diturunkan.

![Gambar 13](audit-qa-lanjutan/gambar-13.png)

*Gambar 13. Harga 999.999.999.999 tidak diberi pesan, hanya Nama dan Kategori yang ditolak*

### Tingkat Rendah

#### L-11 — Riwayat mutasi tanpa filter, label tipe mentah

- Status: **Perlu diuji**
- Tingkat: Rendah
- Acuan / status audit: S-18 · Belum diperbaiki
- Lokasi: Riwayat Mutasi Stok Produk & Bahan Baku
- Langkah: Buka Riwayat.
- Hasil: Hanya ada kolom cari nama. Tidak ada filter tanggal atau tipe. Tipe ditulis seperti kode: "keluar-transaksi".
- Dampak: Sulit menelusuri mutasi pada periode tertentu.
- Rekomendasi: Tambahkan filter periode dan tipe; ganti label menjadi "Terjual", "Pembatalan", "Stok masuk", dst.
- Implementasi: Dialog riwayat punya filter tanggal dan tipe, dengan label "Terjual", "Pembatalan", "Stok masuk", "Stok awal", dan seterusnya (`StockHistoryModal.jsx`, `StockMovement.php`). Tes: `AuditQaLanjutanTest.php`, `audit-qa.spec.js`.

![Gambar 14](audit-qa-lanjutan/gambar-14.png)

*Gambar 14. Hanya kolom cari nama; tipe tertulis "keluar-transaksi"*

#### L-12 — ID internal tampil di daftar Transaksi Ditahan

- Status: **Perlu diuji**
- Tingkat: Rendah
- Acuan / status audit: S-21 · Belum diperbaiki
- Lokasi: Kasir › Ditahan
- Langkah: Tahan transaksi, buka daftar Ditahan.
- Hasil: Tertulis "Transaksi #113" (ID basis data).
- Dampak: Nomor tidak bermakna bagi kasir.
- Rekomendasi: Tampilkan nama pelanggan/catatan atau nomor urut harian, misalnya "Ditahan 1 · 20.34".
- Implementasi: Daftar Ditahan memakai nomor urut harian dan jam, misalnya "Ditahan 1 · 20.34"; transaksi dari hari lain diberi tanggal (`HeldPanel.jsx`, `heldLabels.mjs`). Tes: `held-labels.test.mjs`, `audit-qa.spec.js`.

![Gambar 15](audit-qa-lanjutan/gambar-15.png)

*Gambar 15. Daftar Transaksi Ditahan menampilkan "Transaksi #113"*

#### L-13 — Tombol ikon tanpa nama di halaman Akses Karyawan

- Status: **Perlu diuji**
- Tingkat: Rendah
- Acuan / status audit: S-09 (sisa) · Sebagian
- Lokasi: Pengaturan › Karyawan & akses › Akses Karyawan
- Langkah: Periksa tombol aksi di tiap baris kelompok akses.
- Hasil: Dua tombol ikon per baris tanpa teks/aria-label. Riwayat transaksi sudah beres ("Lihat", "Cetak").
- Dampak: Tidak jelas fungsinya bagi pembaca layar dan pengguna baru.
- Rekomendasi: Tambahkan aria-label dan tooltip ("Ubah", "Hapus").
- Implementasi: Tombol aksi di Akses Karyawan punya nama dan tooltip "Ubah" dan "Hapus" (`Roles/Index.jsx`), di tabel maupun tampilan HP. Tes: `audit-qa.spec.js`.

![Gambar 16](audit-qa-lanjutan/gambar-16.png)

*Gambar 16. Tombol ikon tanpa nama (ditandai kuning)*

#### L-14 — Detail Transaksi tidak menampilkan uang diterima dan kembalian

- Status: **Perlu diuji**
- Tingkat: Rendah
- Acuan / status audit: Temuan baru · Baru
- Lokasi: Riwayat transaksi › Lihat
- Langkah: Buka detail transaksi tunai.
- Hasil: Hanya Subtotal dan Total. Struk sudah memuat Bayar dan Kembalian.
- Dampak: Saat ada keluhan kembalian, kasir harus membuka struk.
- Rekomendasi: Samakan isi modal detail dengan struk.
- Implementasi: Detail transaksi tunai menampilkan Uang diterima dan Kembalian; transaksi bon menampilkan Pelanggan, Sudah dibayar, dan Sisa tagihan seperti di struk (`TransactionDetailModal.jsx`). Tes: `AuditQaLanjutanTest.php`, `audit-qa.spec.js`.

![Gambar 17](audit-qa-lanjutan/gambar-17.png)

*Gambar 17. Detail transaksi tunai Rp 19.000 tanpa uang diterima dan kembalian*

#### L-15 — Tabel Riwayat Sesi Kasir harus digeser ke samping

- Status: **Perlu diuji**
- Tingkat: Rendah
- Acuan / status audit: Temuan baru · Baru
- Lokasi: Kasir › Sesi kasir
- Langkah: Buka di lebar layar ±1360 px.
- Hasil: Kolom Kas Aktual dan Selisih terpotong; tanggal turun menjadi tiga baris.
- Dampak: Angka terpenting (selisih) tidak langsung terlihat.
- Rekomendasi: Ringkas kolom (gabungkan penjualan per metode) atau tampilkan selisih di kolom awal.
- Implementasi: Tabel sesi kasir diringkas dari 15 menjadi 6 kolom. Selisih dan Kas Aktual ada di awal, penjualan per metode digabung sebagai rincian, dan tanggal tetap satu baris (`Reports/Shifts/Index.jsx`). Tes: `audit-qa.spec.js` pada lebar 1360 px.

![Gambar 18](audit-qa-lanjutan/gambar-18.png)

*Gambar 18. Kolom Kas Aktual terpotong di tepi kanan; tanggal tiga baris*

#### L-16 — Label "Tanpa stok" untuk produk jasa

- Status: **Perlu diuji**
- Tingkat: Rendah
- Acuan / status audit: T-03 (sisa) · Sebagian
- Lokasi: Produk, Stok Produk
- Langkah: Lihat Grooming Kucing atau Penitipan Pet Hotel.
- Hasil: Masih berlabel "Tanpa stok", mudah terbaca sebagai stok habis.
- Dampak: Kebingungan istilah (terkait L-05).
- Rekomendasi: Ganti menjadi "Stok tidak dilacak" atau "Jasa".
- Implementasi: Label menjadi "Stok tidak dilacak" di halaman Produk dan Stok produk. Tes: `audit-qa.spec.js`.

![Gambar 19](audit-qa-lanjutan/gambar-19.png)

*Gambar 19. Produk jasa berlabel "Tanpa stok"*

## 4. Urutan Perbaikan yang Disarankan

1. L-01 dan L-03: pop-up Transaksi Selesai dengan kembalian, satu notifikasi per aksi (membuka jalan Video 2).
2. L-02: keluarkan transaksi dibatalkan dari Ringkasan Pembayaran.
3. L-09 dan L-10: kas aktual kosong-wajib, batas maksimum harga produk.
4. L-04: pencarian menu di HP.
5. L-05, L-16: rapikan perlakuan produk jasa (tidak melacak stok).
6. L-06, L-07, L-11, L-08: tipe mutasi pembatalan, stok awal, filter riwayat, perbaikan query bahan baku.
7. L-12 sampai L-15: perbaikan tampilan minor.

## 5. Belum Diverifikasi

- Validasi stok bahan baku di sisi server (K-02): batas di layar kasir sudah bekerja, tetapi permintaan langsung ke server tidak diuji.
  - Hasil cek 22 Des: server menolak permintaan yang melebihi stok bahan baku, tanpa mengubah stok (`StockSynchronizationTest.php`).
- Apakah harga 999.999.999.999 ditolak server saat semua isian lain valid (L-10).
  - Hasil cek 22 Des: ditolak dengan pesan "Harga maksimal Rp 99.999.999." (`AuditQaLanjutanTest.php`).
- Label "Outstanding" di Penjualan bon (catatan 1 Des).
  - Hasil cek 22 Des: kata itu tidak ada lagi di kode halaman; hanya dipakai sebagai nama status internal.
- Login sebagai role Kasir/Admin Gudang (belum ada akun karyawan), tampilan HP selain Beranda, dan pencetakan ke printer fisik.
  - Belum dicek; perlu pengujian manual.

## 6. Data Uji yang Tertinggal di Akun Test

- Sesi kasir dibuka 7 Des 2026 20.32 dengan uang awal Rp 200.000, masih aktif (sengaja untuk rekaman video).
- TRX20261207-0001: 2× Pedigree Pouch Chicken 130g, Tunai Rp 19.000 (diterima Rp 20.000, kembalian Rp 1.000).
- TRX20261207-0002: 1× Grooming Kucing (kucing kecil), Tunai Rp 60.000, DIBATALKAN dengan alasan "Tes QA pembatalan". Shampoo Grooming Curah sudah kembali ke 4.700 ml.
- TRX20261207-0003: 1× Kalung Lonceng Kucing, QRIS Rp 25.000 (berasal dari transaksi ditahan yang dilanjutkan).
- Tidak ada produk, biaya, atau penyesuaian stok yang tersimpan; form yang diuji dibatalkan tanpa menyimpan.

## 7. Riwayat Perubahan

- 22 Desember 2026: Laporan diubah ke Markdown. L-01 sampai L-16 dikerjakan dan berstatus Perlu diuji.
