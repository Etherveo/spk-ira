# Laporan Tahap 2: Registrasi Akun, Eye Toggle Kata Sandi, Panduan Alur, dan Reset Simulasi

Tanggal: 2026-12-17
Fase: Akun Terisolasi per Pengguna + TOPSIS Modular (Tahap 2 dari 5)
Acuan rencana: [v3-task_005.md](v3-task_005.md)

## Ringkasan Perubahan

1. **Pendaftaran akun tanpa surel dan tanpa kode undangan (`/daftar`)**
   - Menambahkan [RegisterRequest.php](../../../app/Http/Requests/RegisterRequest.php): validasi `username` (huruf kecil, angka, `-`, `_`, panjang 3 sampai 30 karakter, unik pada `users.username`) serta kebijakan kata sandi interim (minimal 8 karakter berisi huruf dan angka, dengan konfirmasi).
   - Menambahkan [RegisterController.php](../../../app/Http/Controllers/RegisterController.php):
     - Pembatasan percobaan pendaftaran per IP (`RateLimiter`, 5 percobaan per 600 detik).
     - Penegakan kuota atomik di dalam `DB::transaction()` (menyisipkan baris akun terlebih dahulu agar SQLite memegang write lock, lalu membatalkan transaksi bila jumlah akun melampaui `SPK_MAX_USERS` yang defaultnya 10).
     - Login otomatis, regenerasi ID sesi, dan pengalihan ke `/selamat-datang`.
   - Membuat [register.blade.php](../../../resources/views/auth/register.blade.php) memakai komponen `x-*` lengkap dengan indikator kuota akun terpakai (`totalUsers / maxUsers`) dan peringatan saat kuota penuh.

2. **Eye toggle kata sandi aksesibel pada login dan registrasi**
   - Memperbarui [input.blade.php](../../../resources/views/components/input.blade.php) dengan prop `passwordToggle` yang merender tombol `type="button"` berukuran minimal `44x44` px, `aria-controls`, `aria-pressed`, `aria-label`, `title`, dan label layar pembaca.
   - Memperbarui [app.js](../../../resources/js/app.js) untuk mengganti tipe input `password` <-> `text` tanpa mengirim form, sekaligus menyinkronkan `aria-pressed`, `aria-label`, `title`, dan ikon SVG.
   - Mengaktifkan `:passwordToggle="true"` serta tautan ke `/daftar` pada [login.blade.php](../../../resources/views/auth/login.blade.php) dan pada dua kolom kata sandi di [register.blade.php](../../../resources/views/auth/register.blade.php).

3. **Panduan alur, dashboard ramah akun baru, dan reset data simulasi**
   - Menambahkan [SesiController.php](../../../app/Http/Controllers/SesiController.php) untuk rute `/selamat-datang`, `POST /selamat-datang/muat-studi-kasus`, dan `POST /sesi/reset-simulasi`.
   - Membuat [welcome.blade.php](../../../resources/views/welcome.blade.php) berisi penjelasan ringkas tentang TOPSIS, nilai `V`, 6 langkah studi kasus, pilihan memuat contoh studi kasus Ira Stationery, dan pengantar ruang kerja modular (akan diaktifkan penuh pada Tahap 4).
   - Membuat komponen [step-guide.blade.php](../../../resources/views/components/step-guide.blade.php) dan memasangnya pada seluruh halaman langkah studi kasus: [alternatif/index.blade.php](../../../resources/views/alternatif/index.blade.php), [kriteria/index.blade.php](../../../resources/views/kriteria/index.blade.php), [skor/index.blade.php](../../../resources/views/skor/index.blade.php), [estimasi/index.blade.php](../../../resources/views/estimasi/index.blade.php), [hasil/index.blade.php](../../../resources/views/hasil/index.blade.php), [hasil/validasi.blade.php](../../../resources/views/hasil/validasi.blade.php), [analisis/sensitivitas.blade.php](../../../resources/views/analisis/sensitivitas.blade.php), [analisis/rank-reversal.blade.php](../../../resources/views/analisis/rank-reversal.blade.php), dan [analisis/banding-saw.blade.php](../../../resources/views/analisis/banding-saw.blade.php).
   - Memperbarui [layouts/app.blade.php](../../../resources/views/layouts/app.blade.php) dengan tautan `Panduan` dan menampilkan menu langkah studi kasus hanya setelah akun memuat sesi studi kasus.
   - Memperbarui [dashboard.blade.php](../../../resources/views/dashboard.blade.php) agar akun baru melihat `<x-empty-state>` dengan tombol muat contoh studi kasus, sedangkan sesi studi kasus menampilkan tombol `Kembalikan ke Data Simulasi Awal` dengan konfirmasi.
   - Mendaftarkan rute baru pada [web.php](../../../routes/web.php).

4. **Pengujian baru**
   - Membuat [RegistrationAndWelcomeTest.php](../../../tests/Feature/RegistrationAndWelcomeTest.php) dengan 6 skenario: eye toggle pada `/login` dan `/daftar`, alur pendaftaran berhasil sampai `/selamat-datang`, validasi username dan kata sandi, penolakan kuota maksimal 10 akun, throttle pendaftaran per IP, serta muat studi kasus + reset simulasi terisolasi antar pengguna (dengan nilai `V` v3 tetap identik: `A1 0,8010`, `A3 0,5218`, `A2 0,5154`, `A5 0,4757`, `A4 0,2228`).

## Hasil Pengujian & Audit

- **Asset build:** `npm.cmd run build` berhasil (`app-kXX7gCQB.css`, `app-BeGgJO8_.js`).
- **PHPUnit:** `php artisan test --without-tty` -> **50 passed, 2900 assertions** (0 failed, 0 skipped).
- **Pemindai dash (`scan_dashes.py`):** **Total temuan: 0** pada seluruh berkas Tahap 2 yang dibuat/diubah.
- **Audit Playwright + `@axe-core/playwright` (`4.14.1`) pada 375px, 768px, 1280px (13 halaman x 3 ukuran = 39 run):**
  - Pelanggaran WCAG AA (`violations`): **0**
  - Kontras warna belum pasti (`incompleteColorContrast`): **0**
  - Kegagalan affordance diam: **0**
  - Kegagalan navigasi keyboard (`Tab`/`Space`/`Enter`/`Escape`, termasuk uji `Space` dan `Enter` pada eye toggle `/login` dan `/daftar` tanpa mengirim form): **0**
  - Overflow horizontal: **0**
  - Target sentuh di bawah 44px: **0**
  - Console error & permintaan eksternal: **0**

## Catatan Penyesuaian Tes Selama Tahap 2

- Pada penulisan awal `RegistrationAndWelcomeTest.php`, pemanggilan `$this->fixture['topsis']['prioritas']` memicu galat kunci array karena struktur fixture `workbook_v3_expected.json` menyimpan daftar baris peringkat pada `$this->fixture['urutan_prioritas']['baris']`. Baris tersebut diperbaiki pada tes tanpa mengubah fixture maupun kode aplikasi, dan dijalankan ulang hingga lulus penuh.

## Status Git & Commit

- Commit + push ke `origin main` menyertakan seluruh berkas Tahap 2 dan laporan ini.

## Pertanyaan Terbuka yang Masih Tersisa (Belum Diputuskan Pemilik Proyek)

1. Apakah batas `SPK_MAX_USERS=10` menghitung akun `direktur` hasil seed atau 10 pendaftar di luar `direktur`? (Interim: menghitung seluruh baris di tabel `users`, termasuk `direktur`.)
2. Kebijakan kata sandi final dan masa retensi log harian/audit? (Interim: minimal 8 karakter dengan huruf dan angka; retensi log disiapkan 30 hari pada Tahap 3.)
3. Perlukah perintah Artisan untuk menghapus akun tertentu dan membersihkan akun tidak aktif setelah N hari? (Interim: ditunda, tidak dibuat dulu.)
4. Perlukah batas maksimum jumlah alternatif dan kriteria per sesi modular? (Interim: belum dibatasi secara kaku, disiapkan pada Tahap 4.)
