# Laporan Perbaikan Lanjutan Paket 2: Popup Success Otomatis, Tombol Batal, Label Risiko, & Penjelasan Analisis Awam

Tanggal: 18 Desember 2026
Status: Selesai

## 1. Ringkasan Perubahan (5 Butir Perbaikan)

1. **Popup `success` Hilang Otomatis Setelah 1,1 Detik Tanpa Tombol Tutup (Butir 1, `feedback-popup.blade.php`, `resources/js/app.js`):**
   - Pada `feedback-popup.blade.php` dan `resources/js/app.js`, popup berstatus `success` (baik dari redirect flash `session('status')` maupun panggilan dinamis `showSpkActionPopup('success', ...)`) kini memakai `role="status"`, `aria-live="polite"`, `aria-modal="false"`, menyembunyikan tombol silang kanan atas (`[data-popup-close-top]`) dan tombol `Tutup` bawah (`[data-popup-footer]`), lalu menutup otomatis setelah `1100 ms`.
   - Popup berstatus `warning` (`role="dialog"`) dan `error` (`role="alertdialog"`) tetap menampilkan tombol `Tutup` dan bertahan sampai ditutup oleh pengguna; `processing` tetap berubah menjadi `success`, `warning`, atau `error`.

2. **Tombol `Ubah` Berubah Menjadi `Batal` Saat Panel Edit Terbuka (Butir 2, `disclosure.blade.php`, `resources/js/app.js`):**
   - Menambahkan dukungan label terbuka `openButtonLabel` pada `x-disclosure` (bawaan otomatis menjadi `"Batal"` ketika `$buttonLabel === 'Ubah'`, atau `"Tutup"` untuk panel detail lain) melalui atribut `data-label-closed` dan `data-label-open`.
   - Saat pengguna menekan tombol `Ubah` untuk membuka form edit (di daftar alternatif, daftar kriteria, dan panel buka tutup sejenis), label tombol otomatis berganti menjadi `Batal`. Saat `Batal` ditekan, panel tertutup, teks kembali menjadi `Ubah`, dan isian form yang belum disimpan di-reset (`form.reset()`).

3. **Pembaruan Label Template Risiko & Seeder Contoh Ira (Butir 3, `SkalaLabelHelper.php`, `ProvisionSimulasiSession.php`, `README.md`):**
   - Memperbarui skala label preset `risiko` pada `SkalaLabelHelper`:
     - Skala 5 opsi: skor `3` diubah dari `"Cukup Aman"` menjadi `"Kurang Aman"`, dan skor `2` diubah dari `"Berisiko"` menjadi `"Cukup Berisiko"` (lengkap: `5 Sangat Aman`, `4 Aman`, `3 Kurang Aman`, `2 Cukup Berisiko`, `1 Sangat Berisiko`).
     - Skala 3 opsi: skor `2` diubah dari `"Cukup Aman"` menjadi `"Kurang Aman"`, dan skor `1` diselaraskan dari `"Berisiko"` menjadi `"Sangat Berisiko"`.
   - Menjalankan ulang `php artisan db:seed --class=WorkbookSimulasiSeeder --force` sehingga contoh Ira Stationery langsung memakai label Risiko terbaru tanpa mengubah angka skor (`V` tetap identik: `A1=0,8189`, `A2=0,7088`, `A3=0,5876`, `A5=0,4057`, `A4=0,3174`).
   - Memperbarui assertion pada `tests/Unit/SkalaLabelHelperTest.php` dan `tests/Unit/ContohIraTopsisTest.php`, serta memperbarui tabel kriteria di `README.md`.

4. **Ikon Info & Penjelasan Bahasa Awam di 3 Subbagian Analisis (Butir 4, `resources/views/spk/hasil.blade.php`):**
   - **1. Uji Perubahan Bobot (Sensitivitas OAT):** menambahkan ikon info `#info-analisis-oat` dengan **analogi timbangan** dan **contoh angka bobot dari sesi pengguna sendiri** (menggeser bobot kriteria pertama `-50%` hingga `+50%`), menjelaskan kategori keputusan **kokoh** (pemenang bertahan walau bobot digeser sampai separuh), **sensitif** (geseran kecil langsung mengganti pemenang `#1`), dan **tidak bergerak** (hasil kaku meski bobot diubah), disertai ringkasan kesimpulan bahasa awam yang langsung tampil di atas tabel.
   - **2. Pembanding Metode Lain (SAW):** menambahkan ikon info `#info-analisis-saw` dengan penjelasan bahasa awam (ibarat rapor rata-rata berbobot sederhana dan alasan mengapa TOPSIS lebih tegas menghukum skor sangat rendah) serta ringkasan kesepakatan pemenang `#1`.
   - **3. Uji Rank Reversal (Hapus Satu Alternatif):** menambahkan ikon info `#info-analisis-rr` dan ringkasan awam yang menegaskan bahwa penghapusan dilakukan satu per satu lalu dihitung ulang, **status Tetap berarti urutan peringkat hasil di antara alternatif tersisa tidak saling bertukar posisi (bukan urutan daftar alternatif yang diketik)**, dan perubahan peringkat pada rank reversal adalah sifat matematis wajar TOPSIS.

5. **Peringkasan & Lipatan Tabel Simulasi Sensitivitas (Butir 5, `resources/views/spk/hasil.blade.php`):**
   - Menambahkan keterangan tegas bahwa tabel adalah **skenario geseran bobot yang dihitung ulang otomatis dari bobot saat ini, bukan riwayat atau log perubahan pengguna**.
   - Tabel utama kini hanya menyorot skenario yang mengubah urutan peringkat atau mengganti pemenang `#1` (`2` baris pada contoh Ira), sementara `28` skenario lainnya yang urutannya tetap dilipat rapi di dalam komponen `<x-collapsible>` dengan label `Lihat rincian 28 skenario lainnya (urutan peringkat tetap)` yang tertutup secara default.

## 2. Hasil Pengujian & Verifikasi

- **Seeder & Asset Build:**
  - `php artisan db:seed --class=WorkbookSimulasiSeeder --force`: berhasil (`250 ms`).
  - `npm.cmd run build`: berhasil (`app-BVtm93gM.css` 64.93 kB, `app-CX5kXZ8o.js` 14.94 kB).
- **Tes Otomatis (`php artisan test --without-tty`):** **50 passed, 1532 assertions** (termasuk assertion label Risiko baru pada `SkalaLabelHelperTest` & `ContohIraTopsisTest` dengan `V` contoh Ira tetap persis sama, assertion tab Analisis pada `SpkAnalisisLanjutanTest`, tes baru popup `success`/`warning` & tombol `Ubah`/`Batal` pada `SpkUnifiedFlowTest`, `DesignSystemComplianceTest`, `DataIsolationTest`, dan `SpkExportTest`).
- **Audit Playwright + `@axe-core/playwright` (`375px`, `768px`, `1280px`):**
  - Seluruh **21** kombinasi halaman x viewport (`/dashboard`, `/sesi/1/alternatif`, `/kriteria`, `/bobot`, `/skor`, `/hasil`, `/hasil?tab=analisis`): **0 pelanggaran WCAG AA**, **0 overflow horizontal**, **0 kegagalan affordance**, **0 target < 44px**.
  - Pada `/sesi/1/skor`: label `Kurang Aman` dan `Cukup Berisiko` tampil; sesudah klik `Simpan Skor`, popup `success` muncul tanpa tombol silang/Tutup (`display: none`) lalu hilang otomatis setelah ~1,45 detik, sedangkan popup `warning` tetap tampil dengan tombol `Tutup`.
  - Pada `/sesi/1/alternatif` & `/sesi/1/kriteria`: tombol `Ubah` berubah menjadi `Batal` saat dibuka dan mereset ketikan tanpa menyimpan saat `Batal` ditekan.
  - Pada `/sesi/1/hasil?tab=analisis`: 3 ikon info SVG terbuka normal, keterangan anti-log tampil, tabel OAT utama hanya menyorot skenario berubah, dan `<details>` lipatan 28 skenario lainnya tertutup secara default lalu terbuka dengan **0 pelanggaran axe** saat diklik.
- **Pemindai dash (`scan_dashes.py`):** **0 temuan** di seluruh berkas diubah dan laporan ini.
- **Cek git track (`git ls-files | Select-String -Pattern "\.env$|sqlite"`):** kosong.

## 3. Berkas yang Diubah / Ditambah

- Diubah: `app/Domain/Decision/SkalaLabelHelper.php`, `app/Services/ProvisionSimulasiSession.php`, `resources/js/app.js`, `resources/views/components/disclosure.blade.php`, `resources/views/components/feedback-popup.blade.php`, `resources/views/spk/hasil.blade.php`, `tests/Unit/SkalaLabelHelperTest.php`, `tests/Unit/ContohIraTopsisTest.php`, `tests/Feature/SpkAnalisisLanjutanTest.php`, `tests/Feature/SpkUnifiedFlowTest.php`, `README.md`.
- Ditambah: `docs/Gemini/answer/v3-task_024.md`.

## 4. Pertanyaan Terbuka Tersisa

1. Perlu tidaknya perintah Artisan pemeliharaan untuk menghapus akun atau memangkas (`prune`) akun tidak aktif setelah jangka waktu tertentu.
2. Batas maksimum jumlah alternatif dan jumlah kriteria per sesi (bila diperlukan selain minimal 2).
