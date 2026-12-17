# Laporan Perbaikan Tahap 1: Penjelasan Format Lama, Konsistensi Wording Opsi 2, Form Kriteria, Normalisasi Bobot, & Lanjut Skor

Tanggal: 17 Desember 2026
Status: Selesai

## 1. Ringkasan Perubahan Tahap 1

1. **Perbaikan Bug Penjelasan Sesi Format Lama & Anti-Duplikasi Kriteria (`app/Services/SpkSessionAssembler.php`, `app/Domain/Decision/SkalaLabelHelper.php`):**
   - Menambahkan parameter `$arahLamaCostTerbalik` pada `SkalaLabelHelper::opsiUntukKriteria()` sehingga ketika sesi pra-revisi (`isFormatLama()`) tidak memiliki teks label eksplisit untuk skor cost lama (misalnya skor `1` = `Sangat Murah`), fallback label tidak jatuh ke skala Opsi 2 terbalik (`Sangat Mahal`).
   - Memperbarui `SpkSessionAssembler::bangunPenjelasanSederhana()` dan `bangunTagAlasanAlternatif()` agar memperhitungkan `$isFormatLama`: pada kriteria `cost` format lama, rasio kebaikan dibalik menjadi `(maxOpsi + 1 - nilai) / maxOpsi`, serta **kriteria yang dipilih sebagai Keunggulan utama dikecualikan dari daftar kandidat Catatan/Kekurangan**, sehingga Keunggulan dan Catatan tidak pernah menunjuk kriteria yang sama.

2. **Hasil Audit Wording Arah Opsi 2 di Seluruh Aplikasi (Butir 3):**
   - Memeriksa seluruh view Blade, komponen, helper skala, dan layanan domain terhadap frasa `"Makin besar"`, `"Makin tinggi"`, `"Makin mahal"`, `"Makin lama"`, `"skor 5"`, `"skor 1"`, dan `"Tidak"`.
   - **Temuan yang ditemukan dan diperbaiki agar 100% searah Opsi 2:**
     - `resources/views/spk/kriteria.blade.php`: frasa lama `"Makin besar makin buruk"` pada radio Cost, dropdown edit inline Cost, subjudul baris daftar Cost, dan popup informasi Kriteria diganti menjadi **"Yang dicari beban terkecil (Cost)"** (pasangan **"Yang dicari nilai terbesar (Benefit)"**) dengan penjelasan tegas bahwa pada semua kriteria skor tertinggi (5 atau 3) berarti kondisi paling baik (paling ringan/murah/cepat/aman) dan skor 1 paling berat/buruk.
     - `resources/views/spk/bobot.blade.php`: keterangan sifat baris kriteria diganti ke **"Yang dicari nilai terbesar (Benefit)"** / **"Yang dicari beban terkecil (Cost)"**.
     - `resources/views/spk/pengaturan-rentang.blade.php`: subjudul kartu Biaya (`"Makin mahal biaya makin rendah skornya"`) dan Waktu (`"Makin lama durasi makin rendah skornya"`) diganti menjadi **"Yang dicari beban terkecil (Cost): biaya paling murah / waktu paling cepat mendapat skor tertinggi (5 atau 3), paling mahal / lama skor 1."**
     - `resources/views/welcome.blade.php`: menyelaraskan daftar arah skor di halaman Panduan ke istilah **"Yang dicari nilai terbesar (Benefit)"** dan **"Yang dicari beban terkecil (Cost)"**.
     - `app/Domain/Decision/SkalaLabelHelper.php`: memperbarui komentar docblock kelas serta field `keterangan` pada preset `benefit_umum`, `biaya`, `waktu`, `risiko`, dan `cost_umum` agar tidak lagi memakai frasa `"Makin besar makin buruk"`.
   - Hasil verifikasi ulang dengan `Select-String` untuk frasa `"Makin besar makin buruk"` di seluruh `app/` dan `resources/views/`: **0 temuan**.

3. **Perapian Form Kriteria & Pembeda Chip vs Pola Label (Butir 4 & 5, `resources/views/spk/kriteria.blade.php`):**
   - Menghapus penomoran bercabang `1.`, `2.`, `3a.`, `3b.` menjadi judul biasa (`Nama Kriteria`, `Jumlah Opsi Penilaian`, `Sifat Kriteria`, `Pola Label Awal`).
   - Memperjelas perbedaan antara blok **Tambah cepat kriteria siap pakai** ("Satu klik langsung menambahkan kriteria ke daftar di bawah, lengkap dengan sifat dan label standarnya") dan **Tambah kriteria sendiri** ("Gunakan formulir ini untuk kriteria baru di luar pilihan cepat; pilih pola label awal lalu ubah teks tiap skor jika diperlukan").

4. **Normalisasi Bobot Otomatis dari Nilai Tampil di Backend (`app/Http/Controllers/SpkController.php`, `bobot.blade.php`, `resources/js/app.js`):**
   - Memindahkan tombol `Normalisasi Otomatis ke 100` ke dalam form utama `PUT /sesi/{sesi}/bobot` dengan `name="aksi" value="normalisasi"`.
   - Memperbaiki handler `data-loading-form` di `resources/js/app.js` agar menyalin `name` dan `value` dari `event.submitter` ke hidden input sebelum tombol submit didisable selama pengiriman form.
   - `SpkController::updateBobot()` dan `normalisasiBobot()` membagi helper validasi dan normalisasi bersama sehingga tombol normalisasi menghitung dan menyimpan bobot total `100` langsung dari nilai isian yang sedang tampil di form tanpa langkah simpan perantara.

5. **Tombol `Lanjut: Hasil` di Halaman Skor Auto-Simpan (`skor.blade.php`, `SpkController::updateSkor`):**
   - Menambahkan `id="form-input-skor"` pada form matriks skor serta menjaga tombol `Simpan Skor` (`aksi=simpan`) untuk menyimpan tanpa pindah halaman.
   - Mengubah tombol `Lanjut: Hasil` menjadi tombol submit terhubung `form="form-input-skor"` (`aksi=lanjut`) yang aktif sejak minimal 2 alternatif dan 2 kriteria tersedia; saat ditekan langsung menyimpan skor ke DB dulu baru mengarahkan ke `/sesi/{sesi}/hasil` (atau kembali ke `/skor` dengan warning bila masih ada sel kosong).

## 2. Hasil Pengujian & Verifikasi

- `npm.cmd run build`: berhasil (`875ms`).
- `php artisan test --without-tty`: **45 passed, 1457 assertions** (mencakup 3 tes baru pada `SpkUnifiedFlowTest`: perbaikan sesi format lama anti-duplikasi & anti-label-terbalik, normalisasi bobot dari nilai tampil tanpa simpan perantara, dan `Lanjut: Hasil` auto-simpan).
- Pemindai dash (`scan_dashes.py` seluruh berkas Tahap 1): **0 temuan**.
- Audit Playwright + `@axe-core/playwright` (`375px`, `768px`, `1280px`) pada `/selamat-datang`, `/sesi/1/kriteria`, `/sesi/1/bobot`, `/sesi/1/skor`, `/sesi/1/pengaturan-rentang`, `/sesi/1/hasil` (18 run) plus uji interaktif Chrome normalisasi bobot langsung dan `Lanjut: Hasil`: **0 pelanggaran WCAG AA, 0 affordance gagal, 0 target di bawah 44 px, dan 0 overflow**.

## 3. Pertanyaan Terbuka Tersisa

1. Perlu tidaknya perintah Artisan pemeliharaan untuk menghapus akun atau memangkas (`prune`) akun tidak aktif setelah jangka waktu tertentu.
2. Batas maksimum jumlah alternatif dan jumlah kriteria per sesi (bila diperlukan selain minimal 2).
