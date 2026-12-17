# Laporan Tahap 5: Analisis Lanjutan TOPSIS Modular dan Pembaruan README

Tanggal: 2026-12-17
Fase: Akun Terisolasi per Pengguna + TOPSIS Modular (Tahap 5 dari 5, Penutup Fase)
Acuan rencana: [v3-task_005.md](v3-task_005.md)

## Ringkasan Perubahan Tahap 5

1. **Analisis Lanjutan untuk Sesi Modular (`/modular/{sesi}/analisis/*`)**
   - Membuat [ModularAnalisisController.php](../../../app/Http/Controllers/ModularAnalisisController.php) yang memakai ulang pure domain services [SensitivityAnalyzer.php](../../../app/Domain/Decision/SensitivityAnalyzer.php), [RankReversalAnalyzer.php](../../../app/Domain/Decision/RankReversalAnalyzer.php), dan [SawComparator.php](../../../app/Domain/Decision/SawComparator.php) tanpa mengubah rumus engine.
   - Memperluas [StoreSkenarioBobotRequest.php](../../../app/Http/Requests/StoreSkenarioBobotRequest.php) agar validasi bobot skenario membaca parameter rute `{sesi}` secara langsung saat dipakai di rute modular dan tetap memakai sesi studi kasus aktif pada rute lama.
   - Mendaftarkan 5 rute analisis modular di [web.php](../../../routes/web.php) (`sensitivitas`, `skenario.store`, `skenario.destroy`, `rankReversal`, `bandingSaw`) dan menambahkan tombol `Analisis Lanjutan` di [modular/hasil.blade.php](../../../resources/views/modular/hasil.blade.php).
   - Membuat 3 tampilan berbahasa sederhana memakai komponen `x-*`:
     - [modular/analisis/sensitivitas.blade.php](../../../resources/views/modular/analisis/sensitivitas.blade.php): ringkasan OAT, perbandingan skenario bobot, form tambah skenario bobot kustom (`total = 100`), dan hapus skenario.
     - [modular/analisis/rank-reversal.blade.php](../../../resources/views/modular/analisis/rank-reversal.blade.php): penjelasan bahwa pergeseran urutan saat satu alternatif dihapus adalah perilaku wajar TOPSIS, tabel ringkasan, dan rincian buka-tutup tiap sub-perhitungan `N - 1`.
     - [modular/analisis/banding-saw.blade.php](../../../resources/views/modular/analisis/banding-saw.blade.php): penjelasan pembanding metode SAW dan tabel skor serta peringkat SAW vs TOPSIS.

2. **Pembaruan Dokumentasi (`README.md`)**
   - Memperbarui [README.md](../../../README.md) untuk mencakup cara daftar akun (`/daftar`), batas maksimal `SPK_MAX_USERS=10`, fitur *eye toggle* sandi, panduan awal (`/selamat-datang`), alur TOPSIS Modular (`/modular`), daftar variabel `.env` baru (`SPK_MAX_USERS`, `LOG_STACK`, `LOG_DAILY_DAYS`, `LOG_AUDIT_DAYS`, `DB_SQLITE_*`), serta cara membaca log aplikasi harian (`storage/logs/laravel-*.log` dengan `ERR-...`) dan log audit (`storage/logs/audit-*.log`).

3. **Pengujian Baru & Pengetatan Isolasi**
   - Membuat [ModularAnalisisLanjutanTest.php](../../../tests/Feature/ModularAnalisisLanjutanTest.php) untuk menguji halaman sensitivitas + CRUD skenario bobot kustom + validasi bobot != 100, halaman rank reversal, halaman banding SAW, kondisi draft belum lengkap, serta penolakan akses sesi studi kasus lewat rute modular (`404`).
   - Memperbarui [DataIsolationTest.php](../../../tests/Feature/DataIsolationTest.php) sehingga parameter `skenario` pada rute modular juga menunjuk `SkenarioBobot` milik akun B pada pengujian akses lintas akun (`404`).

## Hasil Pengujian & Audit Tahap 5

- **Asset build:** `npm.cmd run build` berhasil (`app-sxYFI80P.css`, `app-DvXJsujX.js`).
- **PHPUnit:** `php artisan test --without-tty` -> **59 passed, 3136 assertions** (0 failed, 0 skipped). Tidak ada tes yang gagal atau diubah di Tahap 5. Nilai studi kasus Ira Stationery v3 tetap persis sama (`A1 0,8010`, `A3 0,5218`, `A2 0,5154`, `A5 0,4757`, `A4 0,2228`).
- **Pemindai dash (`scan_dashes.py`):** **Total temuan: 0** pada seluruh berkas Tahap 5 dan `README.md`.
- **Kebersihan Git (`git ls-files`):** `git ls-files | Select-String -Pattern "\.env$|sqlite"` kosong (berkas `.env` dan `database.sqlite` tidak ter-track).
- **Audit Playwright + `@axe-core/playwright` pada 10 halaman modular (termasuk 3 halaman analisis lanjutan) x 3 viewport (`375px`, `768px`, `1280px`) = 30 run:**
  - Pelanggaran WCAG AA (`violations`): **0**
  - Kontras warna belum pasti (`incompleteContrast`): **0**
  - Kegagalan affordance diam: **0**
  - Kegagalan navigasi keyboard: **0**
  - Overflow horizontal: **0**
  - Target sentuh di bawah 44px: **0**
  - Kegagalan tata letak kartu nilai mobile: **0**
  - Console error & permintaan eksternal: **0**

## Rekap Tahapan yang Diselesaikan & Push ke `origin/main`

1. **Tahap 0 (`26a1839`):** Rencana lengkap pada `docs/Gemini/answer/v3-task_005.md` dan ketercakupan `docs/Gemini/` di git.
2. **Tahap 1 (`9145b25`):** Fondasi isolasi per akun, SQLite WAL + `busy_timeout=5000`, scoped route binding, `ProvisionSimulasiSession`, dan `DataIsolationTest` (`v3-task_006.md`).
3. **Tahap 2 (`562ca78`):** Pendaftaran `/daftar`, batas 10 akun, eye toggle sandi, `/selamat-datang`, `<x-step-guide>`, dan reset simulasi per akun (`v3-task_007.md`).
4. **Tahap 3 (`05aaf3f`):** Log harian & `audit` dengan `AuditLogger`, penanganan pengecualian `ERR-...`, halaman error 404/419/500 berbahasa Indonesia, `robots.txt` + meta `noindex` (`v3-task_008.md`).
5. **Tahap 4 (`f5f2c89`):** Inti TOPSIS Modular (`N` x `M`), auto-normalisasi bobot, kartu nilai mobile, opsi biaya kumulatif, contoh terisi terverifikasi manual (`v3-task_009.md`).
6. **Tahap 5 (commit tahap ini):** Analisis lanjutan modular (Sensitivitas/OAT, Rank Reversal, Banding SAW) dan pembaruan `README.md` (`v3-task_010.md`).

## Pertanyaan Terbuka yang Masih Tersisa (Menunggu Keputusan Pemilik Proyek)

1. **Batas 10 akun (`SPK_MAX_USERS=10`):** apakah angka 10 menghitung akun `direktur` hasil seed (interim saat ini: ya, 1 `direktur` + 9 pendaftar = 10), ataukah 10 pendaftar baru di luar `direktur`?
2. **Kebijakan kata sandi final dan masa retensi log:** interim saat ini memakai minimal 8 karakter dengan huruf dan angka, serta retensi 30 hari (`LOG_DAILY_DAYS=30`, `LOG_AUDIT_DAYS=30`).
3. **Perintah Artisan hapus akun dan pembersihan akun tidak aktif:** interim saat ini ditunda belum dibuat; apakah nantinya diperlukan perintah CLI `spk:user-delete` dan `spk:users-prune`?
4. **Batas maksimum alternatif dan kriteria per sesi modular:** interim saat ini belum dibatasi secara kaku; apakah perlu ditetapkan batas atas (misalnya 20 alternatif dan 15 kriteria) untuk menjaga keterbacaan tabel dan waktu render?
