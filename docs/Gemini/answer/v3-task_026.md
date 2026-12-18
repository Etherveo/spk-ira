# Laporan Pembalikan Arah ke Opsi 1 Tahap 2: Audit Wording Seluruh View, Pengaturan Rentang, Panduan, & README

Tanggal: 18 Desember 2026
Status: Selesai

## 1. Ringkasan Perubahan Tahap 2

1. **Penyelarasan Wording Jujur Opsi 1 di Seluruh View & JS (`kriteria.blade.php`, `bobot.blade.php`, `skor.blade.php`, `pengaturan-rentang.blade.php`, `welcome.blade.php`, `hasil.blade.php`, `dashboard.blade.php`, `app.js`):**
   - **Kriteria (`kriteria.blade.php`) & Bobot (`bobot.blade.php`):** mengganti pilihan sifat dan deskripsi dari wording lama menjadi **"Makin besar makin baik (Benefit)"** (*Skor 5 atau 3 paling baik, skor 1 paling buruk*) dan **"Makin besar makin buruk (Cost)"** (*Skor 5 atau 3 paling buruk, skor 1 paling baik*). Memperbarui popup `#info-langkah-kriteria` agar jujur menjelaskan arah Opsi 1 serta mempertahankan penjelasan makna kriteria Risiko terhadap sistem berjalan.
   - **Skor (`skor.blade.php`):** memperbarui kalimat bantu dan popup `#info-langkah-skor` agar membedakan tegas arah skor Benefit (`5 terbaik`) vs Cost (`5 terburuk`, `1 terbaik`).
   - **Pengaturan Rentang (`pengaturan-rentang.blade.php`):** menyelaraskan subjudul kartu Biaya dan Waktu serta label batas input agar sesuai urutan skor Opsi 1 (`1 Sangat Murah` .. `5 Sangat Mahal`, `1 Sangat Cepat` .. `5 Sangat Lama`).
   - **Panduan (`welcome.blade.php`):** mengganti kartu *"Arah Penilaian Skor (Semua Kriteria Searah)"* menjadi *"Arah Penilaian Skor (Benefit vs Cost)"* yang menjelaskan aturan Opsi 1.
   - **Hasil & Analisis (`hasil.blade.php`):**
     - Memperbarui penjelasan **Tahap hitung 3** (`Matriks Terbobot Y & Solusi Ideal A+, A-`) menjadi Benefit (`A+` nilai terbesar, `A-` terkecil) dan Cost (`A+` nilai terkecil, `A-` terbesar), dengan cabang keterangan aman bila sesi berstatus arsip lama Opsi 2, serta menampilkan sifat `Benefit`/`Cost` pada header kolom tabel `Y`.
     - Memperbarui popup `#info-analisis-saw` untuk menjelaskan normalisasi Benefit (`nilai / max`) dan Cost (`min / nilai`) pada pembanding SAW.
   - **Dashboard (`dashboard.blade.php`):** memperbarui pesan peringatan `Format lama` untuk menjelaskan bahwa perhitungan sesi lama tetap dijaga aman agar tidak terbalik ganda.
   - **Tes (`SpkUnifiedFlowTest.php`):** memperbarui assertion halaman `/kriteria` untuk memverifikasi teks `"Makin besar makin baik (Benefit)"` dan `"Makin besar makin buruk (Cost)"` sekaligus menolak frasa lama.

2. **Pembaruan Menyeluruh `README.md`:**
   - Memperbarui seluruh nilai acuan Contoh Ira (`A1=0,8196`, `A2=0,7101`, `A3=0,5870`, `A5=0,4063`, `A4=0,3161`), matriks `X` (`A1 [4,4,2,2,3]` .. `A5 [3,2,3,3,3]`), tabel skala 5 kriteria Biaya/Waktu/Risiko Opsi 1 beserta rentang terbalik, panduan verifikasi Excel (`A+ = MAX` Benefit, `A+ = MIN` Cost, SAW `min/x`), dan catatan keamanan arsip sesi lama Opsi 2.

## 2. Cara Menangani Sesi Lama (Ringkasan Non-Destruktif)

- Sesi pengguna yang dibuat di periode Opsi 2 (kriteria Cost tanpa `_arah = opsi_1` dengan label positif di skor tertinggi seperti `5 = Sangat Murah` atau negatif di skor `1`) dideteksi secara otomatis oleh `SesiKeputusan::isFormatLamaOpsi2()`.
- Skor tersimpan pengguna di basis data tidak dimodifikasi secara destruktif; sesi lama ditandai `Format lama`, mempertahankan arah rentang/label aslinya (`$arahOpsi2Lama = true`), dan menjaga arah hitung `'benefit'` khusus sesi arsip tersebut agar skor lamanya tidak salah hitung diam-diam.

## 3. Hasil Pengujian & Verifikasi

- **Audit sisa wording Opsi 2 (`Select-String` di `app/`, `resources/`, `tests/`, `README.md`):** 0 temuan tersisa di kode produksi, view Blade, JS, maupun `README.md` (hanya tersisa 2 baris `assertDontSee` penjaga di `SpkUnifiedFlowTest.php`).
- **Asset Build (`npm.cmd run build`):** berhasil (`app-BVtm93gM.css` 64.93 kB, `app-CX5kXZ8o.js` 14.94 kB).
- **Tes Otomatis (`php artisan test --without-tty`):** **51 passed, 1572 assertions** (0 gagal; mencakup `DesignSystemComplianceTest`, `DataIsolationTest`, `SkalaLabelHelperTest`, `ContohIraTopsisTest`, `SpkExportTest`, `SpkAnalisisLanjutanTest`, `SpkUnifiedFlowTest`, dan `Tahap1FondasiTest`).
- **Audit Playwright + `@axe-core/playwright` (`375px`, `768px`, `1280px`):**
  - Seluruh **24** kombinasi halaman x viewport (`/dashboard`, `/selamat-datang`, `/sesi/1/kriteria`, `/bobot`, `/skor`, `/pengaturan-rentang`, `/hasil`, `/hasil?tab=analisis`): **0 pelanggaran WCAG AA**, **0 overflow horizontal**, **0 kegagalan affordance**, **0 target < 44px**.
  - Terverifikasi teks Benefit/Cost Opsi 1 tampil di `/selamat-datang`, `/kriteria`, `/pengaturan-rentang` (`5 Sangat Mahal: > Rp 8.000.000`, `1 Sangat Murah: <= Rp 2.000.000`, `5 Sangat Lama: > 4 minggu`, `1 Sangat Cepat: <= 1 minggu`), `/skor` (`5 · Sangat Berisiko` s.d. `1 · Sangat Aman`), serta `/hasil` menampilkan `0,8196`, `0,7101`, `0,5870`, `0,4063`, `0,3161` tanpa `0,8189`.
- **Pemindai dash (`scan_dashes.py`):** **0 temuan**.
- **Cek git track (`git ls-files | Select-String -Pattern "\.env$|sqlite"`):** kosong.

## 4. Berkas Tahap 2

- Diubah: `resources/views/spk/kriteria.blade.php`, `resources/views/spk/bobot.blade.php`, `resources/views/spk/skor.blade.php`, `resources/views/spk/pengaturan-rentang.blade.php`, `resources/views/spk/hasil.blade.php`, `resources/views/welcome.blade.php`, `resources/views/dashboard.blade.php`, `resources/js/app.js`, `tests/Feature/SpkUnifiedFlowTest.php`, `README.md`.
- Ditambah: `docs/Gemini/answer/v3-task_026.md`.

## 5. Pertanyaan Terbuka Tersisa

1. Perlu tidaknya perintah Artisan pemeliharaan untuk menghapus akun atau memangkas (`prune`) akun tidak aktif setelah jangka waktu tertentu.
2. Batas maksimum jumlah alternatif dan jumlah kriteria per sesi (bila diperlukan selain minimal 2).
