# Laporan Tahap 2: Penyatuan Alur Tunggal 5 Langkah, Dropdown Skor Berlabel, dan Penghapusan Fitur Legacy

Tanggal: 2026-12-17
Referensi rencana: [v3-task_012.md](v3-task_012.md) · Laporan sebelumnya: [v3-task_013.md](v3-task_013.md)

## Ringkasan Perubahan

1. **Penyatuan alur tunggal (`/dashboard`, `/selamat-datang`, `/sesi/*`)**
   - Membuat [SpkController.php](../../../app/Http/Controllers/SpkController.php), [SpkAnalisisController.php](../../../app/Http/Controllers/SpkAnalisisController.php), [SpkSesiRequest.php](../../../app/Http/Requests/SpkSesiRequest.php), [SpkAlternatifRequest.php](../../../app/Http/Requests/SpkAlternatifRequest.php), dan [SpkKriteriaRequest.php](../../../app/Http/Requests/SpkKriteriaRequest.php).
   - Menyatukan seluruh rute pada [routes/web.php](../../../routes/web.php): tidak lagi memisahkan mode studi kasus dan mode modular. Tombol **Muat Contoh Ira Stationery** (`POST /sesi/muat-contoh-ira`) menyalin contoh 5 alternatif x 5 kriteria secara deterministik agar pengguna bebas mengubah atau menyusun ulang perhitungannya dari nol.
   - Memperbarui [AppServiceProvider.php](../../../app/Providers/AppServiceProvider.php) agar scoped route binding terisolasi berfokus pada `sesi`, `alternatif`, dan `kriteria` milik `Auth::id()`, serta memperbarui [LoginController.php](../../../app/Http/Controllers/LoginController.php) dan [SesiController.php](../../../app/Http/Controllers/SesiController.php).

2. **Contoh Ira 5 Kriteria & Skala Label 1 sampai 5**
   - Memperbarui [ProvisionSimulasiSession.php](../../../app/Services/ProvisionSimulasiSession.php) untuk mengisi 5 alternatif (`A1`..`A5`, hanya `nama` dan `catatan` opsional), 5 kriteria (`C1` Manfaat bobot 25, `C2` Urgensi 30, `C3` Biaya 25 satuan `Rupiah`, `C4` Waktu 10 satuan `Minggu`, `C5` Risiko 10) lengkap dengan `pedoman_skor` berarah Benefit/Cost, serta 25 sel `NilaiSkor` (skor label `1..5` + `basis_angka` rujukan rupiah dan minggu untuk `C3` & `C4`).
   - Memperbarui [SesiKeputusan.php](../../../app/Models/SesiKeputusan.php) dan [Alternatif.php](../../../app/Models/Alternatif.php) agar bersih dari relasi estimasi dan skenario bobot kustom.

3. **Antarmuka Alur Tunggal Berkomponen `x-*` dan JavaScript Saran Deterministik**
   - Memperbarui [layouts/app.blade.php](../../../resources/views/layouts/app.blade.php), [welcome.blade.php](../../../resources/views/welcome.blade.php), dan [dashboard.blade.php](../../../resources/views/dashboard.blade.php).
   - Membuat 9 tampilan di `resources/views/spk/`: [alternatif.blade.php](../../../resources/views/spk/alternatif.blade.php), [kriteria.blade.php](../../../resources/views/spk/kriteria.blade.php), [bobot.blade.php](../../../resources/views/spk/bobot.blade.php), [skor.blade.php](../../../resources/views/spk/skor.blade.php), [ringkasan.blade.php](../../../resources/views/spk/ringkasan.blade.php), [hasil.blade.php](../../../resources/views/spk/hasil.blade.php), serta [analisis/sensitivitas.blade.php](../../../resources/views/spk/analisis/sensitivitas.blade.php), [analisis/rank-reversal.blade.php](../../../resources/views/spk/analisis/rank-reversal.blade.php), dan [analisis/banding-saw.blade.php](../../../resources/views/spk/analisis/banding-saw.blade.php).
   - Memperbarui [app.js](../../../resources/js/app.js) dengan filter preset Benefit vs Cost di form kriteria, sinkronisasi kartu mobile dan tabel desktop di Langkah 4, serta saran label deterministik dari input `basis_angka` opsional.
   - Memastikan kriteria dengan `satuan` dan `keterangan` kosong berhasil disimpan dan tampil wajar tanpa galat `500`, serta membuang seluruh tampilan anggaran ilustrasi, biaya kumulatif, rincian tugas/jam kerja, parameter UMP/tarif, aturan admin `C3 = 1`, dan form skenario bobot kustom.

## Daftar Berkas, Fitur, dan Tes Legacy yang Dihapus beserta Alasannya

- **Mesin estimasi, biaya kumulatif, dan aturan admin:** `CostTimeEstimator.php`, `EstimasiTugas.php`, `EstimasiController.php`, `UpdateParameterEstimasiRequest.php`, `UpdateBiayaNonSdmRequest.php`, `UpsertEstimasiTugasRequest.php`, `UpdateAnggaranRequest.php`, serta folder view `resources/views/estimasi/` dan `hasil/` -> dihapus sesuai arahan dosen bahwa Biaya dan Waktu memakai skor label 1 sampai 5, bukan langkah estimasi atau rincian tugas/anggaran terpisah.
- **Pemisahan dua mode & skenario kustom:** `DecisionSessionAssembler.php`, `ModularSessionAssembler.php`, `ModularMatrixValidator.php`, `SkenarioBobot.php`, `StoreSkenarioBobotRequest.php`, controller lama (`AlternatifController`, `KriteriaBobotController`, `SkorController`, `HasilController`, `AnalisisController`, `ModularController`, `ModularAnalisisController`, `Concerns/ResolvesActiveSession.php`), FormRequest lama (`StoreAlternatifRequest`, `UpdateAlternatifRequest`, `UpdateKriteriaRequest`, `UpdateBobotRequest`, `UpdateSkorRequest`, `ModularSesiRequest`, `ModularAlternatifRequest`, `ModularKriteriaRequest`), dan view lama (`alternatif/`, `kriteria/`, `skor/`, `analisis/`, `modular/`) -> dihapus dan disatukan menjadi alur tunggal di `SpkController` + `SpkAnalisisController` + `resources/views/spk/`.
- **Fixture & skrip paritas workbook v3 lama:** `tests/Fixtures/workbook_v3_expected.json` dan `scripts/export_workbook_fixture.py` -> diganti oleh [contoh_ira_5kriteria_expected.json](../../../tests/Fixtures/contoh_ira_5kriteria_expected.json) dan [generate_contoh_ira_fixture.py](../../../scripts/generate_contoh_ira_fixture.py) karena arah verifikasi sekarang adalah perhitungan TOPSIS murni atas matriks 5 kriteria.
- **Tes legacy yang dihapus dan digantikan:**
  - `CostTimeEstimatorTest.php` -> mesin estimasi dihapus.
  - `WorkbookSeederParityTest.php`, `DecisionSessionAssemblerTest.php`, `Tahap4InputCrudTest.php`, `Tahap5HasilValidasiTest.php`, `Tahap6AnalisisLanjutanTest.php`, `ModularTopsisFlowTest.php`, `ModularAnalisisLanjutanTest.php`, `ModularExampleCalculationTest.php` -> digantikan oleh [Tahap1FondasiTest.php](../../../tests/Feature/Tahap1FondasiTest.php), [RegistrationAndWelcomeTest.php](../../../tests/Feature/RegistrationAndWelcomeTest.php), [DataIsolationTest.php](../../../tests/Feature/DataIsolationTest.php), [SpkUnifiedFlowTest.php](../../../tests/Feature/SpkUnifiedFlowTest.php), [SpkAnalisisLanjutanTest.php](../../../tests/Feature/SpkAnalisisLanjutanTest.php), [ContohIraTopsisTest.php](../../../tests/Unit/ContohIraTopsisTest.php), dan [SkalaLabelHelperTest.php](../../../tests/Unit/SkalaLabelHelperTest.php), sementara [TopsisEngineTest.php](../../../tests/Unit/TopsisEngineTest.php), [SensitivityAndRankReversalTest.php](../../../tests/Unit/SensitivityAndRankReversalTest.php), [SawComparatorTest.php](../../../tests/Unit/SawComparatorTest.php), dan [ValidasiDataUjiTest.php](../../../tests/Unit/ValidasiDataUjiTest.php) diperbarui ke fixture 5 kriteria tanpa menurunkan ketelitian (`1e-9`).

## Catatan Penyesuaian Selama Tahap 2

- Pada run PHPUnit pertama di Tahap 2 (`38 passed, 1 failed`), [SpkAnalisisLanjutanTest.php](../../../tests/Feature/SpkAnalisisLanjutanTest.php) baris 63 gagal karena prop `caption="Tabel Perbandingan Skor &amp; Peringkat SAW vs TOPSIS"` pada komponen `<x-table>` di [banding-saw.blade.php](../../../resources/views/spk/analisis/banding-saw.blade.php) di-escape ulang oleh Blade menjadi `&amp;amp;`. Entity `&amp;` pada 7 prop atribut Blade di 6 view (`banding-saw`, `alternatif`, `kriteria`, `ringkasan`, `skor`, `welcome`) diperbaiki menjadi `&` polos agar dirender sekali dengan benar.
- Pada run audit Playwright pertama, uji keyboard `tab` pada halaman pendek `/selamat-datang` di 1280px menembus jumlah elemen interaktif hingga kembali ke `document.body` (`:focus-visible` false pada `body`). Penghenti loop saat mencapai `document.body` ditambahkan pada skrip uji Playwright agar hasil merefleksikan seluruh kontrol interaktif halaman.

## Hasil Verifikasi & Audit Tahap 2

- **Migrasi & Seeding SQLite lokal:** `php artisan migrate --force` dan `php artisan db:seed --force` berhasil menyinkronkan data simulasi 5 kriteria.
- **Asset build:** `npm.cmd run build` berhasil (`app-BtqmJlb-.css`, `app-CrVmyJFa.js`).
- **PHPUnit:** `php artisan test --without-tty` -> **39 passed, 1342 assertions** (0 failed, 0 skipped). Nilai `V` contoh Ira 5 kriteria terverifikasi persis (`A1 0,7829`, `A2 0,7035`, `A3 0,6136`, `A5 0,3936`, `A4 0,2578`).
- **Pemindai dash (`scan_dashes.py`):** **Total temuan: 0** pada seluruh berkas kode, view, dan pengujian Tahap 2.
- **Audit Playwright + `@axe-core/playwright` (`4.14.1`) pada 14 halaman alur tunggal x 3 viewport (`375px`, `768px`, `1280px`) = 42 run:**
  - Pelanggaran WCAG AA (`violations`): **0**
  - Kontras warna belum pasti (`incompleteContrast`): **0**
  - Kegagalan affordance diam: **0**
  - Kegagalan navigasi keyboard: **0**
  - Overflow horizontal: **0**
  - Target sentuh di bawah 44px: **0**
  - Kegagalan tata letak kartu skor mobile (`375px`): **0**
  - Uji live tambah kriteria tanpa satuan/keterangan & saran deterministik `basis_angka`: **Lulus** (`emptySatuanCheckOk: true`, `basisSuggestionCheckOk: true`).

## Status Git & Commit

- Seluruh berkas Tahap 2 (penambahan, perubahan, dan penghapusan legacy) beserta laporan ini di-commit ke `main` dan di-push ke `origin main`.

## Pertanyaan Terbuka yang Masih Tersisa (Menunggu Keputusan Pemilik Proyek)

1. **Usulan pembagian ulang bobot 5 kriteria contoh Ira (`25, 30, 25, 10, 10`):** apakah komposisi interim ini disetujui sebagai bobot final contoh?
2. **Rentang basis numerik Biaya (`<= 2 jt` s.d. `> 8 jt`) dan Waktu (`<= 1 minggu` s.d. `> 4 minggu`):** apakah rentang interim ini sudah sesuai kebutuhan?
3. **Batas 10 akun (`SPK_MAX_USERS=10`):** apakah menghitung akun `direktur` hasil seed (`1 + 9 = 10`, interim saat ini) atau 10 pendaftar di luar `direktur`?
4. **Kebijakan kata sandi final dan masa retensi log:** interim saat ini minimal 8 karakter (huruf dan angka) serta retensi log 30 hari.
5. **Perintah Artisan hapus akun dan pembersihan akun tidak aktif:** tetap ditunda atau perlu ditambahkan?
6. **Batas maksimum alternatif dan kriteria per sesi:** apakah perlu ditetapkan batas atas?
