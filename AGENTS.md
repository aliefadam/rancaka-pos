# AGENTS.md

Panduan untuk agen AI (Codex, dll.) yang bekerja di repo ini.

## Proyek

Rancaka adalah aplikasi kasir dan pengelolaan toko untuk usaha kecil (warung, petshop, kafe, dll.).
Penggunanya pemilik usaha yang bukan orang teknis.

- Backend: Laravel 13, PHP 8.3
- Frontend: Inertia.js 2 + React 18, Tailwind CSS
- Halaman tenant: `resources/js/Pages/Tenant/`
- Komponen bersama: `resources/js/Components/` (pakai `Select`, `MoneyInput`, `LocalizedDateInput`, `ConfirmDialog`, `Modal`, dll. yang sudah ada sebelum membuat yang baru)
- Pesan validasi: `lang/id/validation.php`
- Spesifikasi fitur: `docs/PRD_*.md`

## Perintah

```bash
php artisan test                       # semua tes (SQLite in-memory)
php artisan test --filter=NamaTes      # tes tertentu
npm run build                          # wajib lolos setelah mengubah file JSX
vendor/bin/pint --dirty                # rapikan file PHP yang diubah
```

## Daftar pekerjaan saat ini

Pekerjaan perbaikan UX tercatat di **`docs/PRD_UX_REVIEW_ULANG.md`**. File ini adalah sumber kebenaran:
apa yang harus dikerjakan, kriteria diterima, dan statusnya.

Jika diminta "kerjakan PRD", "lanjutkan perbaikan UX", atau sejenisnya tanpa ID tertentu:

1. Baca `docs/PRD_UX_REVIEW_ULANG.md`.
2. Ambil item berstatus **Belum** berikutnya sesuai bagian "Urutan Pengerjaan".
   Kerjakan satu item, atau beberapa item di halaman yang sama, per tugas. Jangan mengerjakan seluruh daftar sekaligus.
3. Lewati item berstatus **Selesai** dan **Perlu diuji**.
4. Penuhi semua poin di "Kriteria diterima". Baca juga "Catatan": sebagian item meminta pengecekan dulu
   sebelum membangun sesuatu (misalnya KSR-07).
5. Tambah atau perbarui tes di `tests/Feature/` untuk perubahan perilaku backend.
6. Jalankan `php artisan test` dan `npm run build`. Keduanya harus lolos.
7. Perbarui item di `docs/PRD_UX_REVIEW_ULANG.md`:
   - ubah `Status` menjadi **Perlu diuji**;
   - tambahkan baris `- Implementasi: <ringkasan singkat, file utama yang diubah, tes yang ditambahkan>`;
   - perbarui tabel "Ringkasan per Prioritas" dan jumlah di "Status Dokumen";
   - tambahkan satu baris di "Riwayat Perubahan".
8. Setelah tes dan build lolos, langsung commit per item dengan pesan berawalan ID PRD (mis. 'TRX-02: ...'). Jangan push. Jangan pernah menandai item Selesai di PRD.
9. Laporkan item yang dikerjakan, file yang diubah, dan hal yang perlu dicek manual.

Aturan status:

- **Jangan pernah** mengubah status menjadi **Selesai**. Itu hanya dilakukan pemilik proyek setelah mengecek di aplikasi.
- Jika item tidak bisa dikerjakan sesuai kriteria, atau butuh keputusan (misalnya BRD-03),
  biarkan status **Belum**, tambahkan `- Pertanyaan: ...`, lalu laporkan.
- Jangan mengubah atau membuat ulang file `.docx` di `docs/`. Itu hanya salinan untuk dibaca manusia.

## Aturan antarmuka

- Semua teks yang terlihat pengguna memakai **bahasa Indonesia awam**. Hindari istilah teknis dan bahasa Inggris
  (contoh yang dihindari: Outstanding, Void, Breakdown, aging, tenant, HPP). Pakai istilah yang sudah ada:
  Untung bersih, Uang masuk, Biaya, Belanja stok, Pemasok, Hutang ke pemasok, Penjualan bon, Cek stok, Sesi kasir.
- Placeholder kolom angka **tidak boleh** berupa angka (misalnya "0", "10", "15.000"), karena terlihat seperti isian asli.
  Pakai teks seperti "Isi harga jual" atau "Isi jumlah".
- Tanggal tampil dalam format Indonesia ("28 Okt 2026"). Kolom tanggal dari Laravel (cast `date`) dikirim sebagai
  ISO lengkap (`2026-10-28T00:00:00.000000Z`). Ambil `String(value).slice(0, 10)` sebelum menambahkan jam.
- Pesan error per kolom harus hilang begitu kolom itu diubah (lihat `clearFieldErrors` di
  `resources/js/Pages/Tenant/Products/ProductFormModal.jsx`).
- Jangan memotong angka uang dengan `truncate`; biarkan turun ke baris berikutnya.
- Isian opsional jangan diberi tanda wajib (*). Tampilan awal form cukup berisi kolom yang wajib;
  sisanya di bagian lanjutan yang bisa dibuka.
- Contoh isian disesuaikan dengan jenis usaha, atau dibuat netral.
- Dukung mode gelap: jangan memakai warna putih/abu terang tetap tanpa varian gelap.

## Batasan

- Jangan mengubah perhitungan bisnis (harga, stok, laporan keuangan) kecuali kriteria item memintanya.
- Jangan menaikkan versi di `VERSION` kecuali diminta.
- Jangan commit atau push kecuali diminta.
- Jangan mengubah file di luar cakupan item yang sedang dikerjakan.
