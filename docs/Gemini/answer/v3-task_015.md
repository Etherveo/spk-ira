# Laporan Tahap 3: Pembaruan README dan Verifikasi Akhir Alur Tunggal 5 Langkah

Tanggal: 2026-12-17
Referensi rencana: [v3-task_012.md](v3-task_012.md) · Laporan sebelumnya: [v3-task_014.md](v3-task_014.md)

## Ringkasan Perubahan Tahap 3

1. **Pembaruan menyeluruh `README.md`**
   - Memperbarui [README.md](../../../README.md) agar seluruhnya mengikuti alur tunggal 5 langkah murni TOPSIS (**Alternatif -> Kriteria -> Bobot Kriteria -> Input Skor Berlabel 1 sampai 5 -> Hasil**).
   - Mendokumentasikan set 5 kriteria contoh Ira Stationery (`C1` Manfaat bobot 25, `C2` Urgensi kebutuhan bobot 30, `C3` Biaya pengembangan bobot 25, `C4` Waktu pengembangan bobot 10, `C5` Risiko teknis bobot 10), rentang basis numerik `Rupiah` & `Minggu`, opsi **Basis Angka** pendamping deterministik, serta matriks `X` dan nilai `V` acuan (`A1 0,7829`, `A2 0,7035`, `A3 0,6136`, `A5 0,3936`, `A4 0,2578`) beserta panduan verifikasi silang rumus TOPSIS di Excel.
   - Menghapus dokumentasi fitur yang sudah dibuang (mesin estimasi tugas/jam kerja/UMP/tarif, anggaran ilustrasi & biaya kumulatif, aturan admin `C3 = 1`, skenario bobot kustom, pemetaan 8 sheet workbook v3, dan pemisahan dua mode).
   - Memperbarui bagian perilaku `db:seed` dua kali (`UserSeeder` + `WorkbookSimulasiSeeder::sinkronkanUntukDirektur()`) dan catatan pembacaan log aplikasi harian (`ERR-...`) serta log audit (`sesi.created`, `sesi.contoh_ira_loaded`, `sesi.duplicated`, `sesi.deleted`).

## Hasil Verifikasi Akhir End-to-End

- **Setup bersih & idempotensi SQLite lokal:**
  - `php artisan migrate:fresh --seed --force` berhasil membangun seluruh 14 berkas migrasi dan mengisi seed awal.
  - Pengulangan `php artisan db:seed --force` berjalan idempoten tanpa galat atau duplikasi data.
- **Asset build:** `npm.cmd run build` berhasil (`app-BtqmJlb-.css`, `app-CrVmyJFa.js`).
- **PHPUnit:** `php artisan test --without-tty` -> **39 passed, 1342 assertions** (0 failed, 0 skipped).
- **Pemindai dash (`scan_dashes.py`):** **Total temuan: 0** pada [README.md](../../../README.md) dan laporan ini.
- **Kebersihan Git (`git ls-files`):** `git ls-files | Select-String -Pattern "\.env$|sqlite"` kosong (berkas `.env` dan `database.sqlite` tidak ter-track).
- **Audit Playwright + `@axe-core/playwright` (`4.14.1`) pasca `migrate:fresh --seed` pada 14 halaman alur tunggal x 3 viewport (`375px`, `768px`, `1280px`) = 42 run:**
  - Pelanggaran WCAG AA (`violations`): **0**
  - Kontras warna belum pasti (`incompleteContrast`): **0**
  - Kegagalan affordance diam: **0**
  - Kegagalan navigasi keyboard: **0**
  - Overflow horizontal: **0**
  - Target sentuh di bawah 44px: **0**
  - Kegagalan tata letak kartu skor mobile: **0**
  - Uji live tambah kriteria tanpa satuan/keterangan & saran deterministik `basis_angka`: **Lulus** (`emptySatuanCheckOk: true`, `basisSuggestionCheckOk: true`).
  - Console error & permintaan eksternal: **0**.

## Rekap Commit Revisi Penyederhanaan (`origin/main`)

1. **Tahap 0 (`f520806`):** Rencana revisi besar penyederhanaan alur SPK TOPSIS ([v3-task_012.md](v3-task_012.md)).
2. **Tahap 1 (`7222d96`):** Fondasi skala label 5 opsi berarah Benefit/Cost, kolom `nilai_skor.basis_angka`, validator & assembler baru, generator & fixture `contoh_ira_5kriteria_expected.json`, serta unit test `SkalaLabelHelperTest` dan `ContohIraTopsisTest` ([v3-task_013.md](v3-task_013.md)).
3. **Tahap 2 (`bf3d2bb`):** Penyatuan ke alur tunggal 5 langkah (`/dashboard`, `/selamat-datang`, `/sesi/*`), dropdown skor berlabel 1 sampai 5 + saran deterministik basis angka, pembuangan fitur/berkas/tes legacy, dan pembaruan seluruh suite tes + audit aksesibilitas ([v3-task_014.md](v3-task_014.md)).
4. **Tahap 3 (commit tahap ini):** Pembaruan `README.md` dan verifikasi akhir end-to-end ([v3-task_015.md](v3-task_015.md)).

## Pertanyaan Terbuka yang Masih Tersisa (Menunggu Keputusan Pemilik Proyek)

1. **Usulan pembagian ulang bobot 5 kriteria contoh Ira (`25, 30, 25, 10, 10`):** apakah komposisi bobot interim ini disetujui sebagai bobot final contoh?
2. **Rentang basis numerik Biaya (`<= Rp 2.000.000` s.d. `> Rp 8.000.000`) dan Waktu (`<= 1 minggu` s.d. `> 4 minggu`):** apakah rentang interim ini sudah sesuai konteks pengembangan toko?
3. **Batas 10 akun (`SPK_MAX_USERS=10`):** apakah menghitung akun `direktur` hasil seed (`1 + 9 = 10`, perilaku interim saat ini) atau 10 pendaftar di luar `direktur`?
4. **Kebijakan kata sandi final dan masa retensi log:** interim saat ini memakai minimal 8 karakter (huruf dan angka) serta retensi log 30 hari (`LOG_DAILY_DAYS=30`, `LOG_AUDIT_DAYS=30`).
5. **Perintah Artisan hapus akun dan pembersihan akun tidak aktif:** apakah tetap ditunda atau perlu ditambahkan?
6. **Batas maksimum alternatif dan kriteria per sesi:** apakah perlu ditetapkan batas atas?
