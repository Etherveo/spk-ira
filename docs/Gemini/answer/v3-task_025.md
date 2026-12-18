# Laporan Pembalikan Arah ke Opsi 1 Tahap 1: Domain, Seeder, Fixture, Export Excel/PDF, & Penanganan Sesi Lama

Tanggal: 18 Desember 2026
Status: Selesai

## 1. Ringkasan Perubahan Tahap 1

1. **Pembalikan Preset Label & Rentang Basis Numerik ke Opsi 1 (`app/Domain/Decision/SkalaLabelHelper.php`):**
   - Membalik seluruh preset Cost (`biaya`, `waktu`, `risiko`, `cost_umum`) ke arah Opsi 1 (makin besar makin buruk, skor 5 paling buruk dan skor 1 paling baik):
     - **Biaya (5 opsi / 3 opsi):** `5 Sangat Mahal (> Rp 8.000.000)`, `4 Mahal (> Rp 6.000.000 - Rp 8.000.000)`, `3 Cukup Mahal (> Rp 4.000.000 - Rp 6.000.000)`, `2 Murah (> Rp 2.000.000 - Rp 4.000.000)`, `1 Sangat Murah (<= Rp 2.000.000)`; 3 opsi `3 Mahal (> Rp 6.000.000)`, `2 Cukup Mahal (> Rp 3.000.000 - Rp 6.000.000)`, `1 Murah (<= Rp 3.000.000)`.
     - **Waktu (5 opsi / 3 opsi):** `5 Sangat Lama (> 4 minggu)`, `4 Lama (> 3 - 4 minggu)`, `3 Cukup Lama (> 2 - 3 minggu)`, `2 Cepat (> 1 - 2 minggu)`, `1 Sangat Cepat (<= 1 minggu)`; 3 opsi `3 Lama (> 4 minggu)`, `2 Cukup Lama (> 2 - 4 minggu)`, `1 Cepat (<= 2 minggu)`.
     - **Risiko (5 opsi / 3 opsi):** `5 Sangat Berisiko`, `4 Cukup Berisiko`, `3 Kurang Aman`, `2 Aman`, `1 Sangat Aman`; 3 opsi `3 Sangat Berisiko`, `2 Kurang Aman`, `1 Aman`.
     - **Umum (Beban):** `5 Sangat Berat` s.d. `1 Sangat Ringan`; 3 opsi `3 Berat`, `2 Cukup Berat`, `1 Ringan`.
   - Label preset Benefit (`manfaat`, `urgensi`, `benefit_umum`) tetap (skor 5 terbaik, 1 terburuk).
   - Membalik fungsi `rentangUntukPreset()` agar pada arah Opsi 1 skor 1 mendapat batas terendah (`<= t1`) dan skor 5/3 mendapat batas tertinggi (`> t4` / `> t2`), sambil menyediakan parameter `$arahOpsi2Lama` untuk arsip sesi Opsi 2.
   - Menyimpan metadata `_arah => 'opsi_1'` melalui `bangunPedomanDariInput()`.

2. **Arah Hitung TOPSIS, Tag Alasan, & Penanganan Sesi Lama Opsi 2 (`app/Models/SesiKeputusan.php`, `app/Services/SpkSessionAssembler.php`):**
   - **Menghapus pemaksaan `'benefit'`** di `SpkSessionAssembler::bangunKonteks()` untuk sesi format baru: kriteria Benefit dikirim sebagai `'benefit'` (`A+ = MAX`, `A- = MIN`) dan kriteria Cost dikirim sebagai `'cost'` (`A+ = MIN`, `A- = MAX`), tanpa pembalikan skor diam-diam di backend. Seluruh penganalisis (`TopsisEngine`, `SensitivityAnalyzer`, `SawComparator`, `RankReversalAnalyzer`, `TopsisExcelExporter`) menerima arah hitung sebenarnya; `SawComparator` menormalisasi kolom Cost dengan `min(x) / x_ij`.
   - Membalik perhitungan rasio kebaikan pada `bangunPenjelasanSederhana()` dan `bangunTagAlasanAlternatif()`: Benefit menganggap skor tinggi sebagai keunggulan, sedangkan Cost Opsi 1 menganggap skor rendah sebagai keunggulan. Tag alasan tidak lagi memilih kriteria Cost berskor tinggi (`rasio < 0.6` selalu dilewati), dan Keunggulan serta Catatan tetap berasal dari kriteria berbeda.
   - **Cara menangani sesi lama Opsi 2 (pendekatan non-destruktif yang aman):**
     - Menambahkan `SesiKeputusan::isFormatLamaOpsi2()` untuk mendeteksi sesi terdahulu yang memiliki kriteria Cost tanpa metadata `_arah = opsi_1` dengan label skor tertinggi bernilai positif (`murah`, `cepat`, `aman`, `ringan`) atau skor `1` bernilai negatif (`mahal`, `lama`, `berisiko`, `berat`).
     - Sesi lama Opsi 2 tersebut tidak diubah skor mentahnya secara destruktif di basis data; sebaliknya ditandai `isFormatLama() = true` (lencana `Format lama`), rentang dan fallback labelnya memakai `$arahOpsi2Lama = true`, dan arah hitungnya dijaga tetap `'benefit'` agar arsip perhitungan lama tidak salah hitung terbalik diam-diam.

3. **Seeder Contoh Ira, Fixture Acuan, & Export Excel/PDF Opsi 1 (`ProvisionSimulasiSession.php`, `scripts/generate_contoh_ira_fixture.py`, `TopsisExcelExporter.php`, `hasil-pdf.blade.php`):**
   - Memperbarui matriks Contoh Ira di seeder dan skrip fixture untuk `C1..C5` (bobot `25 / 30 / 25 / 10 / 10`) menjadi: `A1 [4,4,2,2,3]`, `A2 [4,3,2,2,2]`, `A3 [5,3,3,3,5]`, `A4 [3,3,5,4,2]`, `A5 [3,2,3,3,3]`.
   - Meregenerasi `tests/Fixtures/contoh_ira_5kriteria_expected.json` dan menjalankan ulang `php artisan db:seed --class=WorkbookSimulasiSeeder --force`.
   - Memperbarui `TopsisExcelExporter` dan template PDF `hasil-pdf.blade.php`: menghapus catatan Opsi 2, menggantinya dengan keterangan arah Opsi 1 (`Benefit A+=MAX/A-=MIN`, `Cost A+=MIN/A-=MAX`), serta kolom `Arah Hitung` pada `TOPSIS_Hitung` menampilkan `benefit` untuk `C1`, `C2` dan `cost` untuk `C3`, `C4`, `C5`.

4. **Pembaruan & Penambahan Tes (`SkalaLabelHelperTest`, `ContohIraTopsisTest`, `SpkExportTest`, `SpkAnalisisLanjutanTest`, `SpkUnifiedFlowTest`, `Tahap1FondasiTest`, `DataIsolationTest`):**
   - Menguji seluruh preset label & rentang Opsi 1, kecocokan hasil Contoh Ira terhadap nilai target (`A1=0,8196`, `A2=0,7101`, `A3=0,5870`, `A5=0,4063`, `A4=0,3161`), arah `cost` di formula Excel & keamanan sesi arsip Opsi 2, hasil SAW (`3 dari 5 alternatif`), tag alasan Cost skor rendah vs skor tinggi, serta lanjutan skor Opsi 1.

## 2. Hasil Pengujian & Verifikasi

- **Seeder SQLite lokal (`php artisan db:seed --class=WorkbookSimulasiSeeder --force`):** berhasil (`4,45 s`).
- **Tes Otomatis (`php artisan test --without-tty`):** **51 passed, 1568 assertions** (0 gagal).
- **Verifikasi Excel Nyata dengan Python `openpyxl`:**
  - `ARAH_HITUNG`: `['benefit', 'benefit', 'cost', 'cost', 'cost']`.
  - Formula `TOPSIS_Hitung` (`97` rumus) & `Ringkasan_Label` (`10` rumus tertaut) terbaca valid; formula `A+` memuat `MIN(` untuk Cost dan `MAX(` untuk Benefit.
  - Nilai `data_only=True`: `A1=0,8196 (#1)`, `A2=0,7101 (#2)`, `A3=0,5870 (#3)`, `A5=0,4063 (#4)`, `A4=0,3161 (#5)`.
- **Pemindai dash (`scan_dashes.py`):** **0 temuan**.
- *(Catatan ruang lingkup tahap: pembaruan wording seluruh view Blade, halaman Panduan, `README.md`, dan audit Playwright + `@axe-core/playwright` dikerjakan menyeluruh di Tahap 2 `v3-task_026.md`.)*

## 3. Pertanyaan Terbuka Tersisa

1. Perlu tidaknya perintah Artisan pemeliharaan untuk menghapus akun atau memangkas (`prune`) akun tidak aktif setelah jangka waktu tertentu.
2. Batas maksimum jumlah alternatif dan jumlah kriteria per sesi (bila diperlukan selain minimal 2).
