# Laporan Fase 0: Rencana Revisi Besar Penyederhanaan Alur SPK TOPSIS (Arahan Dosen)

Tanggal: 2026-12-17
Referensi laporan sebelumnya: [v3-task_011.md](v3-task_011.md)

## Ringkasan Arahan Dosen & Keputusan Pemilik Proyek

Berdasarkan arahan dosen, aplikasi disederhanakan kembali agar setia pada alur murni metode TOPSIS: **Alternatif -> Kriteria -> Bobot Kriteria -> Skor -> Hasil**, tanpa parameter atau mesin estimasi di luar alur tersebut.

1. **Penghapusan kriteria C3 lama (`Jumlah pengguna terdampak`):** kriteria contoh Ira Stationery menjadi lima kriteria (`C1` Manfaat, `C2` Urgensi kebutuhan, `C3` Biaya pengembangan, `C4` Waktu pengembangan, `C5` Risiko teknis).
2. **Dropdown skor 5 opsi berlabel tegas mengikuti atribut:** Benefit bernilai `5` untuk paling baik sampai `1` untuk paling buruk; Cost bernilai `5` untuk paling buruk sampai `1` untuk paling baik (contoh Biaya `5 = Sangat Mahal` sampai `1 = Sangat Murah`; Waktu `5 = Sangat Lama` sampai `1 = Sangat Cepat`; Risiko `5 = Sangat Berisiko` sampai `1 = Sangat Aman`). Di form kriteria dan skor, perbedaan arah Benefit vs Cost dijelaskan tegas tepat di tempat pengisian.
3. **Biaya dan waktu memakai skor label 1 sampai 5 berbasiskan rentang numerik realistis:** tiap label Biaya dan Waktu dilengkapi rentang angka pendamping (Rupiah untuk Biaya, Minggu untuk Waktu) plus kolom input **Basis Angka Opsional** per sel untuk menyarankan label secara deterministik. Nilai yang masuk perhitungan TOPSIS tetap skor label `1..5` (basis angka bersifat pendamping, bukan pengganti skor).
4. **Penurunan data contoh Ira dari data v3 lama:** Manfaat (`C1`), Urgensi (`C2`), dan Risiko (`C5`, dari `C6` lama) meneruskan skor lama; label Biaya (`C3`) dan Waktu (`C4`) diturunkan secara deterministik dari nilai rupiah dan minggu lama v3 melalui rentang numerik yang ditetapkan.
5. **Arah verifikasi:** web akan diuji silang terhadap Excel berdasarkan perhitungan TOPSIS murni atas matriks skor 5 kriteria. Fixture workbook v3 lama digantikan oleh fixture baru matriks skor 5 kriteria contoh Ira yang terverifikasi hitung manual.

## Usulan Pembagian Ulang Bobot 5 Kriteria (INTERIM - Menunggu Persetujuan Pemilik Proyek)

Bobot 6 kriteria lama adalah `C1 Manfaat (20)`, `C2 Urgensi (25)`, `C3 Pengguna terdampak (15, dihapus)`, `C4 Biaya (20)`, `C5 Waktu (10)`, `C6 Risiko (10)`. Usulan pembagian ulang 15 poin yang dihapus agar tetap total `100`, kelipatan `5`, menjaga Urgensi sebagai bobot tertinggi, dan menjaga rasio Benefit:Cost (`55:45`, mendekati rasio `60:40` sebelumnya):

| Kode | Nama Kriteria | Atribut | Bobot Lama | Bobot Usulan (Interim) | Alasan Usulan |
|---|---|---|---|---|---|
| `C1` | Manfaat | Benefit | 20 | **25** | Menerima +5 karena kriteria pengguna terdampak lama tumpang tindih dengan manfaat operasional/pelanggan. |
| `C2` | Urgensi kebutuhan | Benefit | 25 | **30** | Menerima +5 agar urgensi masalah toko tetap menjadi faktor pendorong utama prioritas. |
| `C3` | Biaya pengembangan | Cost | 20 | **25** | Menerima +5 untuk menjaga keseimbangan pertimbangan anggaran pemilik toko kecil. |
| `C4` | Waktu pengembangan | Cost | 10 | **10** | Tetap 10 karena tidak ada tenggat peluncuran yang ketat. |
| `C5` | Risiko teknis | Cost | 10 | **10** | Tetap 10 sebagai pengendali kompleksitas teknis. |
| **Total** | | | *85* | **100** | *Menunggu keputusan final pemilik proyek; dipakai sementara sebagai interim.* |

## Rentang Basis Numerik Biaya & Waktu serta Penurunan Skor Contoh Ira (INTERIM)

### 1. Rentang Basis Numerik Biaya Pengembangan (`C3`, Cost, Satuan `Rupiah`)

Skala biaya disusun berjarak merata kelipatan Rp 2.000.000 sesuai skala proyek fitur website toko ritel UMKM:

| Skor Label | Label Dropdown | Rentang Basis Numerik (`Rupiah`) | Batas Deterministik Sistem |
|---|---|---|---|
| `1` | Sangat Murah | `<= Rp 2.000.000` | `0` sampai `2.000.000` |
| `2` | Murah | `> Rp 2.000.000 - Rp 4.000.000` | `> 2.000.000` sampai `4.000.000` |
| `3` | Sedang | `> Rp 4.000.000 - Rp 6.000.000` | `> 4.000.000` sampai `6.000.000` |
| `4` | Mahal | `> Rp 6.000.000 - Rp 8.000.000` | `> 6.000.000` sampai `8.000.000` |
| `5` | Sangat Mahal | `> Rp 8.000.000` | `> 8.000.000` |

### 2. Rentang Basis Numerik Waktu Pengembangan (`C4`, Cost, Satuan `Minggu`)

Skala waktu disusun per 1 minggu kerja sesuai kisaran durasi pengembangan 1 sampai >4 minggu:

| Skor Label | Label Dropdown | Rentang Basis Numerik (`Minggu`) | Batas Deterministik Sistem |
|---|---|---|---|
| `1` | Sangat Cepat | `<= 1 minggu` | `0` sampai `1` |
| `2` | Cepat | `> 1 - 2 minggu` | `> 1` sampai `2` |
| `3` | Sedang | `> 2 - 3 minggu` | `> 2` sampai `3` |
| `4` | Lama | `> 3 - 4 minggu` | `> 3` sampai `4` |
| `5` | Sangat Lama | `> 4 minggu` | `> 4` |

### 3. Penurunan Matriks Skor Contoh Ira dari Data Lama v3

| Kode | Nama Alternatif | C1 Manfaat (Benefit) | C2 Urgensi (Benefit) | C3 Biaya (Cost) <- Rupiah Lama | C4 Waktu (Cost) <- Minggu Lama | C5 Risiko (Cost) <- C6 Lama |
|---|---|---|---|---|---|---|
| `A1` | Pengingat jadwal pengambilan | `4` (Bermanfaat) | `4` (Mendesak) | **`2`** (Murah, basis `Rp 3.300.000`) | **`2`** (Cepat, basis `2` minggu) | `4` (Berisiko) |
| `A2` | Notifikasi stok menipis untuk admin | `4` (Bermanfaat) | `3` (Cukup Mendesak) | **`2`** (Murah, basis `Rp 3.500.000`) | **`2`** (Cepat, basis `2` minggu) | `2` (Rendah Risikonya) |
| `A3` | Harga grosir (rim dan karton) | `5` (Sangat Bermanfaat) | `3` (Cukup Mendesak) | **`3`** (Sedang, basis `Rp 6.000.000`) | **`3`** (Sedang, basis `3` minggu) | `4` (Berisiko) |
| `A4` | Laporan penjualan otomatis | `3` (Cukup Bermanfaat) | `3` (Cukup Mendesak) | **`5`** (Sangat Mahal, basis `Rp 8.500.000`) | **`4`** (Lama, basis `4` minggu) | `3` (Sedang Risikonya) |
| `A5` | Rating dan ulasan produk | `3` (Cukup Bermanfaat) | `2` (Kurang Mendesak) | **`3`** (Sedang, basis `Rp 5.000.000`) | **`3`** (Sedang, basis `3` minggu) | `3` (Sedang Risikonya) |

### 4. Hasil Hitung Manual Acuan TOPSIS Matriks Baru (Bobot 25, 30, 25, 10, 10)

| Peringkat | Kode | Nama Alternatif | `D+` | `D-` | Nilai Preferensi `V` |
|---|---|---|---|---|---|
| `#1` | `A1` | Pengingat jadwal pengambilan | `0,0397` (`0.039675...`) | `0,1431` (`0.143090...`) | **`0,7829`** (`0.782919...`) |
| `#2` | `A2` | Notifikasi stok menipis untuk admin | `0,0524` (`0.052424...`) | `0,1244` (`0.124382...`) | **`0,7035`** (`0.703495...`) |
| `#3` | `A3` | Harga grosir (rim dan karton) | `0,0642` (`0.064181...`) | `0,1019` (`0.101923...`) | **`0,6136`** (`0.613609...`) |
| `#4` | `A5` | Rating dan ulasan produk | `0,1124` (`0.112435...`) | `0,0730` (`0.072974...`) | **`0,3936`** (`0.393584...`) |
| `#5` | `A4` | Laporan penjualan otomatis | `0,1320` (`0.131967...`) | `0,0458` (`0.045827...`) | **`0,2578`** (`0.257752...`) |

## Inventarisasi Penghapusan vs Pertahanan

### Yang Dihapus
- Mesin estimasi (`CostTimeEstimator`), rincian tugas dan jam kerja (`EstimasiTugas`, `EstimasiController`, FormRequest terkait, view `estimasi/`), parameter tarif/jam/kapasitas/UMP/non-SDM.
- Anggaran ilustrasi, akumulasi biaya kumulatif, penanda muat anggaran, serta kolom biaya & waktu di halaman hasil.
- Aturan khusus kriteria admin bernilai 1 (`khusus_admin`, `aturan_khusus`, halaman `/validasi` lama).
- Kolom berlebih pada alternatif (`masalah_dasar`, `pengguna_utama` di UI; disederhanakan menjadi `nama` dan `catatan` opsional).
- Skenario bobot kustom tersimpan (`SkenarioBobot` dan form tambah/hapus skenario pada analisis sensitivitas).
- Pemisahan dua mode (`studi_kasus` vs `modular`); disatukan menjadi satu alur tunggal dengan tombol **Muat Contoh Ira Stationery** yang mengisi data deterministik sebagai bahan contoh/ubah ulang.
- Fixture & script paritas workbook v3 (`tests/Fixtures/workbook_v3_expected.json`, `scripts/export_workbook_fixture.py`) dan tes khusus fitur yang dihapus.

### Yang Dipertahankan
- Akun pengguna, registrasi tanpa surel & kode undangan (`/daftar`) dengan batas 10 akun (`SPK_MAX_USERS`), *eye toggle* sandi pada login/daftar, throttle, serta isolasi data per pengguna beserta tes otomatis dari `Route::getRoutes()`.
- Log audit tanpa kata sandi (`AuditLogger`), log harian + kode referensi `ERR-...`, halaman error `404`/`419`/`500` berbahasa Indonesia, `robots.txt` + meta `noindex`.
- Komponen Design System `x-*`, `DesignSystemComplianceTest`, audit aksesibilitas Playwright + `@axe-core/playwright`.
- Rumus inti `TopsisEngine`, `SensitivityAnalyzer::analisisOat()`, `RankReversalAnalyzer`, dan `SawComparator`.

## Rencana Skema & Rute Alur Tunggal

1. **Perubahan Skema (Migrasi Aman):**
   - Menambahkan kolom nullable `nilai_skor.basis_angka` (`decimal(15, 2)` nullable) lewat migrasi baru `2026_12_17_000005_add_basis_angka_to_nilai_skor_table.php` tanpa menghapus data tabel yang sudah ada.
   - Kolom `kriteria.satuan` sudah `nullable` sejak migrasi `2026_12_17_000004`, dan seluruh field opsional (`catatan`, `keterangan`, `tujuan`, `satuan`, `basis_angka`) aman menerima `null`.
2. **Peta Rute Alur Tunggal:**
   - Publik/Tamu: `/login`, `/daftar`
   - Umum Terautentikasi: `/selamat-datang`, `/dashboard` (daftar sesi + `POST /sesi` buat sesi kosong + `POST /sesi/muat-contoh-ira`), `POST /logout`
   - Per Sesi Terisolasi (`{sesi}`):
     * `PUT /sesi/{sesi}/nama`, `POST /sesi/{sesi}/duplikat`, `DELETE /sesi/{sesi}`
     * Langkah 1: `/sesi/{sesi}/alternatif` (CRUD alternatif hanya `nama` dan `catatan` opsional)
     * Langkah 2: `/sesi/{sesi}/kriteria` (CRUD kriteria dengan penjelasan tegas Benefit vs Cost + preset/suntingan 5 label + `satuan` & `keterangan` opsional)
     * Langkah 3: `/sesi/{sesi}/bobot` (`PUT` bobot, `POST /normalisasi`)
     * Langkah 4: `/sesi/{sesi}/skor` (`PUT` skor dropdown `1..5` + `basis_angka` opsional pendamping, tampilan kartu pada `< 768px` dan tabel pada desktop)
     * Langkah 5: `/sesi/{sesi}/ringkasan` & `/sesi/{sesi}/hasil` (peringkat, bar `V`, penegasan bukan persen/peluang, catatan selisih tipis `< 0,02`, penjelasan keunggulan #1 & tertinggalnya terbawah, rincian 6 langkah buka-tutup, cetak `@media print`, tanpa biaya/anggaran)
     * Analisis Lanjutan: `/sesi/{sesi}/analisis/sensitivitas` (hanya OAT otomatis), `/sesi/{sesi}/analisis/rank-reversal`, `/sesi/{sesi}/analisis/banding-saw`

## Tahapan Kerja Berurutan

1. **Tahap 0 (`v3-task_012.md`):** Tulis rencana revisi lengkap ini, commit, dan push ke `origin/main`.
2. **Tahap 1 (`v3-task_013.md`):** Tambah migrasi `nilai_skor.basis_angka`, buat `SkalaLabelHelper`, `SpkMatrixValidator`, `SpkSessionAssembler`, script generator & fixture JSON 5 kriteria (`tests/Fixtures/contoh_ira_5kriteria_expected.json`), plus unit test `SkalaLabelHelperTest` & `ContohIraTopsisTest`. Verifikasi seluruh tes masih lulus, commit, dan push.
3. **Tahap 2 (`v3-task_014.md`):** Terapkan alur tunggal (`SpkController`, `SpkAnalisisController`, FormRequests, `ProvisionSimulasiSession` baru, views `spk/*`, JS saran deterministik `basis_angka` + sinkron mobile/desktop), hapus kode/view/tes/fixture legacy, perbarui unit test + `DataIsolationTest` + `RegistrationAndWelcomeTest` + buat `SpkUnifiedFlowTest` & `SpkAnalisisLanjutanTest`, jalankan build, PHPUnit, `scan_dashes.py`, serta audit Playwright + `@axe-core/playwright` (`375px`, `768px`, `1280px`), commit, dan push.
4. **Tahap 3 (`v3-task_015.md`):** Perbarui `README.md` mengikuti alur tunggal dan cara uji Excel, verifikasi penuh ulang (`migrate:fresh --seed`, build, PHPUnit, dash scan, `git ls-files`, Playwright/axe), tulis laporan akhir, commit, dan push.

## Risiko & Rencana Penggantian Tes Lama

- **Penggantian tes:** Tes yang menguji fitur yang sengaja dihapus (`CostTimeEstimatorTest`, `WorkbookSeederParityTest`, `DecisionSessionAssemblerTest`, `Tahap4InputCrudTest`, `Tahap5HasilValidasiTest`, `Tahap6AnalisisLanjutanTest`, serta tes dua mode terpisah `ModularTopsisFlowTest` / `ModularAnalisisLanjutanTest` / `ModularExampleCalculationTest`) akan dihapus dan digantikan oleh `SkalaLabelHelperTest`, `ContohIraTopsisTest`, `SpkUnifiedFlowTest`, dan `SpkAnalisisLanjutanTest` di Tahap 2 dengan catatan eksplisit pada `v3-task_014.md`.
- **Unit test matematika (`TopsisEngineTest`, `SensitivityAndRankReversalTest`, `SawComparatorTest`, `ValidasiDataUjiTest`):** diperbarui mengacu `contoh_ira_5kriteria_expected.json` tanpa menurunkan toleransi (`1e-9`) atau mengubah rumus domain.

## Pertanyaan Terbuka (Menunggu Keputusan Pemilik Proyek)

1. **Usulan pembagian ulang bobot 5 kriteria contoh Ira (`25, 30, 25, 10, 10`):** apakah komposisi bobot ini disetujui sebagai bobot final contoh? (Interim: dipakai sementara agar total = 100.)
2. **Rentang basis numerik Biaya (`<= 2 jt` s.d. `> 8 jt`) dan Waktu (`<= 1 minggu` s.d. `> 4 minggu`):** apakah rentang ini sudah sesuai dengan konteks biaya dan jadwal riil pengembangan toko? (Interim: dipakai sesuai tabel di atas.)
3. **Batas 10 akun (`SPK_MAX_USERS=10`):** apakah menghitung akun `direktur` hasil seed (`1 + 9 = 10`, interim saat ini) atau 10 pendaftar di luar `direktur`?
4. **Kebijakan kata sandi final dan retensi log:** interim saat ini minimal 8 karakter (huruf dan angka) dan retensi log 30 hari.
5. **Perintah CLI hapus akun dan pembersihan akun tidak aktif:** apakah tetap ditunda atau perlu ditambahkan?
6. **Batas maksimum alternatif dan kriteria per sesi:** apakah perlu ditetapkan batas atas agar matriks skor tetap ringkas?
