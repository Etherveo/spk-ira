# Laporan Perbaikan Tahap 3: Export Excel Berformula, Export PDF Unduh Langsung, & Pembaruan README

Tanggal: 17 Desember 2026
Status: Selesai

## 1. Ringkasan Perubahan Tahap 3 (Butir 12 & 13)

1. **Export Excel Berformula Saling Terhubung (`app/Services/TopsisExcelExporter.php`):**
   - Membangun generator `.xlsx` 2 sheet (`TOPSIS_Hitung` dan `Ringkasan_Label`) berbasis `ZipArchive` dan `XMLWriter` bawaan PHP.
   - **Sheet `TOPSIS_Hitung`** memuat seluruh alur perhitungan TOPSIS sebagai formula Excel yang saling terhubung plus `<v>` cached value presisi tinggi agar pembukaan di Excel maupun pembaca `data_only=True` langsung memperoleh angka identik dengan web:
     - Parameter kriteria (Kode, Nama, Sifat Konsep, Arah Hitung TOPSIS yang mengikuti Opsi 2 / format lama), Bobot input (sel kuning dapat diedit, Total memakai `SUM`), dan Bobot Ternormalisasi `w` (`IF(..., ..., ...)` dan `SUM`).
     - Matriks Keputusan `X` (sel kuning dapat diedit), baris `SumSq` (`SUMSQ`), dan baris `Pembagi` (`SQRT`).
     - Matriks Ternormalisasi `R` (`IF(..., 0, X / Pembagi)`).
     - Matriks Terbobot `Y` (`R * w`), Solusi Ideal `A+` dan `A-` (`IF(..., MAX(...), MIN(...))`).
     - Jarak `D+` & `D-` (`SQRT((c1-a1)^2+...)`), Nilai Preferensi `V` (`IF((Dplus+Dminus)=0,0,Dminus/(Dplus+Dminus))`), dan `Peringkat` (`RANK` + `COUNTIF` pemecah seri deterministik), dilengkapi `<calcPr fullCalcOnLoad="1"/>` agar perubahan bobot atau skor di Excel otomatis menghitung ulang seluruh rantai.
   - **Sheet `Ringkasan_Label`** memuat metadata sesi, daftar kriteria + opsi label, matriks skor berlabel (mis. `5 - Sangat Bermanfaat`), tabel peringkat yang tertaut langsung ke Sheet 1 via rumus `'TOPSIS_Hitung'!E...` & `'TOPSIS_Hitung'!F...`, serta catatan selisih tipis `< 0,05` bila ada.

2. **Export PDF Unduh Langsung (`app/Services/TopsisPdfExporter.php`, `resources/views/spk/exports/hasil-pdf.blade.php`):**
   - Menghasilkan berkas PDF siap cetak dengan orientasi adaptif (`portrait` untuk `<= 6` kriteria, `landscape` untuk `> 6` kriteria), font `DejaVu Sans`, dan `isRemoteEnabled=false`.
   - Memuat ringkasan sesi, kartu Rekomendasi Utama (`#1` + keunggulan & catatan perhatian), tabel kriteria & bobot, matriks skor berlabel, tabel urutan prioritas dengan nilai `D+`, `D-`, dan `V` tepat 4 desimal format Indonesia (`0,8189`, `0,7088`, `0,5876`, `0,4057`, `0,3174`), serta blok catatan selisih tipis (`< 0,05`) bila ada.
   - Tombol **Cetak Laporan** tetap dipertahankan di halaman `/hasil`.

3. **Alasan Pemilihan Pustaka (`dompdf/dompdf` & OOXML PHP Murni):**
   - **PDF:** Dipilih `dompdf/dompdf` (`^3.1`, terpasang `v3.1.6`) dibanding `PDFKit` karena berjalan penuh di dalam proses PHP yang sama tanpa memerlukan proses Node terpisah di server produksi, dan hanya mensyaratkan `ext-dom` + `ext-mbstring` (keduanya aktif di PHP `8.5.4` mesin ini tanpa perlu mengaktifkan `ext-gd`).
   - **Excel:** Dipilih generator OOXML PHP murni (`ZipArchive` + `XMLWriter`, keduanya aktif bawaan PHP) dibanding `phpoffice/phpspreadsheet` karena `phpoffice/phpspreadsheet` mewajibkan `ext-gd` yang belum aktif pada konfigurasi PHP lingkungan ini, sekaligus menjaga kendali penuh atas setiap `<f>` formula + `<v>` cached value.

4. **Rute, Controller, UI Unduhan, & Pembaruan `README.md`:**
   - Menambahkan rute terautentikasi dan terisolasi per akun pada `routes/web.php`: `sesi.hasil.exportExcel` (`GET /sesi/{sesi}/hasil/export-excel`) dan `sesi.hasil.exportPdf` (`GET /sesi/{sesi}/hasil/export-pdf`).
   - Menambahkan `SpkController::exportExcel()` dan `exportPdf()` lengkap dengan penjagaan sesi belum lengkap (redirect + `warning` flash untuk browser, atau `422 JSON` untuk `Accept: application/json`).
   - Menambahkan tombol `Export Excel` dan `Export PDF` di `resources/views/spk/hasil.blade.php` dengan atribut `data-export-download` dan `data-action-label`, terhubung ke handler `fetch` di `resources/js/app.js` agar memunculkan popup `processing -> success / error` saat pengunduhan.
   - Memperbarui `README.md` untuk mendokumentasikan fitur Export Excel berformula, Export PDF unduh langsung, popup notifikasi konsisten, serta alur 5 langkah mutakhir.

## 2. Hasil Audit Wording Opsi 2

- Pada Tahap 3 ditemukan dan diperbaiki satu sisa wording lama di `README.md` baris 238 (`"Makin besar makin buruk" / "Cost"`) menjadi **"Yang dicari beban terkecil (Cost)"** (bersama pasangan **"Yang dicari nilai terbesar (Benefit)"**), serta memperjelas deskripsi Langkah 2, 3, 4, dan 5 agar 100% searah Opsi 2.
- Hasil pemindaian ulang `"Makin besar makin buruk"` pada seluruh kode aplikasi, view Blade, dan `README.md`: **0 temuan**.

## 3. Hasil Pengujian & Verifikasi

- **Asset Build (`npm.cmd run build`):** berhasil (`app-BVtm93gM.css` 64.93 kB, `app-C2P7gwID.js` 13.97 kB).
- **Tes Otomatis (`php artisan test --without-tty`):** **49 passed, 1506 assertions** (termasuk 4 tes baru di `tests/Feature/SpkExportTest.php`, cakupan otomatis rute export baru di `DataIsolationTest` untuk penolakan 404 lintas akun, `DesignSystemComplianceTest`, `SpkUnifiedFlowTest`, dan `WorkbookSeederParityTest`).
  - *Catatan debugging saat membangun tes:* pada eksekusi awal `SpkExportTest`, tes baru sempat gagal sebelum kode final lulus karena pemanggilan `FormatIndonesia::tanggalWaktu()` yang belum ada pada `FormatIndonesia` (diganti menjadi `now()->format('d/m/Y H:i')`) serta kekeliruan nama kolom test fixture (`sesi_id` -> `sesi_keputusan_id`, penambahan `tipe_input`, dan `pedoman_skor` pada test format lama). Setelah diperbaiki, seluruh 49 tes lulus bersih tanpa relaksasi assertion.
- **Verifikasi Excel Nyata dengan Python `openpyxl`:**
  - `data_only=False`: terverifikasi 2 sheet (`TOPSIS_Hitung` dengan **97** rumus `SUM`, `SUMSQ`, `SQRT`, `IF`, `MAX`, `MIN`, `RANK`, `COUNTIF`, dan `Ringkasan_Label` dengan **10** rumus tertaut `'TOPSIS_Hitung'!`).
  - `data_only=True`: nilai `D+`, `D-`, `V`, dan peringkat pada Sheet 1 dan Sheet 2 identik dengan web: `A1` (`0,8189`, `#1`), `A2` (`0,7088`, `#2`), `A3` (`0,5876`, `#3`), `A5` (`0,4057`, `#4`), `A4` (`0,3174`, `#5`).
- **Audit Playwright + `@axe-core/playwright` (`375px`, `768px`, `1280px`):**
  - Halaman `/sesi/1/hasil` dan `/sesi/1/hasil?tab=analisis`: **0 pelanggaran WCAG AA**, **0 overflow horizontal**, **0 kegagalan affordance**, **0 target < 44px**.
  - Klik **Export Excel** dan **Export PDF** pada `375px` dan `1280px`: respons HTTP `200` dengan tipe MIME yang benar (`application/vnd.openxmlformats-officedocument.spreadsheetml.sheet` dan `application/pdf`), serta popup `#spk-action-popup` terverifikasi berubah menjadi `success`.
- **Pemindai dash (`scan_dashes.py`):** **0 temuan** pada seluruh berkas Tahap 3, `README.md`, dan laporan ini.
- **Cek git track (`git ls-files | Select-String -Pattern "\.env$|sqlite"`):** kosong.

## 4. Berkas Tahap 3

- Ditambah: `app/Services/TopsisExcelExporter.php`, `app/Services/TopsisPdfExporter.php`, `resources/views/spk/exports/hasil-pdf.blade.php`, `tests/Feature/SpkExportTest.php`, `docs/Gemini/answer/v3-task_023.md`.
- Diubah: `composer.json`, `composer.lock`, `routes/web.php`, `app/Http/Controllers/SpkController.php`, `resources/views/spk/hasil.blade.php`, `resources/js/app.js`, `README.md`.

## 5. Pertanyaan Terbuka Tersisa

1. Perlu tidaknya perintah Artisan pemeliharaan untuk menghapus akun atau memangkas (`prune`) akun tidak aktif setelah jangka waktu tertentu.
2. Batas maksimum jumlah alternatif dan jumlah kriteria per sesi (bila diperlukan selain minimal 2).
