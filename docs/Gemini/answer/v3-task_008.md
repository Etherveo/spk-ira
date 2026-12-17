# Laporan Tahap 3: Audit Logging, Halaman Error Bahasa Indonesia, dan Meta Noindex

Tanggal: 2026-12-17
Fase: Akun Terisolasi per Pengguna + TOPSIS Modular (Tahap 3 dari 5)
Acuan rencana: [v3-task_005.md](v3-task_005.md)

## Ringkasan Perubahan

1. **Saluran log harian (`daily`) dan audit terpisah (`audit`)**
   - Memperbarui [config/logging.php](../../../config/logging.php) agar `LOG_STACK` memakai default `daily` dengan retensi 30 hari (`LOG_DAILY_DAYS`) dan menambahkan saluran `audit` harian (`storage/logs/audit-*.log`, `LOG_AUDIT_DAYS` default 30 hari).
   - Memperbarui [.env.example](../../../.env.example) dengan `LOG_STACK=daily`, `LOG_DAILY_DAYS=30`, dan `LOG_AUDIT_DAYS=30`.

2. **Pencatat peristiwa autentikasi dan sesi tanpa kata sandi**
   - Membuat [AuditLogger.php](../../../app/Support/AuditLogger.php) yang menyaring kunci sensitif (`password`, `password_confirmation`, `current_password`, `new_password`, `token`, `_token`) sebelum mencatat peristiwa beserta `user_id`, `username`, `ip`, `method`, dan `url`.
   - Memasang pemanggilan `AuditLogger::log(...)` pada [LoginController.php](../../../app/Http/Controllers/LoginController.php) (`login.success`, `login.failed`, `login.throttled`, `logout`), [RegisterController.php](../../../app/Http/Controllers/RegisterController.php) (`register.success`, `register.quota_exceeded`, `register.throttled`), dan [SesiController.php](../../../app/Http/Controllers/SesiController.php) (`sesi.studi_kasus_loaded`, `sesi.simulasi_reset`).

3. **Penanganan pengecualian tak terduga dengan kode referensi unik**
   - Memperbarui [bootstrap/app.php](../../../bootstrap/app.php) dengan penangan `$exceptions->report(...)` yang menulis galat mentah beserta stack trace ke saluran `daily` lengkap dengan `ref_id` berformat `ERR-YYYYMMDD-XXXXXX`, `user_id`, `url`, dan `method`, serta membagikan `errorRefId` ke tampilan `errors.500`.

4. **Halaman error berbahasa Indonesia memakai komponen `x-*` dan `noindex`**
   - Membuat [errors/layout.blade.php](../../../resources/views/errors/layout.blade.php), [errors/404.blade.php](../../../resources/views/errors/404.blade.php), [errors/419.blade.php](../../../resources/views/errors/419.blade.php), dan [errors/500.blade.php](../../../resources/views/errors/500.blade.php) memakai `<x-card>`, `<x-badge>`, `<x-alert>`, dan `<x-button>` (tanpa query database maupun `<a>`/`<button>` mentah).
   - Memperbarui [robots.txt](../../../public/robots.txt) menjadi `User-agent: *` / `Disallow: /` serta menambahkan `<meta name="robots" content="noindex, nofollow">` pada [layouts/app.blade.php](../../../resources/views/layouts/app.blade.php) dan [errors/layout.blade.php](../../../resources/views/errors/layout.blade.php).

5. **Pengujian baru**
   - Membuat [AuditLogAndErrorPagesTest.php](../../../tests/Feature/AuditLogAndErrorPagesTest.php) yang menguji pencatatan peristiwa autentikasi tanpa kebocoran kata sandi, tampilan halaman `404` dan `419` berbahasa Indonesia + `noindex`, halaman `500` saat `APP_DEBUG=false` menampilkan `ERR-...` yang cocok dengan berkas log harian berisi stack trace, serta `robots.txt`.

## Hasil Pengujian & Audit

- **Asset build:** `npm.cmd run build` berhasil (`app-B0a_mGXk.css`, `app-BeGgJO8_.js`).
- **PHPUnit:** `php artisan test --without-tty` -> **54 passed, 2934 assertions** (0 failed, 0 skipped). Tidak ada tes yang gagal atau diedit setelah gagal.
- **Pemindai dash (`scan_dashes.py`):** **Total temuan: 0** pada seluruh berkas Tahap 3 yang dibuat/diubah.
- **Audit Playwright + `@axe-core/playwright` (`4.14.1`) pada 375px, 768px, 1280px (14 halaman termasuk halaman 404 x 3 ukuran = 42 run):**
  - Pelanggaran WCAG AA (`violations`): **0**
  - Kontras warna belum pasti (`incompleteColorContrast`): **0**
  - Kegagalan affordance diam: **0**
  - Kegagalan navigasi keyboard: **0**
  - Overflow horizontal: **0**
  - Target sentuh di bawah 44px: **0**
  - Permintaan eksternal: **0** (hanya status 404 bawaan peramban saat sengaja mengunjungi URL uji 404).

## Status Git & Commit

- Commit + push ke `origin main` menyertakan seluruh berkas Tahap 3 dan laporan ini.

## Pertanyaan Terbuka yang Masih Tersisa (Belum Diputuskan Pemilik Proyek)

1. Apakah batas `SPK_MAX_USERS=10` menghitung akun `direktur` hasil seed atau 10 pendaftar di luar `direktur`? (Interim: menghitung seluruh baris di tabel `users`, termasuk `direktur`.)
2. Kebijakan kata sandi final dan masa retensi log harian/audit? (Interim: minimal 8 karakter dengan huruf dan angka; retensi log harian dan audit 30 hari.)
3. Perlukah perintah Artisan untuk menghapus akun tertentu dan membersihkan akun tidak aktif setelah N hari? (Interim: ditunda, tidak dibuat dulu.)
4. Perlukah batas maksimum jumlah alternatif dan kriteria per sesi modular? (Interim: belum dibatasi secara kaku, disiapkan pada Tahap 4.)
