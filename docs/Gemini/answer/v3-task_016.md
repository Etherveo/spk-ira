# Laporan Tahap 0: Rencana Revisi Lanjutan Arah Label Opsi 2, Contoh Ira Baru, dan Perapian UI

Tanggal: 17 Desember 2026
Status: Selesai (dokumen rencana)

## 1. Ringkasan Tujuan Paket Revisi

Paket revisi ini menyatukan arahan dosen, hasil uji langsung pemilik proyek, serta perbaikan tampilan dan alur interaksi aplikasi SPK TOPSIS pada empat kelompok utama:

1. **Arah Label Opsi 2 & Makna Risiko Baru (Mengikat):**
   - Baik kriteria bertipe Benefit ("Makin besar makin baik") maupun Cost ("Makin besar makin buruk") menggunakan skala skor seragam: skor tertinggi (`5` untuk 5 opsi, `3` untuk 3 opsi) bermakna paling baik/menguntungkan, dan skor terendah (`1`) bermakna paling buruk/memberatkan.
   - Label dropdown singkat memakai predikat yang bermakna positif/gradual, tanpa kata `"Tidak"` pada opsi terbawah (misalnya `"Kurang Bermanfaat"`, `"Kurang Mendesak"`, bukan `"Tidak Bermanfaat"`).
   - Makna kriteria **Risiko** diganti dari kesulitan pengerjaan menjadi **risiko terhadap sistem yang sedang berjalan bila fitur diterapkan** (potensi sistem down, transaksi terganggu, data rusak atau hilang, serta sulit dibatalkan), dengan opsi 5 `"Sangat Aman"` sampai 1 `"Sangat Berisiko"` beserta deskripsi basis singkat pada popup bantuan.
   - Batas akun ditetapkan menjadi **10 pendaftar di luar akun direktur hasil seed**. Kebijakan kata sandi minimal 8 karakter kombinasi huruf dan angka serta retensi log audit 30 hari berstatus final.

2. **Form Kriteria, Pengaturan Rentang per Sesi, & Input Skor:**
   - Form kriteria disederhanakan menjadi 3 keputusan: nama kriteria, dua pilihan tipe berdampingan awam (`Makin besar makin baik` dengan keterangan `Benefit` vs `Makin besar makin buruk` dengan keterangan `Cost`), dan pemilihan jumlah opsi (`5` atau `3` opsi) beserta preset berlabel pendek dan edit label langsung di tempat plus pratinjau skala satu baris Opsi 2. Kolom `satuan` dan `keterangan` kriteria dihapus dari form kriteria.
   - Tersedia 5 chip saran cepat (`Manfaat`, `Urgensi`, `Biaya`, `Waktu`, `Risiko`) yang menambahkan kriteria lengkap hanya dengan satu klik dan otomatis nonaktif untuk kriteria yang sudah ada.
   - Pengaturan rentang numerik Biaya dan Waktu dipindah ke halaman preferensi tersendiri per sesi (`/sesi/{sesi}/pengaturan-rentang`) di luar alur 5 langkah TOPSIS. Kolom `Basis Angka` opsional per sel dan tombol `Terapkan Saran` dihapus dari halaman Skor.
   - Halaman Skor tidak menampilkan badge `Benefit`/`Cost`, hanya dropdown label singkat disertai rentang aktif sesi untuk Biaya/Waktu.

3. **Kerangka Netral Modular, Navigasi Ramping, & Interaksi Daftar:**
   - Identitas aplikasi menjadi netral modular (`SPK Prioritas TOPSIS`) dengan ikon favicon yang sudah ada; penyebutan Ira Stationery dipertahankan khusus untuk studi kasus contoh.
   - Navbar dirampingkan menjadi: favicon + nama produk, menu `Sesi`, menu `Panduan`, nama pengguna, dan `Keluar`. Menu langkah (`Alternatif` sampai `Analisis`) dihapus dari navbar. Penamaan `Dashboard` diganti `Sesi` di seluruh aplikasi.
   - Stepper 5 langkah (`Alternatif`, `Kriteria`, `Bobot`, `Skor`, `Hasil`) menjadi navigasi utama di dalam sesi dengan lingkaran bernomor 3 keadaan (selesai bercentang, aktif, belum) tanpa badge `Selesai`/`Belum Lengkap`, dan versi ringkas `Langkah x dari 5` pada mobile.
   - Kotak info panjang diubah menjadi satu kalimat bantuan dan popup `(i)`. Warna kuning hanya dipakai untuk peringatan nyata dan penanda `Format lama` bagi sesi pra-revisi. Jargon implementasi (`SQLite`, `terisolasi per akun`, `5 langkah murni TOPSIS`) dihapus.
   - Daftar sesi, alternatif, dan kriteria memiliki scroll independen di section masing-masing, baris ringkas yang bisa collapse/expand, menu titik tiga `...`, aksi hapus tanpa warna merah solid dengan konfirmasi, serta **preservasi posisi scroll dan fokus sesudah simpan** tanpa reload melompat ke atas. Keterangan alternatif diedit melalui popup modal khusus pada halaman Alternatif dan tidak tampil di halaman lain.

4. **Halaman Hasil & Tab Analisis:**
   - Judul halaman hasil menampilkan nama sesi apa adanya dengan tag kecil `Contoh` bila sesi simulasi.
   - Paling atas menampilkan **Kartu Keputusan** (peringkat 1, skor 2 desimal, 1 keunggulan, 1 kekurangan, serta peringatan eksplisit apabila selisih ke peringkat 2 di bawah `0,05` lengkap dengan tautan `Coba ubah bobot`).
   - Bobot ditampilkan sebagai chip ringkas dengan tautan `Ubah` ke halaman Bobot.
   - Tabel/kartu utama menampilkan peringkat, nama alternatif (+ kode kecil + 1-2 tag alasan dari label predikat Opsi 2), bar skala absolut `0` sampai `1`, dan skor prioritas 2 desimal. `D+` dan `D-` beserta angka 4 desimal dipindah ke bagian rincian perhitungan tertutup (`Lihat cara menghitung`) dengan nama `Tahap hitung 1..4`, header nama kriteria/alternatif, kolom pertama menempel di mobile, dan popup `(i)` penjelasan awam `D+`, `D-`, serta `V`.
   - Analisis lanjutan (`Sensitivitas`, `Pembanding SAW`, `Rank Reversal`) dipindah menjadi tab `Analisis` di dalam halaman Hasil. Aksi utama adalah `Cetak Laporan`.

---

## 2. Penjelasan Matematis Opsi 2 (Anti Pembalikan Cost Ganda)

Pada TOPSIS klasik, jika pengguna memberi nilai biaya kecil = skor kecil (misalnya murah = 1, mahal = 5), formula TOPSIS membalik atribut `cost` menjadi `A+ = min(Y)` dan `A- = max(Y)`.

Dengan diterapkannya **Opsi 2**, pengguna sudah menilai **semua kriteria searah secara kualitas**:
- Pada **Manfaat** (Benefit): skor 5 = Sangat Bermanfaat, skor 1 = Kurang Bermanfaat.
- Pada **Biaya** (Cost secara makna): skor 5 = Sangat Murah, skor 1 = Sangat Mahal.
- Pada **Waktu** (Cost secara makna): skor 5 = Sangat Cepat, skor 1 = Sangat Lama.
- Pada **Risiko** (Cost secara makna): skor 5 = Sangat Aman, skor 1 = Sangat Berisiko.

Karena matriks input $X_{ij}$ pada kolom Cost sudah merepresentasikan skor kebaikan (skor lebih besar lebih diinginkan), apabila mesin hitung memperlakukannya lagi sebagai `cost` ($A^+ = \min Y$), maka kriteria Cost akan terbalik dua kali (yang sangat mahal justru menjadi ideal terbaik!).

**Solusi arsitektural di aplikasi ini:**
- `TopsisEngine::hitung()` tetap dipertahankan sebagai engine TOPSIS generik standar (`benefit` memakai `max` untuk $A^+$, `cost` memakai `min` untuk $A^+$).
- Pada `SpkSessionAssembler`, atribut yang tersimpan di basis data tetap mencatat makna konsep (`benefit` atau `cost` agar pilihan tipe user dan preferensi rentang Biaya/Waktu tetap tepat), sementara parameter `kriteria_hitung` yang dikirim ke `TopsisEngine`, `SensitivityAnalyzer`, `RankReversalAnalyzer`, dan `SawComparator` seluruhnya menggunakan arah hitung `'benefit'`.
- Dengan cara ini, matriks $X$ yang diekspor ke Excel dan dihitung dengan formula TOPSIS standar ($A^+ = \max Y_j$, $A^- = \min Y_j$) maupun SAW ($r_{ij} = x_{ij} / \max x_j$) menghasilkan angka **identik sampai tingkat presisi mesin ($< 10^{-9}$)**.

---

## 3. Matriks Contoh Ira Stationery Baru & Hasil TOPSIS Acuan

### 3.1 Label Preset Opsi 2 (5 Opsi dan 3 Opsi)

- **Manfaat** (Benefit, `manfaat`):
  - 5 opsi: 5 Sangat Bermanfaat, 4 Bermanfaat, 3 Cukup Bermanfaat, 2 Sedikit Bermanfaat, 1 Kurang Bermanfaat
  - 3 opsi: 3 Sangat Bermanfaat, 2 Cukup Bermanfaat, 1 Kurang Bermanfaat
- **Urgensi** (Benefit, `urgensi`):
  - 5 opsi: 5 Sangat Mendesak, 4 Mendesak, 3 Cukup Mendesak, 2 Sedikit Mendesak, 1 Kurang Mendesak
  - 3 opsi: 3 Sangat Mendesak, 2 Cukup Mendesak, 1 Kurang Mendesak
- **Umum (Baik)** (Benefit, `benefit_umum`):
  - 5 opsi: 5 Sangat Baik, 4 Baik, 3 Cukup, 2 Kurang, 1 Sangat Kurang
  - 3 opsi: 3 Baik, 2 Cukup, 1 Kurang
- **Biaya** (Cost, `biaya`, rentang default sesi):
  - 5 opsi: 5 Sangat Murah (`<= Rp 2.000.000`), 4 Murah (`> Rp 2.000.000 - Rp 4.000.000`), 3 Sedang (`> Rp 4.000.000 - Rp 6.000.000`), 2 Mahal (`> Rp 6.000.000 - Rp 8.000.000`), 1 Sangat Mahal (`> Rp 8.000.000`)
  - 3 opsi: 3 Murah (`<= Rp 3.000.000`), 2 Sedang (`> Rp 3.000.000 - Rp 6.000.000`), 1 Mahal (`> Rp 6.000.000`)
- **Waktu** (Cost, `waktu`, rentang default sesi):
  - 5 opsi: 5 Sangat Cepat (`<= 1 minggu`), 4 Cepat (`> 1 - 2 minggu`), 3 Sedang (`> 2 - 3 minggu`), 2 Lama (`> 3 - 4 minggu`), 1 Sangat Lama (`> 4 minggu`)
  - 3 opsi: 3 Cepat (`<= 2 minggu`), 2 Sedang (`> 2 - 4 minggu`), 1 Lama (`> 4 minggu`)
- **Risiko** (Cost, `risiko`, risiko terhadap sistem yang sedang berjalan):
  - 5 opsi: 5 Sangat Aman, 4 Aman, 3 Cukup Aman, 2 Berisiko, 1 Sangat Berisiko
  - 3 opsi: 3 Aman, 2 Cukup Aman, 1 Berisiko
- **Umum (Ringan)** (Cost, `cost_umum`):
  - 5 opsi: 5 Sangat Ringan, 4 Ringan, 3 Sedang, 2 Berat, 1 Sangat Berat
  - 3 opsi: 3 Ringan, 2 Sedang, 1 Berat

### 3.2 Matriks Keputusan Contoh Ira (Bobot 25 / 30 / 25 / 10 / 10)

| Kode | Alternatif | C1 Manfaat (25) | C2 Urgensi (30) | C3 Biaya (25) | C4 Waktu (10) | C5 Risiko (10) | Dasar Penilaian |
|---|---|---|---|---|---|---|---|
| A1 | Pengingat jadwal pengambilan | 4 (Bermanfaat) | 4 (Mendesak) | 4 (Murah) | 4 (Cepat) | 3 (Cukup Aman) | Biaya Rp 3,3 jt, Waktu 2 mgg, Risiko tengah karena integrasi WA pihak ketiga |
| A2 | Notifikasi stok menipis untuk admin | 4 (Bermanfaat) | 3 (Cukup Mendesak) | 4 (Murah) | 4 (Cepat) | 4 (Aman) | Biaya Rp 3,5 jt, Waktu 2 mgg, hanya notifikasi internal admin (risiko rendah) |
| A3 | Harga grosir (rim dan karton) | 5 (Sangat Bermanfaat) | 3 (Cukup Mendesak) | 3 (Sedang) | 3 (Sedang) | 1 (Sangat Berisiko) | Biaya Rp 6,0 jt, Waktu 3 mgg, paling berisiko karena mengubah logika harga & transaksi |
| A4 | Laporan penjualan otomatis | 3 (Cukup Bermanfaat) | 3 (Cukup Mendesak) | 1 (Sangat Mahal) | 2 (Lama) | 4 (Aman) | Biaya Rp 8,5 jt, Waktu 4 mgg, operasi baca/agregasi data sehingga aman ke sistem |
| A5 | Rating dan ulasan produk | 3 (Cukup Bermanfaat) | 2 (Sedikit Mendesak) | 3 (Sedang) | 3 (Sedang) | 3 (Cukup Aman) | Biaya Rp 5,0 jt, Waktu 3 mgg, risiko tengah karena moderasi konten pengguna |

### 3.3 Hasil Perhitungan TOPSIS & SAW Acuan

Pembagi normalisasi vektor ($\sqrt{\sum x_{ij}^2}$):
- C1 Manfaat: $\sqrt{75} = 8,660254$
- C2 Urgensi: $\sqrt{47} = 6,855655$
- C3 Biaya: $\sqrt{51} = 7,141428$
- C4 Waktu: $\sqrt{54} = 7,348469$
- C5 Risiko: $\sqrt{51} = 7,141428$

Nilai jarak, preferensi TOPSIS ($V$), dan pembanding SAW:

| Peringkat | Kode | Alternatif | D+ (4 desimal) | D- (4 desimal) | V (4 desimal) | Skor Ringkas (2 desimal) | Nilai SAW (4 desimal) | Peringkat SAW |
|---|---|---|---|---|---|---|---|---|
| 1 | A1 | Pengingat jadwal pengambilan | 0,0321 | 0,1451 | 0,8189 | 0,82 | 0,9250 | 1 |
| 2 | A2 | Notifikasi stok menipis untuk admin | 0,0524 | 0,1276 | 0,7088 | 0,71 | 0,8750 | 2 |
| 3 | A3 | Harga grosir (rim dan karton) | 0,0713 | 0,1017 | 0,5876 | 0,59 | 0,7625 | 3 |
| 4 | A5 | Rating dan ulasan produk | 0,1122 | 0,0766 | 0,4057 | 0,41 | 0,6375 | 4 |
| 5 | A4 | Laporan penjualan otomatis | 0,1305 | 0,0607 | 0,3174 | 0,32 | 0,5875 | 5 |

Catatan analisis:
- Selisih peringkat 1 dan 2 sebesar `0,1101` (>= `0,05`), tidak memicu peringatan selisih tipis pada data contoh.
- Sensitivitas OAT (30 uji): `0` dari `30` mengubah peringkat 1 (`A1` konsisten unggul), `2` dari `30` mengubah urutan peringkat bawah.
- Rank Reversal (5 blok hapus satu alternatif): `0` dari `5` blok mengubah urutan relatif.
- SAW: `5` dari `5` peringkat identik dengan TOPSIS.

---

## 4. Rencana Tahap Pengerjaan

1. **Tahap 0 (Selesai di laporan ini):** Penyusunan rencana revisi, verifikasi matematis matriks Ira baru, commit dan push ke `origin/main`.
2. **Tahap 1: Fondasi Label Opsi 2, Kriteria 3/5 Opsi, Contoh Ira Baru, Kuota 10 Pendaftar:**
   - Migrasi `sesi_keputusan.pengaturan_rentang` dan `kriteria.jumlah_opsi`.
   - Pembaruan `SkalaLabelHelper`, `SpkMatrixValidator`, `SpkSessionAssembler`, `ProvisionSimulasiSession`, `RegisterController` + `config/spk.php`, `SpkKriteriaRequest`, `SpkController`, dan `SpkAnalisisController`.
   - Pembaruan `generate_contoh_ira_fixture.py`, `contoh_ira_5kriteria_expected.json`, serta seluruh unit & feature test agar sesuai Opsi 2 dan membuktikan tidak ada pembalikan cost ganda.
3. **Tahap 2: Kerangka Netral Modular, Navigasi Ramping, Komponen UI Baru, & Halaman Pengaturan Rentang:**
   - Pembaruan komponen Design System (`stepper`, `nav-link`, `button`, `badge`, `card`, `table`) plus penambahan komponen (`modal`, `info-popup`, `action-menu`, `toast`, `type-selector`, `disclosure`) agar seluruh halaman mematuhi `DesignSystemComplianceTest`.
   - Perapian `layouts/app`, halaman `login`, `register`, `welcome` (Panduan satu pintu), dan halaman error (`404`, `419`, `500`).
   - Penambahan route dan halaman pengaturan rentang per sesi (`/sesi/{sesi}/pengaturan-rentang`) beserta Request dan tes isolasinya.
   - Interaksi JS (modal, action-menu, disclosure, toast, preservasi posisi scroll/fokus lintas simpan, pratinjau skala kriteria 3/5 opsi Opsi 2).
4. **Tahap 3: Perombakan Halaman Sesi dan Langkah Input (`Alternatif`, `Kriteria`, `Bobot`, `Skor`):**
   - Perombakan `dashboard.blade.php` menjadi daftar `Sesi` dengan scroll independen, item collapse/expand, modal Buat Sesi / Ubah Nama, menu `...`, tag `Contoh`/`Format lama`, status `Selesai` / `Draft · langkah x dari 5`, dan top alternatif 2 desimal.
   - Perombakan `alternatif.blade.php` (judul dapat diedit via modal, form tambah 1 baris, penghitung netral `x dari minimal 2`, modal khusus Keterangan, menu `...`, bar navigasi bawah tetap di mobile).
   - Perombakan `kriteria.blade.php` (5 chip saran cepat satu tap, form 3 keputusan + pratinjau skala satu baris, penghitung netral, edit inline di list collapsible).
   - Perombakan `bobot.blade.php` dan `skor.blade.php` (tanpa badge Benefit/Cost, tanpa Basis Angka, dropdown 3/5 opsi berlabel predikat dengan rentang sesi dan tautan `Atur rentang`).
   - Audit Playwright & `@axe-core/playwright` 375/768/1280px.
5. **Tahap 4: Perombakan Halaman Hasil, Tab Analisis, Verifikasi Akhir, & README:**
   - Perombakan `hasil.blade.php` (judul apa adanya, Kartu Keputusan 1 keunggulan + 1 kekurangan + peringatan selisih < `0,05` + `Coba ubah bobot`, chip bobot + `Ubah`, bar absolut `0..1`, skor utama 2 desimal, tag alasan, `Tahap hitung 1..4` dengan nama kriteria/alternatif + popup `(i)` D+/D-/V + mobile sticky first column, tab `Peringkat` & `Analisis` di dalam Hasil, aksi utama `Cetak Laporan`).
   - Pembaruan penuh tes fitur Hasil & Analisis serta `README.md`.
   - Verifikasi akhir (`migrate:fresh --seed`, double `db:seed`, `npm run build`, `php artisan test`, `scan_dashes.py`, `git ls-files`, Playwright + `@axe-core/playwright` menyeluruh di 375/768/1280px).

---

## 5. Pertanyaan Terbuka Tersisa

1. Perlu tidaknya perintah Artisan pemeliharaan untuk menghapus akun atau memangkas (`prune`) akun tidak aktif setelah jangka waktu tertentu.
2. Batas maksimum jumlah alternatif dan jumlah kriteria per sesi (bila pemilik proyek ingin membatasinya selain minimal 2).
