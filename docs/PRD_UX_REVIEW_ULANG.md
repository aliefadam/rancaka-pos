# PRD — Perbaikan UX dari Review Ulang

## 1. Status Dokumen

- Sumber: `Review_Ulang_UX_Rancaka.docx` (review ulang 1 Desember 2026 atas review UX 28 Oktober 2026)
- Versi aplikasi yang direview: v1.2.1
- Tanggal dokumen: 1 Desember 2026
- Jumlah kebutuhan: 54 (Selesai 50, Perlu diuji 4, Belum 0)
- **Dokumen ini adalah sumber kebenaran status.** `PRD_Perbaikan_UX_Rancaka.docx` hanya salinan per 1 Desember 2026 dan tidak diperbarui.
- Nomor "Gbr." merujuk ke lampiran tangkapan layar di `Review_Ulang_UX_Rancaka.docx`.

## 2. Latar Belakang dan Tujuan

Rancaka ditujukan untuk pemilik usaha kecil yang bukan orang teknis. Review ulang menemukan bahwa struktur menu dan bahasa sudah membaik, tetapi alur utama (menambah produk, mencatat belanja stok, membaca laporan) masih membingungkan dan ada bug yang terlihat jelas. Tujuan:

- Pengguna baru bisa menambah produk pertama tanpa bingung atau terhenti oleh pesan error.
- Data yang tersimpan sesuai maksud pengguna (tidak ada stok 0 karena placeholder).
- Tidak ada tampilan rusak yang terlihat jelas ("Invalid Date", angka terpotong).
- Seluruh antarmuka memakai bahasa Indonesia awam dan konsisten dengan struktur 6 menu.

## 3. Arti Status

- **Selesai**: sudah dicek benar di aplikasi oleh pemilik proyek. Hanya pemilik proyek yang boleh mengubah status menjadi Selesai.
- **Perlu diuji**: sudah dikerjakan di kode dan lolos tes otomatis, menunggu pengecekan manual di aplikasi.
- **Belum**: belum dikerjakan.

## 4. Ringkasan per Prioritas

| Prioritas | Selesai | Perlu diuji | Belum | Total |
|---|---|---|---|---|
| Tinggi | 16 | 4 | 0 | 20 |
| Sedang | 23 | 0 | 0 | 23 |
| Rendah | 11 | 0 | 0 | 11 |
| **Total** | 50 | 4 | 0 | 54 |

## 5. Urutan Pengerjaan

1. Prioritas Tinggi sudah selesai dikerjakan; AKS-02 menunggu pengecekan manual.
2. Prioritas Sedang, dikerjakan per halaman supaya satu halaman selesai sekaligus.
3. Prioritas Rendah dan sisa bahasa Inggris.

Item berstatus Perlu diuji tidak perlu dikerjakan ulang kecuali pemilik proyek melaporkan masalah.

## 6. Daftar Kebutuhan

### Navigasi & Struktur Menu

#### NAV-01 — Sidebar ringkas 6 menu utama dengan tab di dalam halaman

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Menu: Beranda, Kasir, Produk & Stok, Belanja & Biaya, Laporan, Pengaturan
- Catatan: Terverifikasi 1 Des (Gbr. 1)

#### NAV-02 — Akun Saya, Versi Aplikasi, Keluar dipindah ke menu profil

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Ketiganya ada di menu pojok kanan atas
- Catatan: Gbr. 2

#### NAV-03 — Breadcrumb sesuai menu baru

- Status: **Selesai**
- Prioritas: Rendah
- Kriteria diterima: Riwayat transaksi & Sesi kasir: "Kasir > ..."; Penjualan bon, Belanja stok, Biaya, Hutang: "Belanja & Biaya > ..."; Karyawan: "Pengaturan > ..."
- Catatan: Gbr. 1, 10, 11
- Implementasi: Breadcrumb 22 halaman mengikuti grup Kasir, Produk & Stok, Belanja & Biaya, dan Pengaturan. Penjualan bon mengikuti letak menu Kasir saat ini meskipun kriteria awal menyebut Belanja & Biaya; halaman lain disesuaikan dari audit grup menu.

#### NAV-04 — Tab "Laporan penjualan" punya halaman sendiri

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Isi dan judul berbeda dari Laporan Untung-Rugi
- Catatan: Gbr. 18
- Implementasi: `Reports/Sales/Index.jsx` dan `SalesReportController.php` menyediakan laporan khusus omzet, transaksi, rata-rata transaksi, produk terlaris, metode bayar, dan tren waktu dengan filter yang sama. Memakai izin `transactions.view` karena tidak membuka modal, biaya, atau untung. `SalesReportTest.php` menguji izin, cakupan toko, periode, dan data.

#### NAV-05 — Bahan baku tidak muncul dua kali

- Status: **Selesai**
- Prioritas: Rendah
- Kriteria diterima: Hanya ada di satu tempat (tab utama atau sub-tab Stok)
- Implementasi: Menu Produk & Stok kini memiliki satu entri Bahan baku dengan tab Data bahan dan Stok bahan; menu Stok khusus produk. Kedua URL lama dan izin terpisah tetap berlaku, termasuk tautan Perlu Perhatian dari Beranda. Diuji di PermissionViewAccessTest.php dan raw-material-navigation.test.mjs.

#### NAV-06 — Pindah stok disembunyikan bila toko belum punya cabang

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Menu tidak tampil untuk toko satu cabang; judul berbahasa Indonesia (bukan "INTER-BRANCH LOGISTICS")
- Catatan: Gbr. 22
- Implementasi: `HandleInertiaRequests.php` membagikan keberadaan relasi cabang aktif; `AdminLayout.jsx` menyaring menu dan tab Pindah stok. URL langsung menampilkan pesan ramah tanpa tombol kirim untuk toko tanpa cabang. Judul, contoh catatan, tombol, dan notifikasi kiriman berbahasa Indonesia. `StockTransferWorkflowTest.php` menguji toko mandiri, relasi aktif/nonaktif, serta izin pegawai.

#### NAV-07 — Tombol Refresh dihapus dari halaman

- Status: **Selesai**
- Prioritas: Rendah
- Kriteria diterima: Data diperbarui otomatis; tidak ada tombol Refresh di halaman biasa
- Implementasi: Tombol Refresh manual dihapus dari delapan halaman biasa. useRefreshOnFocus memuat ulang data ringan saat jendela kembali fokus tanpa mengganggu navigasi, isian aktif, atau modal/form terbuka; sinkronisasi printer tidak diubah. Diuji di refresh-on-focus.test.mjs.

### Bahasa & Tampilan

#### BHS-01 — Istilah teknis diganti bahasa awam

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Untung bersih, Uang masuk, Biaya, Belanja stok, Pemasok, Hutang ke pemasok, dst.
- Catatan: Gbr. 1, 10

#### BHS-02 — Hapus sisa bahasa Inggris

- Status: **Selesai**
- Prioritas: Rendah
- Kriteria diterima: Tidak ada lagi "Breakdown", "aging", "Export Ringkasan", "Valuasi stok", "tenant", "Outstanding", "Void"
- Catatan: Outstanding & Void juga di PJB-01 dan AKS-02
- Implementasi: Teks pengguna laporan belanja, pengaturan, karyawan, tagihan, akun, jaringan toko, dan halaman Versi Aplikasi memakai istilah Indonesia seperti umur hutang, nilai persediaan, Unduh, dan toko. Contoh isian memakai Contoh:. Audit ulang Profile, Langganan, Cabang, dan komponen bersama tidak menemukan sisa kata tenant pada teks tampilan; status internal dan nama route tidak diubah. Diuji di tenant-language.test.mjs.

#### BHS-03 — Contoh isian sesuai jenis usaha

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Petshop tidak melihat contoh "pedas", "Cup 16oz", "(cup, sedotan, sterofoam)"
- Catatan: Gbr. 8, 19
- Implementasi: `businessExamples.js` menjadi satu sumber contoh berdasarkan jenis usaha dengan cadangan netral. Dipakai pada catatan Kasir, nama/opsi harga Produk, serta nama dan deskripsi Bahan baku. Contoh usaha jasa/petshop memakai istilah perawatan, sampo hewan, dan layanan ke rumah; diuji di `business-examples.test.mjs`.

#### BHS-04 — Kontras warna cukup di semua kotak

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Kotak modul tambahan, kartu "Rancaka Print Android", kotak Modal bahan baku tidak terlihat seperti nonaktif; kartu "Terlambat 8–30 hari" dan label "Transportasi" mengikuti mode gelap
- Catatan: Gbr. 1, 14, 19, 23
- Implementasi: `Settings/Edit.jsx`, `Payables/Index.jsx`, dan `Expenses/Index.jsx` memakai pasangan warna terang/gelap berkontras minimal 4,5:1 pada Modul tambahan, Rancaka Print Android/PWA, kartu umur hutang termasuk Terlambat 8–30 hari, serta label Transportasi dan kategori biaya sejenis. Kotak Modal bahan baku BBK-01 diverifikasi tetap memenuhi target. Diuji di `card-contrast.test.mjs`.

#### BHS-05 — Format tanggal Indonesia di semua isian tanggal

- Status: **Selesai**
- Prioritas: Rendah
- Kriteria diterima: Isian tanggal tampil dd/mm/yyyy, bukan mm/dd/yyyy
- Catatan: Gbr. 13
- Implementasi: Seluruh isian tanggal halaman tenant dan ReportPeriodPicker memakai LocalizedDateInput dengan tampilan dd/mm/yyyy dan nilai server Y-m-d. Isian dapat dikosongkan, menghormati batas tanggal dan disabled, serta meneruskan atribut aksesibilitas. Diuji di localized-date-input.test.mjs.

#### BHS-06 — Placeholder tidak mirip angka asli

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Kolom angka memakai teks seperti "Isi harga jual", "Isi jumlah stok", bukan "15.000", "0", "10"
- Catatan: Form produk, Stok masuk, Penyesuaian stok, Cek stok, Bahan baku, Buka/Tutup sesi kasir
- Implementasi: Sisa placeholder modal per item dan persentase keuntungan memakai petunjuk teks; Diskon dan Biaya tambahan Belanja stok tampil kosong dengan petunjuk teks, bukan angka 0. File: `RawMaterialFormModal.jsx`, `ProductFormModal.jsx`, `Purchases/Create.jsx`. Tampilan placeholder perlu dicek manual.

#### BHS-07 — Pesan error diawali huruf besar

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: "Nama wajib diisi.", bukan "nama wajib diisi."
- Catatan: Berlaku global: lang/id/validation.php

#### BHS-08 — Nomor versi dinaikkan

- Status: **Selesai**
- Prioritas: Rendah
- Kriteria diterima: Versi aplikasi berubah setiap rilis perbaikan; rilis ini memakai 1.3.0 pada seluruh penyimpanan versi aktif web dan Android, memiliki catatan pembaruan, serta menjelaskan kewajiban membangun ulang dan memasang APK Android.
- Catatan: Sebelumnya v1.2.1; keputusan pemilik: rilis v1.3.0.
- Keputusan: Paket perbaikan UX ini dirilis sebagai v1.3.0 (`MINOR`) karena menambahkan kemampuan baru yang tetap kompatibel. Catatan rilis mengikuti `docs/PRD_SYSTEM_UPDATES_AND_RELEASE_NOTES.md` tanpa membangun sistem rilis baru.
- Implementasi: Versi web dinaikkan melalui sumber tunggal `VERSION`; versi aplikasi cetak Android diselaraskan ke `versionName 1.3.0` dan `versionCode 3`; halaman Versi Aplikasi serta dokumen catatan rilis menjelaskan perubahan bagi pemilik toko. Sinkronisasi diuji di `tests/Unit/ApplicationVersionTest.php`; akses halaman tetap diuji di `ApplicationVersionPageTest.php`. APK Android wajib dibangun ulang dan dipasang terpisah; APK tidak dibangun pada pekerjaan ini.

### Beranda

#### BRD-01 — Grafik dan detail disembunyikan di balik "Lihat rincian"

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Beranda awal ringkas
- Catatan: Gbr. 3

#### BRD-02 — Bahan baku menipis muncul di "Perlu Perhatian"

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Contoh: Pasir curah yang menipis tampil di daftar
- Catatan: Gbr. 3
- Implementasi: `DashboardController.php` menambahkan bahan baku aktif dengan stok kurang dari atau sama dengan `RawMaterial::LOW_STOCK_THRESHOLD` (5) ke Perlu Perhatian. Data dibatasi per toko, mengikuti modul inventory dan izin `raw-materials.view`/`stock-raw-materials.view`, serta menaut ke halaman yang boleh dibuka. Diuji di `TenantDashboardTest.php`.

#### BRD-03 — Pengingat sesi kasir yang terbuka terlalu lama

- Status: **Selesai**
- Prioritas: Rendah
- Kriteria diterima: Beranda memberi tanda bila ada sesi kasir yang masih terbuka sejak sebelum hari ini (Asia/Jakarta), baik sesi wajib maupun opsional; hanya bagi pengguna dengan izin melihat laporan sesi; menaut ke halaman Sesi kasir.
- Catatan: Temuan dari Gbr. 3, belum ada di tabel review. Batas diputuskan pada pergantian hari agar sesi kemarin langsung terlihat, sesuai permintaan implementasi.
- Implementasi: `DashboardController.php` membatasi pengingat pada sesi terbuka tertua milik toko, baik sesi wajib maupun opsional, izin `shift-reports.view`, dan batas hari Asia/Jakarta. `Dashboard.jsx` menampilkan nama kasir, tanggal dan jam pembukaan WIB, serta ajakan menutup sesi dalam Perlu perhatian dengan tautan laporan, termasuk saat Beranda belum memiliki transaksi; tampilan sesi aktif hari ini tetap ada. `TenantDashboardTest.php` menguji sesi lama pada pengaturan wajib dan opsional, sesi hari ini/tertutup/toko lain, izin, dan tautan.

### Produk & Stok

#### PRD-01 — Tampilan awal form Tambah Produk ringkas

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Hanya Nama, Kategori, Harga jual, Stok awal; sisanya di "Pengaturan tambahan"
- Catatan: Gbr. 4

#### PRD-02 — Pesan error hilang setelah kolom diisi

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Error nama, kategori, harga, modal, keuntungan, stok, pilihan harga hilang saat kolom diubah
- Catatan: ProductFormModal.jsx

#### PRD-03 — Gagal simpan tidak membuka isian tersembunyi

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Simpan dengan form kosong hanya menampilkan error Nama, Kategori, Harga jual; panel "Perhitungan Harga" dan "Pengaturan tambahan" tetap tertutup
- Catatan: Bug baru. ProductController: error harga pilihan default tidak dikirim bila harga jual bermasalah

#### PRD-04 — Pesan modal masuk akal

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Tidak ada error modal saat harga jual kosong; bila modal > harga: "Modal per item tidak boleh lebih besar dari harga jual."
- Catatan: Bug baru. ProductController

#### PRD-05 — Kategori tidak memblokir

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Ada "+ Buat kategori baru" langsung di form, atau kategori opsional
- Implementasi: `Products/ProductFormModal.jsx` memakai Select.onCreateOption untuk membuat dan memilih kategori tanpa menutup form, hanya dengan izin categories.create. Kategori tetap wajib. `CategoryController.php` mendukung respons JSON; `ProductFormCategoryCreationTest.php` menguji izin, validasi, dan respons (4 tes lulus).

#### PRD-06 — Satuan, foto, dan barcode produk

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Pilihan satuan selain pcs; bisa unggah foto; bisa isi/scan barcode
- Implementasi: `ProductFormModal.jsx` menambah satuan khusus, foto dengan opsi ganti/hapus, dan barcode unik per toko. `Pos/Index.jsx` menerima barcode tepat + Enter. Bentuk katalog cabang disalin untuk produk baru tanpa menimpa produk lama; file foto dipakai bersama hingga rujukan terakhir dihapus. Diuji di `ProductManagementTest.php`, `ProductImageTest.php`, `BranchCatalogMigrationTest.php`, `PosProductPresentationTest.php`, dan `pos-product-search.test.mjs`.

#### STK-01 — Cek stok mudah dipahami

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Judul "Hitung stok fisik dengan mudah"; baris yang diedit terbaca
- Catatan: Gbr. 20

#### STK-02 — Alur Cek stok disederhanakan

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Kurang dari 4 tahap; angka tanpa desimal berlebih ("5", bukan "5.0000"); ada tombol "Samakan semua"
- Catatan: Gbr. 21
- Implementasi: `StockOpnameController.php` membuat sesi langsung siap dihitung secara atomik. Alur 4 tahap (draf, penghitungan, persetujuan, diposting) menjadi 3 (hitung stok, periksa hasil, selesai). `StockOpnames/Show.jsx` dan `counts.mjs` merapikan angka serta mengisi hanya hitungan kosong lewat Samakan semua; perhitungan penyesuaian tetap. Tes alur pada `StockOpnameWorkflowTest.php` dan tes frontend hitungan.

#### BBK-01 — Form Tambah Bahan Baku sesuai usaha

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Contoh dan deskripsi sesuai jenis usaha; kotak Modal mudah dibaca
- Catatan: Gbr. 19 (lihat juga BHS-03, BHS-04)
- Implementasi: `RawMaterialFormModal.jsx` memakai contoh jenis usaha dari BHS-03; kotak modal per item memakai kontras jelas pada mode terang/gelap dan menjelaskan alasan ketika nilai terkunci. Deskripsi Bahan baku mengikuti jenis usaha pada `RawMaterials/Index.jsx`.

### Kasir

#### KSR-01 — Tombol Bayar dan Total selalu terlihat

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Tetap di bawah keranjang saat menggulir
- Catatan: Gbr. 8

#### KSR-02 — Keranjang kosong tetap ringkas

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Diskon, biaya tambahan, uang diterima disembunyikan saat keranjang kosong; catatan & diskon per item tertutup sampai diklik
- Catatan: Gbr. 8
- Implementasi: Kolom pembayaran tambahan disembunyikan saat keranjang kosong dan catatan/diskon tiap barang dibuka lewat tombol. `resources/js/Pages/Tenant/Pos/CartPanel.jsx`; tes `tests/Browser/cashier-ux.spec.js`.

#### KSR-03 — Label "Harga utama" hanya bila ada pilihan harga

- Status: **Selesai**
- Prioritas: Rendah
- Kriteria diterima: Produk dengan satu harga tidak menampilkan label
- Catatan: Gbr. 8
- Implementasi: `Pos/Index.jsx` dan `Pos/CartPanel.jsx` menampilkan label pilihan di keranjang hanya untuk produk dengan lebih dari satu harga, termasuk saat memulihkan draf atau transaksi tertahan. Tes `tests/Browser/cashier-ux.spec.js`.

#### KSR-04 — Kartu produk mudah dibedakan

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Tampil foto produk; tanpa foto, inisial tidak kembar
- Catatan: Gbr. 8. Bergantung pada PRD-06
- Implementasi: `Pos/Index.jsx` menampilkan foto produk bila ada; `Pos/productInitials.mjs` memberi inisial unik pada produk tanpa foto di daftar yang sedang tampil. Diuji di `tests/Frontend/pos-product-initials.test.mjs`.

#### KSR-05 — Jasa tidak menampilkan stok

- Status: **Selesai**
- Prioritas: Rendah
- Kriteria diterima: Grooming tidak tampil "95 tersedia"; pop-up tidak menulis "Stok tetap berasal dari produk yang sama"
- Catatan: Gbr. 9
- Implementasi: Kartu jasa tanpa pelacakan stok tidak menampilkan jumlah tersedia; keterangan stok di pilihan harga hanya tampil untuk produk yang stoknya dilacak. `Pos/Index.jsx`; tes `PosProductPresentationTest.php` dan `cashier-ux.spec.js`.

#### KSR-06 — Tombol uang cepat

- Status: **Selesai**
- Prioritas: Rendah
- Kriteria diterima: Ada tombol Uang pas, Rp 50rb, Rp 100rb di pembayaran
- Implementasi: Pembayaran tunai menyediakan Uang pas, Rp 50rb, dan Rp 100rb; nominal di bawah total disembunyikan. `Pos/CartPanel.jsx`; tes `tests/Browser/cashier-ux.spec.js`.

#### KSR-07 — Sesi kasir opsional

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Pengaturan untuk berjualan tanpa membuka sesi kasir
- Catatan: PRD_UX_SIMPLIFICATION.md poin 3.5 menyatakan sudah diimplementasikan (commit 321eff3), tapi review ulang tidak menemukannya. Cek dulu: mungkin fiturnya ada tetapi tersembunyi atau belum dirilis
- Implementasi: Transaksi tanpa sesi dan tombol Mulai sesi sudah tersedia sejak `321eff3`, tetapi belum ada pilihan di Pengaturan. Sekarang pengaturan sesi wajib/opsional tersedia dengan bawaan opsional dan checkout tanpa sesi ditolak hanya bila sesi diwajibkan. `Settings/Edit.jsx`, `SettingsController.php`, `PosController.php`, migrasi `2026_12_02_000000_add_require_cashier_shift_to_tenants_table.php`; tes `OptionalCashierSessionTest.php`.

#### TRX-01 — Riwayat Transaksi ringkas

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Filter diringkas jadi "Filter lainnya"; tanggal format Indonesia
- Catatan: Gbr. 10

#### TRX-02 — Aksi di Riwayat Transaksi jelas

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Ikon lihat & cetak berlabel; Batalkan tidak langsung di baris (masuk menu/detail + konfirmasi)
- Catatan: Gbr. 10
- Implementasi: `Reports/Transactions/Index.jsx` memberi label Lihat dan Cetak, serta memindahkan pembatalan ke menu Lainnya dengan konfirmasi yang sama. Pembatalan satuan dan massal tetap dibatasi izin; `TransactionVoidTest.php` menguji penolakan di server.

#### PJB-01 — Penjualan bon berbahasa Indonesia

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: "Outstanding" diganti "Belum lunas"
- Catatan: Gbr. 11
- Implementasi: Status/filter bon menjadi Belum lunas; label Invoice menjadi Nomor transaksi pada `CreditSales/Index.jsx` dan `CreditSales/Show.jsx`. Bukti bayar, laporan, ekspor, dan pesan pembayaran diaudit; identifier `outstanding` tetap. Tes terkait bon/struk 17 lulus.

### Belanja & Biaya

#### BLJ-01 — Tanggal tampil benar

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Daftar Belanja stok dan Hutang ke pemasok menampilkan "28 Okt 2026", bukan "Invalid Date"
- Catatan: Purchases/Index.jsx, Payables/Index.jsx
- Implementasi: Tanggal murni pada Purchase, PurchaseInstallment, SupplierPayment, StockOpname, Expense, DevelopmentTicket memakai cast `date:Y-m-d`, tanpa mengubah datetime. Pemakaian slice dan format tanggal di halaman terkait diaudit; detail pembelian, cek stok, dan bukti pembayaran memakai tengah malam lokal. Tes baru `PurchaseDateSerializationTest.php` memastikan tanggal 2 Des dan jatuh tempo 31 Des tidak bergeser pada props Inertia zona Asia/Jakarta; pemakaian Carbon di controller/ekspor tetap kompatibel.

#### BLJ-02 — Form Catat Belanja stok jelas

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Kolom jumlah dan harga beli berjudul; harga beli terisi otomatis dari pembelian terakhir; kotak cari dropdown langsung aktif
- Catatan: Gbr. 13
- Implementasi: Label jumlah dan harga beli per item; harga terakhir pembelian yang tidak dibatalkan dikirim sebagai `last_unit_cost` per barang dan toko (tanggal belanja lalu ID terbaru), kosong bila belum pernah dibeli, tetap bisa diedit. Fokus pencarian dropdown dipulihkan setelah terbuka; error kolom dibersihkan saat diubah. File: `PurchaseController.php`, `Purchases/Create.jsx`, `Components/Select.jsx`. Tes baru: `PurchaseCreatePageTest.php` (produk, bahan baku, isolasi toko, urutan tanggal/ID, pembatalan, dan tanpa riwayat).

#### BLJ-03 — Filter Belanja stok ringkas

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Filter tidak lagi 7 isian di atas daftar; sisanya di "Filter lainnya"
- Catatan: Gbr. 12
- Implementasi: Pencarian dan rentang tanggal belanja tetap terlihat. Pemasok, status pembayaran, dan rentang jatuh tempo dipindah ke "Filter lainnya" dengan penanda jumlah isian aktif. Parameter URL dan penyaringan tidak berubah. File: `Purchases/Index.jsx`.

#### BLJ-04 — Draf belanja stok tidak hilang diam-diam

- Status: **Selesai**
- Prioritas: Rendah
- Kriteria diterima: Ada peringatan sebelum pindah tab bila form belum disimpan
- Implementasi: Purchases/Create.jsx memperingatkan saat isian belum disimpan sebelum navigasi Inertia atau menutup/memuat ulang tab. Pengiriman form tidak memicu peringatan; setelah tersimpan atau saat form belum berubah, peringatan tidak muncul. Diuji di purchase-draft-guard.test.mjs.

#### BYA-01 — Form Biaya cepat diisi

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Keterangan dan Foto nota opsional
- Catatan: Gbr. 15
- Implementasi: Keterangan dan foto nota opsional di formulir, validasi, dan basis data; tampilan daftar aman tanpa foto. `ExpenseFormModal.jsx`, `ExpenseController.php`, `Expenses/Index.jsx`, migrasi `2026_12_02_000000_make_expense_details_optional.php`; tes `ExpenseManagementTest.php`.

#### BYA-02 — Kategori biaya tidak tumpang tindih

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Kategori bawaan "Belanja Bahan" dihapus/diganti karena sudah ada menu Belanja stok
- Catatan: Gbr. 15
- Implementasi: Kategori bawaan Belanja Bahan dihapus; biaya baru memakai Operasional. Catatan lama tetap dapat dibaca dan diedit tanpa mengubah kategori historis. `ExpenseController.php`, `ExpenseFormModal.jsx`; tes kategori baru dan kategori lama di `ExpenseManagementTest.php`.

### Laporan

#### LAP-01 — Angka kartu tidak terpotong

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Semua angka di kartu Laporan Untung-Rugi tampil utuh di laptop dan HP
- Catatan: Reports/Financial/Index.jsx: kartu 3 kolom di laptop, 5 kolom di layar lebar

#### LAP-02 — Ringkasan laporan lebih sederhana

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Kartu dikurangi dari 5; catatan "dicatat sebagai arus kas, bukan biaya ulang" dihapus
- Catatan: Gbr. 16
- Implementasi: `Reports/Financial/Index.jsx` menampilkan tiga kartu utama Uang masuk, Biaya, Untung bersih; modal barang terjual, jumlah transaksi, dan pembayaran pemasok dipindah ke Lihat rincian. Catatan arus kas di kartu dihapus dan label pembanding tidak terpotong. Perhitungan tidak berubah.

#### LAP-03 — Sumbu jam grafik rata

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Label jam berjarak sama
- Catatan: Gbr. 17
- Implementasi: Grafik Untung-Rugi dan Penjualan memakai sumbu jam 00–23 dengan jarak tetap. Jam tanpa transaksi tetap tampil sebagai titik bernilai nol untuk penjualan. Tes fitur memeriksa 24 titik data dan total laporan.

#### LAP-04 — Laporan bisa dibagikan

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Ada Unduh PDF dan Kirim WA
- Implementasi: `ReportPdfController.php` dan templat `resources/views/reports/` mengunduh PDF sesuai filter periode/cakupan yang dipilih, memakai data laporan yang sama dan izin masing-masing laporan. Tombol Kirim WA membuka ringkasan nama toko, periode, dan angka utama berformat Indonesia tanpa mengirim file. Library `barryvdh/laravel-dompdf` ditambahkan; tes fitur PDF/izin dan tes frontend teks WA disertakan.

### Pengaturan & Akses Karyawan

#### SET-01 — Pengaturan sesuai jenis usaha

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Ada Jenis usaha, Mode Sederhana/Lengkap, modul tambahan bisa diaktifkan
- Catatan: Gbr. 23

#### AKS-01 — Form Akses Karyawan dikelompokkan per menu

- Status: **Selesai**
- Prioritas: Sedang
- Kriteria diterima: Ada kolom "Semua"; contoh akses Kasir dan Admin Gudang
- Catatan: Gbr. 24

#### AKS-02 — Izin Jualan di Kasir dan Penjualan Bon

- Status: **Selesai**
- Prioritas: Tinggi
- Kriteria diterima: Izin tersedia di Akses Karyawan; istilah "Void" diganti "Batalkan"
- Catatan: Review menilai Sedang; dinaikkan karena menghambat akun kasir
- Implementasi: Tambah empat izin kasir dan bon beserta contoh akses, pembatasan route/menu/pembayaran, pengalihan masuk ke halaman yang diizinkan, migrasi izin role lama, dan teks pembatalan. File utama: `PermissionCatalog.php`, `routes/web.php`, `RoleFormModal.jsx`, `AdminLayout.jsx`, `CreditSales/Show.jsx`, dan migrasi `2026_12_02_010000_add_cashier_permissions_to_existing_roles.php`. Tes: `PosCreditPermissionTest.php`, `RestrictedCashierAccessTest.php`, dan `cashier-permissions.spec.js`.
- Implementasi lanjutan: Tombol Tahan/Bayar dinonaktifkan untuk akses kasir hanya-lihat dengan keterangan izin; tombol Ke Dashboard pada halaman 403 memakai `PermissionCatalog::firstAccessibleRoute()`. Tes `PosCreditPermissionTest.php` dan `cashier-ux.spec.js`.

### Akun & Keamanan

#### AKN-01 — Password sementara wajib diganti

- Status: **Perlu diuji**
- Prioritas: Tinggi
- Kriteria diterima: Kolom `users.must_change_password` boolean bawaan false. Pengguna bertanda ini hanya bisa membuka Buat password baru dan keluar sampai mengganti password minimal 8 karakter dengan konfirmasi, berbeda dari password sementara. Setelah berhasil, flag dilepas dan pengguna menuju halaman sesuai peran.
- Implementasi: Migrasi flag bawaan false, pembatasan semua halaman akun terkunci sebelum halaman aplikasi, formulir password baru berbahasa Indonesia dan validasi password sementara, pencegahan password sama serta sesi lama, lalu pengalihan sesuai peran. File utama: `NewPasswordController.php`, `EnsurePasswordChanged.php`, `routes/auth.php`, `bootstrap/app.php`, `User.php`, `NewPassword.jsx`, dan migrasi `2026_12_03_000000_add_must_change_password_to_users_table.php`. Tes: `MustChangePasswordTest.php`.

#### AKN-02 — Reset password oleh superadmin aman

- Status: **Perlu diuji**
- Prioritas: Tinggi
- Kriteria diterima: Reset terkonfirmasi menghasilkan password sementara acak yang mudah dibaca, bukan password bawaan bersama; wajib diganti setelah masuk. Password ditampilkan sekali dengan salin dan WhatsApp ke nomor toko berisi username serta password sementara. Tidak disimpan atau dicatat dalam bentuk polos; audit yang tersedia mencatat pelaku, waktu, dan toko tanpa password.

- Implementasi: `TenantController.php`, `TemporaryPasswordService.php`, dan `TemporaryPasswordModal.jsx` menambahkan konfirmasi, password acak yang ditampilkan sekali, salin dan WhatsApp, serta audit tanpa password. Tes: `AdminTenantPasswordResetTest.php`.

#### AKN-03 — Owner reset karyawan

- Status: **Perlu diuji**
- Prioritas: Tinggi
- Kriteria diterima: Tombol Reset password untuk pemilik atau pengguna berizin pengelolaan karyawan; hanya karyawan toko sendiri, tidak boleh mereset owner atau diri sendiri. Password acak ditampilkan sekali dengan salin dan WhatsApp bila nomor tersedia; wajib diganti. Password manual saat edit juga mewajibkan penggantian.

- Implementasi: `EmployeeController.php`, `routes/web.php`, dan `Employees/Index.jsx` menambahkan reset pemilik untuk karyawan tokonya serta kewajiban ganti password setelah edit manual. Tes: `EmployeePasswordResetTest.php`. Karyawan belum memiliki kolom nomor telepon, sehingga hasil reset cukup menyediakan salin.

#### AKN-04 — Lupa password untuk owner lewat email

- Status: **Perlu diuji**
- Prioritas: Tinggi
- Kriteria diterima: Login menaut ke formulir email/username dengan pesan netral untuk semua akun. Password Broker Laravel memakai token 60 menit dan pembatasan permintaan; hanya owner dengan email. Email Indonesia menyebut nama toko; halaman reset memvalidasi password dan konfirmasi. Ada petunjuk karyawan meminta reset ke pemilik, tautan WhatsApp bantuan dari konfigurasi, dan saran Masuk dengan Google. Jangan mengubah MAIL_* lokal; dokumentasikan kebutuhan SMTP produksi.

- Implementasi: `PasswordRecoveryController.php`, `OwnerResetPasswordNotification.php`, dan halaman `Auth/ForgotPassword.jsx` serta `Auth/ResetPassword.jsx` menambahkan pemulihan khusus pemilik lewat email, token sekali pakai 60 menit, batas permintaan, dan bantuan Google/WhatsApp. Tes: `OwnerPasswordRecoveryTest.php`. Produksi memerlukan `APP_URL` HTTPS, SMTP aktif, dan `RANCAKA_SUPPORT_WHATSAPP`.

## 7. Belum Diuji (QA)

Bagian berikut belum dicek pada review ulang. Tidak perlu dikerjakan oleh agen; dicek manual oleh pemilik proyek.

| ID | Bagian | Yang dibutuhkan |
|---|---|---|
| QA-01 | Pop-up selesai bayar, struk, dan tutup sesi | Perlu transaksi sungguhan di akun uji terpisah |
| QA-02 | Mode Sederhana | Perlu diaktifkan di akun uji |
| QA-03 | Panduan pengguna baru (checklist awal) | Perlu akun baru tanpa data |

## 8. Riwayat Perubahan

| Tanggal | Perubahan |
|---|---|
| 3 Des 2026 | AKN-03 diimplementasikan: pemilik mereset karyawan toko sendiri, password manual juga wajib diganti, dan akses lintas toko ditolak. Status Perlu diuji. |
| 3 Des 2026 | AKN-01 diimplementasikan, status Perlu diuji. Tes fokus 8 lulus (108 asersi); build dan Pint lulus. Migrasi boolean lokal berhasil. Suite penuh diperiksa pada integrasi perubahan keamanan akun. |
| 3 Des 2026 | AKN-02 diimplementasikan: reset superadmin memakai password sementara acak yang ditampilkan sekali, salin dan WhatsApp, serta audit tanpa password polos. Status Perlu diuji. |
| 3 Des 2026 | AKN-04 diimplementasikan: pemulihan pemilik lewat email, token 60 menit dan pembatasan permintaan. Status Perlu diuji. Suite penuh 289 lulus; build, Pint, dan kedua migrasi lokal berhasil. |
| 28 Okt 2026 | Review UX awal. |
| 1 Des 2026 | Review ulang: 10 item terverifikasi selesai. Perbaikan di kode untuk BLJ-01, PRD-02, PRD-03, PRD-04, BHS-06, BHS-07, LAP-01 (commit 0928f32, status Perlu diuji). PRD ini dibuat. |
| 2 Des 2026 | BYA-01 dan BYA-02 diimplementasikan, status Perlu diuji. Tes Biaya dan build lulus; suite penuh masih gagal pada Auth, Profile, dan Example. |
| 2 Des 2026 | BYA-01 dan BYA-02 dicek manual di aplikasi (tambah biaya tanpa keterangan/foto, kategori Belanja Bahan tidak muncul, edit data lama, tombol bukti tersembunyi): status Selesai. |
| 2 Des 2026 | BHS-07, PRD-02, PRD-03, PRD-04, LAP-01 dicek manual di aplikasi: status Selesai. BHS-06 belum lolos (placeholder "Contoh: 5.000" di form Bahan baku dan "Contoh: 50" di keuntungan produk). BLJ-01 belum bisa dicek karena belum ada data Belanja stok. |
| 2 Des 2026 | BLJ-02 dan BLJ-03 diimplementasikan, status Perlu diuji. Tes Purchases dan build lulus; suite penuh tetap 15 gagal dan 3 error di Auth, Profile, Example. |
| 2 Des 2026 | BLJ-01 diperbaiki agar tanggal murni tidak bergeser karena UTC; sisa placeholder BHS-06 diperbaiki. Keduanya Perlu diuji. Filter tanggal dan pilihan Enter pada pencarian Belanja stok turut dirapikan. |
| 2 Des 2026 | BLJ-01, BLJ-02, BLJ-03, BHS-06 dicek manual di aplikasi: status Selesai. Catatan kecil: label "Jatuh tempo mulai" belum diseragamkan menjadi "dari"; diskon per item di keranjang Kasir masih ber-placeholder "0". |
| 2 Des 2026 | AKS-02 diimplementasikan: empat izin kasir dan penjualan bon, migrasi role lama, pembatasan akses, contoh akses, serta istilah pembatalan. Status Perlu diuji. Tes terkait 50 lulus, tes browser 1 lulus, build dan Pint lulus; suite penuh tetap 15 gagal + 3 error pada Auth, Profile, Example. Migrasi lokal batch 22 berhasil; database lokal belum memiliki role karyawan. |
| 2 Des 2026 | KSR-02, KSR-03, KSR-05, KSR-06, dan KSR-07 diimplementasikan, termasuk pengaturan sesi wajib/opsional serta penjelasan izin kasir hanya-lihat. Status Perlu diuji. Tes fitur 25 lulus; suite penuh tetap 15 gagal + 3 error pada Auth, Profile, Example. |
| 2 Des 2026 | TRX-02 diimplementasikan: aksi transaksi diperjelas, pembatalan masuk menu Lainnya, dan izin pembatalan diuji. Status Perlu diuji. Build dan Pint lulus; suite penuh tetap 15 gagal + 3 error pada Auth, Profile, Example. |
| 2 Des 2026 | PJB-01 diimplementasikan: status bon menjadi Belum lunas dan label terkait berbahasa Indonesia. Status Perlu diuji. Tes terkait bon/struk 17 lulus, build dan Pint lulus; suite penuh tetap 15 gagal + 3 error pada Auth, Profile, Example. |
| 2 Des 2026 | PRD-05 diimplementasikan: kategori dapat dibuat dan dipilih dari form Produk tanpa mengubah kewajiban mengisi kategori. Status Perlu diuji. |
| 2 Des 2026 | PRD-06 diimplementasikan: satuan, foto, barcode unik per toko, pencarian barcode Kasir, dan penyalinan katalog cabang. Status Perlu diuji. Migrasi database lokal dijalankan; tes fokus, build, dan Pint lulus. |
| 2 Des 2026 | KSR-04 diimplementasikan: foto tampil di kartu produk Kasir; produk tanpa foto memiliki inisial unik dalam daftar. Status Perlu diuji. Tes fokus dan build lulus. |
| 2 Des 2026 | BHS-03 diimplementasikan: contoh isian Kasir, Produk, dan Bahan baku mengikuti jenis usaha, dengan cadangan netral. Status Perlu diuji. Tes frontend dan build lulus; suite penuh tetap 15 gagal + 3 error pada Auth, Profile, Example. |
| 2 Des 2026 | BBK-01 diimplementasikan: contoh usaha mengikuti BHS-03 dan kotak modal bahan baku diperjelas, termasuk mode gelap dan penjelasan nilai terkunci. Status Perlu diuji. |
| 2 Des 2026 | STK-02 diimplementasikan: Cek stok menjadi tiga tahap, sesi langsung siap dihitung, angka dirapikan, dan Samakan semua mengisi baris kosong. Status Perlu diuji. |
| 2 Des 2026 | NAV-06 diimplementasikan: Pindah stok disembunyikan tanpa relasi cabang aktif, URL langsung memberi pesan ramah, dan sisa teks pengguna diterjemahkan. Status Perlu diuji. Tes fitur, build, dan Pint lulus; suite penuh tetap 15 gagal + 3 error pada Auth, Profile, Example (266 tes, 248 lulus). |
| 2 Des 2026 | NAV-04 diimplementasikan: Laporan Penjualan mendapat halaman sendiri dengan filter periode dan cakupan toko, memakai izin transactions.view. Status Perlu diuji. |
| 2 Des 2026 | LAP-02 diimplementasikan: tiga kartu utama Untung-Rugi dan rincian yang dapat dibuka; teks pembanding tidak dipotong. Status Perlu diuji. Build lulus. |
| 2 Des 2026 | LAP-03 diimplementasikan: sumbu numerik jam berjarak tetap dan data 00–23 lengkap di kedua laporan. Status Perlu diuji. |
| 2 Des 2026 | LAP-04 diimplementasikan: kedua laporan dapat diunduh sebagai PDF dan dibagikan sebagai ringkasan teks melalui WhatsApp. Status Perlu diuji. Suite penuh tetap 15 gagal + 3 error pada Auth, Profile, Example. |
| 2 Des 2026 | BRD-02 diimplementasikan: Perlu Perhatian menampilkan bahan baku aktif yang menipis dengan tautan sesuai izin dan modul. Status Perlu diuji. |
| 2 Des 2026 | BHS-04 diimplementasikan: kontras Modul tambahan, Print Android/PWA, kartu umur hutang, dan label kategori biaya diperkuat. Kotak modal bahan baku diperiksa ulang. Status Perlu diuji. |
| 2 Des 2026 | BLJ-04: Purchases/Create.jsx memperingatkan saat isian belum disimpan sebelum navigasi Inertia atau menutup/memuat ulang tab. Pengiriman form tidak memicu peringatan; setelah tersimpan atau saat form belum berubah, peringatan tidak muncul. Diuji di purchase-draft-guard.test.mjs. Status Perlu diuji. |
| 2 Des 2026 | NAV-03: Breadcrumb 22 halaman mengikuti grup Kasir, Produk & Stok, Belanja & Biaya, dan Pengaturan. Penjualan bon mengikuti letak menu Kasir saat ini meskipun kriteria awal menyebut Belanja & Biaya; halaman lain disesuaikan dari audit grup menu. Status Perlu diuji. |
| 2 Des 2026 | NAV-07: Tombol Refresh manual dihapus dari delapan halaman biasa. useRefreshOnFocus memuat ulang data ringan saat jendela kembali fokus tanpa mengganggu navigasi, isian aktif, atau modal/form terbuka; sinkronisasi printer tidak diubah. Diuji di refresh-on-focus.test.mjs. Status Perlu diuji. |
| 2 Des 2026 | BHS-05: Seluruh isian tanggal halaman tenant dan ReportPeriodPicker memakai LocalizedDateInput dengan tampilan dd/mm/yyyy dan nilai server Y-m-d. Isian dapat dikosongkan, menghormati batas tanggal dan disabled, serta meneruskan atribut aksesibilitas. Diuji di localized-date-input.test.mjs. Status Perlu diuji. |
| 2 Des 2026 | NAV-05: Menu Produk & Stok kini memiliki satu entri Bahan baku dengan tab Data bahan dan Stok bahan; menu Stok khusus produk. Kedua URL lama dan izin terpisah tetap berlaku, termasuk tautan Perlu Perhatian dari Beranda. Diuji di PermissionViewAccessTest.php dan raw-material-navigation.test.mjs. Status Perlu diuji. |
| 2 Des 2026 | BHS-02: Teks pengguna laporan belanja, pengaturan, karyawan, tagihan, akun, dan jaringan toko memakai istilah Indonesia seperti umur hutang, nilai persediaan, Unduh, toko, dan Cetak otomatis. Contoh isian memakai Contoh:. Status internal dan nama route tidak diubah. Diuji di tenant-language.test.mjs. Status Perlu diuji. |
| 2 Des 2026 | BRD-03: Beranda mengingatkan sesi kasir toko sendiri yang masih terbuka sejak sebelum hari ini Asia/Jakarta saat sesi diwajibkan dan pengguna boleh melihat laporan sesi. Status Perlu diuji. |
| 2 Des 2026 | BHS-08: Versi web dan aplikasi cetak Android diselaraskan ke v1.3.0; catatan pembaruan ditambahkan ke halaman Versi Aplikasi dan dokumen rilis. APK Android masih harus dibangun ulang. Tes fokus versi/Beranda 20 lulus (319 asersi), build dan Pint lulus; suite penuh 278 tes: 260 lulus, tetap 15 gagal + 3 error pada Auth, Profile, Example. Status Perlu diuji. |
| 3 Des 2026 | BRD-03 diperbaiki: pengingat sesi lama berlaku untuk sesi wajib maupun opsional, tetap dibatasi per toko dan izin laporan sesi. Catatan rilis 1.3.0 disesuaikan. Status tetap Perlu diuji. |
| 3 Des 2026 | BHS-02: istilah Tenant pada Versi Aplikasi diganti Toko; audit ulang Profile, Langganan, Cabang, dan komponen bersama tidak menemukan sisa pada teks tampilan. Tes bahasa diperluas ke halaman bersama Versi Aplikasi dan Akun. Status tetap Perlu diuji; versi tidak diubah. |
| 3 Des 2026 | Dicek manual di aplikasi dan disetujui pemilik proyek: NAV-03, NAV-04, NAV-05, NAV-06, NAV-07, BHS-02, BHS-03, BHS-04, BHS-05, BHS-08, BRD-02, BRD-03, PRD-05, PRD-06, STK-02, BBK-01, KSR-02, KSR-03, KSR-04, KSR-05, KSR-06, KSR-07, TRX-02, PJB-01, LAP-02, LAP-03, LAP-04, AKS-02 menjadi Selesai. BLJ-04 tetap Perlu diuji (dialog konfirmasi draf belum dicek manual). |
| 3 Des 2026 | BLJ-04 dicek manual: form kosong pindah halaman tanpa peringatan; form terisi memunculkan dialog "Belanja stok belum disimpan", "Tetap mengisi" mempertahankan isian, "Tinggalkan halaman" berpindah. Status Selesai. Seluruh 50 kebutuhan selesai. |
