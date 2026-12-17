# Laporan Tahap 2: Kerangka Netral Modular, Navigasi Ramping, Komponen UI Baru, dan Pengaturan Rentang

Tanggal: 17 Desember 2026
Status: Selesai

## 1. Ringkasan Perubahan Tahap 2

1. **Komponen Design System Baru dan Pembaruan Komponen Lama (`resources/views/components/`):**
   - `stepper.blade.php`: Diubah menjadi lingkaran bernomor tiga keadaan (selesai centang, aktif, belum) tanpa badge teks `Selesai`/`Belum Lengkap`, memakai nama langkah tepat (`Alternatif`, `Kriteria`, `Bobot`, `Skor`, `Hasil`), dan di layar mobile tampil ringkas `Langkah x dari 5` beserta progress bar dan panel daftar langkah yang dapat dibuka/tutup.
   - `nav-link.blade.php`: Diubah menjadi tautan teks bergaris bawah dan garis penanda aktif, tidak lagi berbentuk kotak tombol putih.
   - `button.blade.php`: Menambahkan varian `subtle-danger` (tanpa merah solid), `menu-item`, `menu-danger`, ukuran `icon` (44x44 px), serta `chip`.
   - `badge.blade.php`: Warna kuning/amber hanya dipakai untuk `warning`; tag `simulasi`/`contoh` memakai warna netral lembut.
   - `card.blade.php` & `table.blade.php`: Meratakan tampilan kartu dan menambahkan dukungan `scrollHint` serta `stickyFirstCol` untuk kolom pertama menempel saat tabel rincian digeser horizontal.
   - Komponen baru: `modal.blade.php`, `info-popup.blade.php` (tombol `(i)` 44x44 px), `action-menu.blade.php` (menu titik tiga aksesibel keyboard), `toast.blade.php` (menggantikan banner hijau besar), `type-selector.blade.php` (pilihan radio berdampingan), dan `disclosure.blade.php` (panel collapse/expand aksesibel).

2. **Kerangka Netral Modular, Navbar Ramping, Auth, Panduan, dan Halaman Error:**
   - `resources/views/layouts/app.blade.php`: Mengganti nama produk menjadi netral modular `SPK Prioritas TOPSIS` lengkap dengan ikon favicon, merampingkan navbar menjadi `Sesi`, `Panduan`, nama pengguna, dan `Keluar` (menghapus seluruh menu langkah dari navbar desktop & mobile), memakai `<x-toast>`, dan menghapus teks `Ira Stationery Gorontalo` serta `Penyimpanan Lokal SQLite` dari footer.
   - `resources/views/auth/login.blade.php`, `resources/views/auth/register.blade.php`, `resources/views/welcome.blade.php`, dan `resources/views/errors/layout.blade.php`: Diselaraskan ke nama produk `SPK Prioritas TOPSIS`, penamaan `Sesi` menggantikan `Dashboard`, dan penjelasan arah skor seragam Opsi 2 pada halaman `Panduan` (`welcome.blade.php`).

3. **Halaman Pengaturan Rentang Biaya & Waktu per Sesi:**
   - Menambahkan route `GET /sesi/{sesi}/pengaturan-rentang`, `PUT /sesi/{sesi}/pengaturan-rentang`, dan `POST /sesi/{sesi}/pengaturan-rentang/reset` di `routes/web.php`.
   - Membuat `app/Http/Requests/SpkPengaturanRentangRequest.php`, aksi di `SpkController`, dan `resources/views/spk/pengaturan-rentang.blade.php` (terpisah di luar alur 5 langkah TOPSIS, menampilkan pratinjau batas 5 opsi dan 3 opsi untuk Biaya Rupiah & Waktu Minggu).
   - Menambahkan tes `test_pengaturan_rentang_biaya_dan_waktu_berlaku_per_sesi` pada `SpkUnifiedFlowTest` serta memperbarui `AuditLogAndErrorPagesTest` dari `Kembali ke Dashboard` menjadi `Kembali ke Sesi`.

4. **Interaksi JavaScript & CSS (`resources/js/app.js`, `resources/css/app.css`):**
   - Menambahkan preservasi posisi scroll dan fokus lintas submit (`data-preserve-scroll` melalui `sessionStorage`), handler modal, action-menu titik tiga, disclosure, toast dismiss, stepper mobile, serta pembaruan form kriteria untuk pilihan tipe berdampingan dan 3/5 opsi dengan pratinjau sebaris Opsi 2.
   - Menghapus handler `data-basis-cell` / `Terapkan Saran`.

## 2. Hasil Pengujian & Verifikasi

- `npm.cmd run build`: berhasil (`app-DxTvsYJI.css` & `app-DIz99Taz.js`).
- `php artisan test --without-tty`: **40 passed, 1395 assertions** (seluruh suite Unit & Feature termasuk `DesignSystemComplianceTest` dan `DataIsolationTest` lintas route baru `pengaturan-rentang` lulus).
- Pemindai dash (`scan_dashes.py` seluruh berkas Tahap 2): **0 temuan**.
- Audit Playwright + `@axe-core/playwright` (`375px`, `768px`, `1280px`) pada `/login`, `/daftar`, `/selamat-datang`, `/sesi/1/pengaturan-rentang`, dan `/halaman-tidak-ada-404` (15 run + uji buka/tutup modal Escape): **0 pelanggaran WCAG AA, 0 affordance gagal, 0 target di bawah 44 px, dan 0 overflow**.

## 3. Pertanyaan Terbuka Tersisa

1. Perlu tidaknya perintah Artisan pemeliharaan untuk menghapus akun atau memangkas (`prune`) akun tidak aktif setelah jangka waktu tertentu.
2. Batas maksimum jumlah alternatif dan jumlah kriteria per sesi (bila diperlukan selain minimal 2).
