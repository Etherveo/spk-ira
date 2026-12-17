# Laporan Tahap 4: Inti TOPSIS Modular

Tanggal: 2026-12-17
Fase: Akun Terisolasi per Pengguna + TOPSIS Modular (Tahap 4 dari 5)
Acuan rencana: [v3-task_005.md](v3-task_005.md)

## Ringkasan Perubahan

1. **Validator, Assembler, Formatter, dan Penyedia Contoh Modular**
   - Membuat [ModularMatrixValidator.php](../../../app/Domain/Decision/ModularMatrixValidator.php) untuk memvalidasi sesi modular secara terpisah dari aturan tetap studi kasus: menolak `< 2` alternatif, menolak `< 2` kriteria, memblokir total bobot selain 100, memberi peringatan (`PERHATIAN`) bila ada bobot 0, menandai sel kosong/bukan angka/negatif secara spesifik per sel, menolak kolom kriteria yang seluruhnya bernilai 0 (pembagi normalisasi nol), serta memberi peringatan pada kolom yang seluruh nilainya sama persis tanpa menolak perhitungan.
   - Membuat [ModularSessionAssembler.php](../../../app/Services/ModularSessionAssembler.php) yang memanggil ulang [TopsisEngine.php](../../../app/Domain/Decision/TopsisEngine.php) tanpa mengubah rumus engine, mendeteksi selisih nilai `V` tipis (`< 0,02`), menyusun penjelasan kalimat sederhana mengapa peringkat 1 unggul dan peringkat terbawah tertinggal, mendukung biaya kumulatif opsional bila ada kriteria `cost` yang ditandai sebagai kriteria biaya dan anggaran diisi (`> 0`), serta menyusun progres 5 langkah.
   - Menambahkan metode `FormatIndonesia::angka()` di [FormatIndonesia.php](../../../app/Support/FormatIndonesia.php) untuk memformat bilangan bulat maupun desimal modular dengan pemisah ribuan titik dan desimal koma Indonesia.
   - Memperluas [ProvisionSimulasiSession.php](../../../app/Services/ProvisionSimulasiSession.php) dengan `buatSesiModularContoh()` (contoh terisi 4 alternatif modul kasir toko x 4 kriteria campuran Benefit/Cost) dan `duplikatSesiModular()` (salinan lengkap termasuk pemetaan `biaya_kriteria_id`).

2. **Controller, FormRequest, dan Rute Modular Terisolasi (`/modular`)**
   - Membuat [ModularController.php](../../../app/Http/Controllers/ModularController.php) beserta [ModularSesiRequest.php](../../../app/Http/Requests/ModularSesiRequest.php), [ModularAlternatifRequest.php](../../../app/Http/Requests/ModularAlternatifRequest.php), dan [ModularKriteriaRequest.php](../../../app/Http/Requests/ModularKriteriaRequest.php):
     - Pengelolaan daftar sesi: buat sesi kosong, muat contoh terisi, ubah nama dan tujuan, duplikat sesi, dan hapus sesi dengan konfirmasi.
     - Kode alternatif (`A1`, `A2`, ...) dan kriteria (`C1`, `C2`, ...) dibuat otomatis oleh sistem; nama kosong atau duplikat dalam satu sesi ditolak.
     - Rute ber-ID memakai scoped binding milik user pada `AppServiceProvider`, serta penjagaan `ensureModular()` agar sesi bukan mode modular ditolak dengan `404`.
     - Pengaturan bobot menyimpan draft, mendukung indikator total bobot live 100, menyediakan tombol normalisasi otomatis (`POST /modular/{sesi}/bobot/normalisasi`), serta pemilihan kriteria biaya dan batas anggaran opsional.
     - Pengisian matriks nilai mendukung penyimpanan draft maupun simpan final dengan penandaan galat langsung pada sel atau kolom bermasalah.
   - Mendaftarkan grup rute `/modular/*` di [web.php](../../../routes/web.php).

3. **Antarmuka Wizard 5 Langkah & Responsif Mobile**
   - Membuat 7 tampilan Blade memakai komponen `x-*`: [modular/index.blade.php](../../../resources/views/modular/index.blade.php), [modular/alternatif.blade.php](../../../resources/views/modular/alternatif.blade.php), [modular/kriteria.blade.php](../../../resources/views/modular/kriteria.blade.php), [modular/bobot.blade.php](../../../resources/views/modular/bobot.blade.php), [modular/nilai.blade.php](../../../resources/views/modular/nilai.blade.php), [modular/ringkasan.blade.php](../../../resources/views/modular/ringkasan.blade.php), dan [modular/hasil.blade.php](../../../resources/views/modular/hasil.blade.php).
   - Memperbarui [stepper.blade.php](../../../resources/views/components/stepper.blade.php) agar jumlah kolom menyesuaikan 4, 5, atau 6 langkah, serta menambahkan sinkronisasi nilai antar kartu mobile dan tabel desktop di [app.js](../../../resources/js/app.js) (`data-sync-nilai-key`).
   - Menghubungkan tautan `TOPSIS Modular` pada [layouts/app.blade.php](../../../resources/views/layouts/app.blade.php), [welcome.blade.php](../../../resources/views/welcome.blade.php), dan [dashboard.blade.php](../../../resources/views/dashboard.blade.php).

4. **Pengujian Baru & Pembaruan Isolasi**
   - Membuat [ModularExampleCalculationTest.php](../../../tests/Unit/ModularExampleCalculationTest.php) untuk memverifikasi langkah X, R, Y, A+, A-, D+, D-, V, dan status anggaran contoh modular secara mandiri terhadap `TopsisEngine::hitung` (toleransi `1e-9`).
   - Membuat [ModularTopsisFlowTest.php](../../../tests/Feature/ModularTopsisFlowTest.php) untuk menguji seluruh alur CRUD, validasi kolom nol/seragam/negatif, normalisasi bobot otomatis, bobot 0, draft, ringkasan, hasil, opsi sembunyikan biaya kumulatif, serta duplikat dan hapus sesi.
   - Memperluas [DataIsolationTest.php](../../../tests/Feature/DataIsolationTest.php) agar seluruh rute ber-ID `/modular/*` teruji menolak akses lintas pengguna (`404`).

## Hasil Pengujian & Audit

- **Asset build:** `npm.cmd run build` berhasil (`app-sxYFI80P.css`, `app-DvXJsujX.js`).
- **PHPUnit:** `php artisan test --without-tty` -> **57 passed, 3094 assertions** (0 failed, 0 skipped). Nilai studi kasus Ira Stationery v3 tetap tidak berubah (`A1 0,8010`, `A3 0,5218`, `A2 0,5154`, `A5 0,4757`, `A4 0,2228`).
- **Pemindai dash (`scan_dashes.py`):** **Total temuan: 0** pada seluruh berkas Tahap 4 yang dibuat/diubah.
- **Audit Playwright + `@axe-core/playwright` (`4.14.1`) pada 7 halaman modular x 3 viewport (`375px`, `768px`, `1280px`) = 21 run:**
  - Pelanggaran WCAG AA (`violations`): **0**
  - Kontras warna belum pasti (`incompleteContrast`): **0**
  - Kegagalan affordance diam: **0**
  - Kegagalan navigasi keyboard: **0**
  - Overflow horizontal: **0**
  - Target sentuh di bawah 44px: **0**
  - Kegagalan tata letak kartu nilai mobile (`375px` memakai kartu per alternatif dan menyembunyikan tabel; `768px`/`1280px` memakai tabel): **0**

## Catatan Penyesuaian Selama Tahap 4

- Pada run pengujian awal Tahap 4, dua tes di `ModularTopsisFlowTest` gagal dengan galat `Call to undefined method App\Support\FormatIndonesia::angka()` (kekurangan implementasi di kode aplikasi). Setelah menambahkan `FormatIndonesia::angka()`, run kedua menghasilkan kegagalan satu assertion kalimat di `ModularTopsisFlowTest.php` baris 207 karena tes menulis `"tidak mempengaruhi peringkat"` sedangkan teks pesan di `ModularMatrixValidator.php` adalah `"tidak berpengaruh pada peringkat"`. Baris assertion tes disesuaikan dan seluruh 57 tes lulus penuh.

## Status Git & Commit

- Commit + push ke `origin main` menyertakan seluruh berkas Tahap 4 dan laporan ini.

## Pertanyaan Terbuka yang Masih Tersisa (Belum Diputuskan Pemilik Proyek)

1. Apakah batas `SPK_MAX_USERS=10` menghitung akun `direktur` hasil seed atau 10 pendaftar di luar `direktur`? (Interim: menghitung seluruh baris di tabel `users`, termasuk `direktur`.)
2. Kebijakan kata sandi final dan masa retensi log harian/audit? (Interim: minimal 8 karakter dengan huruf dan angka; retensi log harian dan audit 30 hari.)
3. Perlukah perintah Artisan untuk menghapus akun tertentu dan membersihkan akun tidak aktif setelah N hari? (Interim: ditunda, tidak dibuat dulu.)
4. Perlukah batas maksimum jumlah alternatif dan kriteria per sesi modular? (Interim: belum dibatasi secara kaku.)
