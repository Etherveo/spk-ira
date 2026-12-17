Analyzed SKILL.md:L1-45
Analyzed package.json:L1-19
Analyzed vite.config.js:L1-24
Analyzed app.php:L1-27
Canceled audit runtime versions and folder inventory
Analyzed app.css:L1-9
Analyzed app.js:L1
Analyzed auth.php:L1-117
Ran check frontend build state and xlsx path
Checked task Audit runtime versions and folder inventory
Killed task Audit runtime versions and folder inventory
Ran check Laravel version, Node/Python availability, and PHP extensions
Checked task Check Laravel version, Node/Python availability, and PHP extensions
Ran check tool paths, git, and Blade views
Ran verify all 18 sheets via openpyxl (formulas and values) · Exited with code 1
Ran inspect workbook XML metadata for hidden sheets or comments
Used tool: write_file

Berikut hasil audit fondasi, analisis seluruh 18 sheet pada `Perhitungan_TOPSIS_Ira_Stationery_v2.xlsx`, dan rencana implementasi lengkapnya. Sesuai instruksi, belum ada file yang diubah, belum ada migrasi dijalankan, dan belum ada paket yang dipasang.

---

## 1. Temuan Audit Fondasi & Keputusan KEEP / REFACTOR / BUANG

### Inventarisasi Saat Ini
- **Runtime & Framework:** PHP `8.5.4`, Laravel Framework `13.44.1`, Composer `2.9.5`, PHPUnit `12.5.45`.
- **Database:** SQLite (`database/database.sqlite` pada [.env](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/.env), `:memory:` pada [phpunit.xml](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/phpunit.xml)).
- **Frontend Stack:** [package.json](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/package.json) sudah mendeklarasikan `vite ^8.0.0`, `tailwindcss ^4.0.0`, dan `@tailwindcss/vite ^4.0.0`, tetapi `node_modules/` dan `public/build/` **belum ada** (belum pernah build). Seluruh tampilan saat ini memakai CSS inline di [app.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/layouts/app.blade.php) tanpa komponen Blade bersama. [vite.config.js](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/vite.config.js) juga memuat font eksternal `bunny('Instrument Sans')`.
- **Ketidaksesuaian Kritis terhadap Workbook:**
  1. **Alternatif keliru & terkunci:** Kode lama memakai `A1, A2, A3, A5, A6` (A4 kosong; A3 adalah "Pemeriksaan konsistensi nama & deskripsi produk" yang secara eksplisit **dikeluarkan** di workbook karena masuk arah Perbaikan) dan tidak bisa ditambah/diedit. Workbook memakai `A1-A5` (A4 = Laporan penjualan otomatis, A5 = Rating dan ulasan produk).
  2. **Peran & model input keliru:** Kode lama memakai 2 peran (`admin`, `penilai`), 4 akun, CRUD akun penilai, dan merata-ratakan nilai antar penilai. Workbook memakai **satu pengambil keputusan** (direktur/pemilik) dengan total bobot tepat `100`, sementara narasumber penilai & alasan dicatat sebagai teks. Bobot 3 responden lama (`SK1-SK3`) dipakai sebagai skenario sensitivitas.
  3. **Estimasi Biaya & Waktu (C4, C5) belum ada:** Kode lama hanya input angka langsung. Workbook menghitung `C4 = total_jam * tarif + biaya_non_sdm` dan `C5 = ROUNDUP(total_jam / kapasitas, 0)` dari rincian tugas (28 tugas untuk A1-A5).
  4. **Validasi belum selaras dengan `Validasi` & `Data_Uji_Validasi`:** Total bobot selain 100 masih lolos, aturan `C3 fitur khusus admin = 1` belum ada, serta kasus `T1` (kolom nol semua -> DITOLAK) dan `T2` (semua alternatif sama -> PERHATIAN) belum ditangani.
  5. **Engine TOPSIS terikat DB:** [TopsisService.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Services/TopsisService.php) saat ini melakukan query Eloquent langsung dan belum memiliki fitur `Urutan unik` tie-breaker, biaya kumulatif vs anggaran ilustrasi, Sensitivitas (skenario + 36 uji OAT), Rank Reversal (dengan re-normalisasi), maupun Banding SAW.
  6. **UX & Design System belum ada:** Belum ada alur berurutan (stepper), belum ada komponen Blade `<x-*>`, belum ada konsistensi state interaktif (`hover`, `focus`, `active`, `disabled`, `loading`) maupun target sentuh minimal 44px.

### Keputusan per Bagian

| Komponen / File | Keputusan | Alasan |
|---|---|---|
| Framework Laravel 13, [composer.json](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/composer.json), `artisan`, `config/`, [.env](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/.env), [phpunit.xml](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/phpunit.xml), `public/`, `storage/` | **KEEP** | Kerangka kerja, konfigurasi SQLite, dan toolchain PHPUnit sudah sehat. |
| Migrasi `cache` & `jobs` bawaan Laravel | **KEEP** | Infrastruktur sistem bawaan Laravel. |
| [package.json](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/package.json), [vite.config.js](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/vite.config.js), [app.css](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/css/app.css), [app.js](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/js/app.js) | **REFACTOR** | Manfaatkan Tailwind v4 + Vite yang sudah ada, hapus font CDN `bunny()` agar 100% offline, dan pusatkan seluruh design token di `app.css`. |
| [bootstrap/app.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/bootstrap/app.php) | **REFACTOR** | Pertahankan redirect login/dashboard; hapus alias middleware `peran`. |
| [User.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Models/User.php), [LoginController.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Controllers/LoginController.php), migrasi `users` | **REFACTOR** | Sederhanakan ke satu peran pengambil keputusan (direktur/pemilik); ubah dashboard menjadi ringkasan sesi aktif, stepper 6 langkah, status validasi, dan banner `DATA SIMULASI`. |
| Model & migrasi `Alternatif`, `Kriteria`, `Nilai` | **REFACTOR** | Rombak skema agar selaras penuh dengan workbook (sesi keputusan, pedoman skor, rincian tugas C4/C5, skenario bobot, sumber penilai & alasan, flag `khusus_admin`, flag `is_simulasi`). |
| [TopsisService.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Services/TopsisService.php) | **REFACTOR** | Tulis ulang total menjadi **pure domain service** generik N x M tanpa ketergantungan Request/DB, bersama `CostTimeEstimator`, `SensitivityAnalyzer`, `RankReversalAnalyzer`, `SawComparator`, dan `DecisionMatrixValidator`. |
| [routes/web.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/routes/web.php), `database/seeders/*`, [app.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/layouts/app.blade.php), [login.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/auth/login.blade.php), `tests/Feature/*` | **REFACTOR** | Susun ulang mengikuti alur `Petunjuk`, seed 100% dari workbook, bangun ulang seluruh tampilan memakai komponen Design System, dan ganti test suite dengan uji acuan workbook + 24 kasus validasi + UI guard test. |
| [AkunController.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Controllers/AkunController.php), `resources/views/akun/*`, [CekPeran.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Middleware/CekPeran.php) | **BUANG** | Tidak ada multi-akun penilai; penilai dicatat sebagai teks. |
| [UjiBobotController.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Controllers/UjiBobotController.php), `resources/views/uji-bobot/*`, Request & View lama (`bobot/*`, `penilaian/*`, `hasil/*`, `welcome.blade.php`) | **BUANG** | Tidak sesuai struktur workbook dan melanggar aturan Design System; diganti halaman alur baru + Analisis Lanjutan (`Sensitivitas`, `Rank Reversal`, `Banding SAW`). |

---

## 2. Peta 18 Sheet Workbook ke Halaman / Fitur (Pemisahan Fase)

### Fase 1 (Inti)
| Sheet Workbook | Halaman / Fitur Aplikasi | Rute |
|---|---|---|
| `Petunjuk` | **Dashboard**: ringkasan sesi aktif, stepper alur 6 langkah, panduan rumus TOPSIS, banner permanen `DATA SIMULASI` | `GET /dashboard` |
| `Alternatif` | **Langkah 1 · Alternatif**: CRUD alternatif (`A1-A5` & bisa tambah/edit/hapus/atur urutan), masalah & dasar, pengguna utama, toggle `Khusus Admin (C3 = 1)`, catatan | `Resource /alternatif` |
| `Kriteria_Pedoman` + `Input_Bobot` | **Langkah 2 · Kriteria & Bobot**: daftar kriteria (atribut Benefit/Cost, pedoman skor 1-5), input bobot dengan counter live `Total = 100`, dan alasan penetapan bobot (+ kelola kriteria agar generik N x M) | `GET/PUT /kriteria-bobot` |
| `Input_Skor` | **Langkah 3 · Input Skor**: matriks skor bulat 1-5 untuk kriteria bertipe skor (`C1, C2, C3, C6`), pedoman skor 1-5 muncul dekat input, aturan otomatis/kunci `C3 = 1` untuk fitur `khusus_admin`, serta kolom teks `Sumber Penilai` & `Alasan` | `GET/PUT /skor` |
| `Estimasi_Biaya_Waktu` | **Langkah 4 · Estimasi Biaya & Waktu**: parameter tarif/jam (Rp50.000), kapasitas tim/minggu (45 jam), referensi UMP Gorontalo 2026 (Rp3.405.144 / 173 jam -> Rp19.683/jam, rasio 2,5x); CRUD rincian tugas & jam per alternatif; biaya non-SDM; ringkasan otomatis `C4` dan `C5 = ROUNDUP(jam / kapasitas)` | `GET/PUT /estimasi`, `Resource /estimasi/tugas` |
| `Matriks_Keputusan` + `TOPSIS_Hitung` + `Urutan_Prioritas` | **Langkah 5 · Hasil & Prioritas**: kartu peringkat & bar visual `V`, kalimat rekomendasi otomatis, tabel Urutan Prioritas dengan biaya kumulatif vs input `Anggaran Ilustrasi` (default Rp15.000.000), dan panel lipat **"Lihat langkah perhitungan"** (Langkah 1-7 TOPSIS) | `GET /hasil`, `PUT /hasil/anggaran` |
| `Sensitivitas` | **Langkah 6a · Sensitivitas**: (1) Skenario bobot `Dasar`, `SK1-SK3`, `S1-S3` + CRUD skenario kustom (total 100), tabel `V`, `Peringkat`, perubahan peringkat terhadap Dasar, serta detail `D+`/`D-`; (2) Uji OAT ubah satu bobot `-50%, -25%, -10%, +10%, +25%, +50%` (36 uji) beserta ringkasan jumlah berubah | `GET /analisis/sensitivitas`, `Resource /analisis/sensitivitas/skenario` |
| `Rank_Reversal` | **Langkah 6b · Rank Reversal**: tabel ringkasan hapus satu alternatif bergiliran vs acuan urutan relatif (`Tetap` / `Berubah`), detail tiap blok dengan normalisasi `r` dan ideal `r+/r-` dihitung ulang, serta penjelasan bahwa perubahan urutan adalah perilaku wajar TOPSIS, bukan bug | `GET /analisis/rank-reversal` |
| `Banding_SAW` | **Langkah 6c · Banding SAW**: tabel normalisasi SAW (`benefit: x/max`, `cost: min/x`) dan perbandingan berdampingan `V SAW`, `Peringkat SAW`, `V TOPSIS`, `Peringkat TOPSIS`, selisih peringkat, dan status sama/berbeda | `GET /analisis/banding-saw` |
| `Validasi` | **Panel Validasi**: ringkasan di Dashboard/Hasil + halaman `/validasi` berisi daftar pemeriksaan real-time (bobot, skor, C3 admin, C4/C5 > 0, atribut, `Σx² > 0`, `Σw = 1`, `0 <= V <= 1`, validitas skenario) dengan tautan perbaikan langsung | `GET /validasi` |
| `Data_Uji_Validasi` | **Automated Test Suite**: seluruh 24 kasus (`W0-W5`, `N0-N13`, `T0-T3`) sebagai PHPUnit test cases | `tests/Unit/` & `tests/Feature/` |

### Fase 2 (Opsional · Data Pendukung & C3 Otomatis)
- `Log_Pesanan` (174 pesanan dummy 1 Agu-31 Okt 2026), `Log_Pelanggan` (rekap 96 pelanggan), `Log_Kejadian` (24 kejadian + 3 baris jam rekap manual), dan halaman `Data_Pendukung` (19 indikator otomatis + tombol sinkronisasi skor `C3` otomatis berdasarkan ambang `>60%=5`, `>30-60%=4`, `10-30%=3`, `<10%=2`, khusus admin `=1`, plus aktivasi Validasi #9 dan #10).

### Fase 3 (Opsional · Ekspor Dokumen)
- Tampilan cetak siap-print (`/hasil/cetak`, HTML -> PDF melalui cetak browser tanpa paket tambahan; dapat disertakan sebagai tambahan ringan di akhir Fase 1) dan ekspor file Excel `.xlsx`/CSV bila diperlukan.

---

## 3. Skema Basis Data & Strategi Seeding

Database SQLite menggunakan 7 tabel inti untuk Fase 1:

1. **`users`**: `id`, `nama`, `username` (unique), `password`, `jabatan`, `remember_token`, `timestamps`.
   - Seed: 1 akun pemilik/direktur (`username: direktur`, `password: password`).
2. **`sesi_keputusan`**: `id`, `nama`, `deskripsi`, `is_simulasi` (boolean), `is_aktif` (boolean), `tarif_per_jam` (50000), `kapasitas_tim_per_minggu` (45), `ump_referensi` (3405144), `jam_kerja_per_bulan` (173), `anggaran_ilustrasi` (15000000), `timestamps`.
   - Seed: 1 sesi aktif berlabel eksplisit `is_simulasi = true`.
3. **`alternatif`**: `id`, `sesi_keputusan_id` (FK), `kode`, `nama`, `masalah_dasar`, `pengguna_utama`, `khusus_admin` (boolean), `catatan`, `biaya_non_sdm` (default `0`), `urutan`, `timestamps`. Unik `(sesi_keputusan_id, kode)`.
   - Seed: `A1` Pengingat jadwal pengambilan, `A2` Notifikasi stok menipis untuk admin (`khusus_admin = true`), `A3` Harga grosir (rim dan karton), `A4` Laporan penjualan otomatis (`khusus_admin = true`), `A5` Rating dan ulasan produk.
4. **`kriteria`**: `id`, `sesi_keputusan_id` (FK), `kode`, `nama`, `atribut` (`benefit`/`cost`), `tipe_input` (`skor`/`biaya_otomatis`/`waktu_otomatis`/`numerik`), `aturan_khusus` (nullable, misal `'c3_admin_satu'`), `satuan`, `sumber_penilai`, `bobot`, `alasan_bobot`, `pedoman_skor` (JSON 1-5), `urutan`, `timestamps`. Unik `(sesi_keputusan_id, kode)`.
   - Seed: `C1-C6` dengan bobot `20, 25, 15, 20, 10, 10`, alasan bobot, dan pedoman skor 1-5 persis dari `Kriteria_Pedoman` & `Input_Bobot`.
5. **`nilai_skor`**: `id`, `alternatif_id` (FK), `kriteria_id` (FK), `nilai`, `sumber_penilai` (teks), `alasan` (teks), `timestamps`. Unik `(alternatif_id, kriteria_id)`.
   - Seed: 20 baris skor `C1, C2, C3, C6` untuk `A1-A5` beserta sumber penilai & alasan dari `Input_Skor`.
6. **`estimasi_tugas`**: `id`, `alternatif_id` (FK), `nama_tugas`, `jam`, `urutan`, `timestamps`.
   - Seed: 28 baris rincian tugas dari `Estimasi_Biaya_Waktu` (`A1=60`, `A2=70`, `A3=120`, `A4=170`, `A5=100` jam).
7. **`skenario_bobot`**: `id`, `sesi_keputusan_id` (FK), `kode`, `nama`, `deskripsi`, `is_bawaan` (boolean), `bobot_map` (JSON), `urutan`, `timestamps`.
   - Seed: 6 skenario dari `Sensitivitas` (`SK1`, `SK2`, `SK3`, `S1`, `S2`, `S3`).

*(Tabel `log_pesanan` dan `log_kejadian` baru ditambahkan bila Fase 2 dijalankan.)*

---

## 4. Rancangan Pure Service TOPSIS & Rencana Pengujian

### 4.1 Arsitektur Pure Service (`App\Domain\Decision\`)
Seluruh perhitungan dibuat murni (tanpa Request/DB/Eloquent) dan generik untuk **N alternatif x M kriteria**:

1. **`DecisionMatrixValidator`**:
   - Memvalidasi bobot (`W0-W5`: angka, tidak kosong, `>= 0`, total tepat `100`), skor (`N0-N8`: bulat 1-5, `khusus_admin` pada aturan `c3_admin_satu` wajib `1`), biaya/waktu (`N9-N13`: angka `> 0`), serta tiap kolom matriks TOPSIS (`T0-T3`: kosong -> `DITOLAK`, `Σx² == 0` -> `DITOLAK`, `MAX == MIN` -> `PERHATIAN`).
2. **`CostTimeEstimator`**:
   - `total_jam = sum(jam)`, `biaya_sdm = total_jam * tarif_per_jam`, `total_biaya = biaya_sdm + biaya_non_sdm`, `waktu_minggu = (int) ceil(total_jam / kapasitas_tim_per_minggu)`, plus `tarif_setara_ump` dan `rasio_ump`.
3. **`TopsisEngine`**:
   - Normalisasi vektor `r_ij = x_ij / sqrt(sum(x_kj^2))` untuk **benefit DAN cost**.
   - Terbobot `y_ij = w_j * r_ij` (`w_j = bobot_j / sum(bobot)`).
   - Ideal `A+` (benefit `MAX`, cost `MIN`) dan `A-` (benefit `MIN`, cost `MAX`), plus `r+`/`r-`.
   - Jarak `D+`, `D-`, dan preferensi `V = D- / (D+ + D-)` (aman terhadap `D+ + D- == 0`).
   - Menghasilkan `peringkat` (standard competition rank) dan `urutan_unik` (seri dipecah menurut `urutan` alternatif).
   - Menghitung `biaya_kumulatif`, status `muat_anggaran`, dan kalimat rekomendasi otomatis.
4. **`SensitivityAnalyzer`**:
   - Menjalankan evaluasi semua skenario bobot terhadap `Dasar` (`D+`, `D-`, `V`, peringkat, delta peringkat `+ turun / - naik / 0 tetap`, jumlah berubah).
   - Menjalankan uji OAT untuk setiap kriteria `1..M` pada delta `[-50%, -25%, -10%, +10%, +25%, +50%]` dengan re-normalisasi bobot otomatis dan ringkasan (`uji_peringkat_1_berubah`, `uji_urutan_berubah`, `jumlah_uji`).
5. **`RankReversalAnalyzer`**:
   - Untuk setiap alternatif `k` (syarat `N >= 3`), mengeluarkan alternatif `k` lalu memanggil `TopsisEngine` ulang secara penuh pada `N - 1` alternatif tersisa (normalisasi vektor dan ideal **dihitung ulang**), lalu membandingkan hasilnya terhadap peringkat acuan relatif (`Tetap` / `Berubah`).
6. **`SawComparator`**:
   - Normalisasi SAW (`benefit: x/max`, `cost: min/x`), hitung `V_SAW = sum(w_j * r_SAW_ij)`, peringkat SAW, dan selisih peringkat terhadap TOPSIS.

Layer aplikasi tipis: `App\Services\DecisionSessionAssembler` (membaca Eloquent -> memanggil domain services -> mengembalikan view model) dan FormRequest berbahasa Indonesia (`AlternatifRequest`, `KriteriaBobotRequest`, `SkorRequest`, `EstimasiParameterRequest`, `EstimasiTugasRequest`, `SkenarioBobotRequest`, `AnggaranRequest`).

### 4.2 Rencana Pengujian Otomatis (PHPUnit)
- **`tests/Unit/TopsisEngineTest.php`**: uji acuan wajib `V` dasar `A1=0,8438`, `A2=0,5170`, `A3=0,5105`, `A5=0,4725`, `A4=0,2200` (urutan `A1, A2, A3, A5, A4`), akurasi `D+`/`D-`, biaya kumulatif vs anggaran Rp15.000.000, pemecahan seri (`urutan_unik`), serta uji dimensi generik non-5x6 (3x4 dan 7x8).
- **`tests/Unit/CostTimeEstimatorTest.php`**: verifikasi `C4` & `C5` seluruh 5 alternatif + batas `ROUNDUP`.
- **`tests/Unit/SensitivityAndRankReversalTest.php`**: verifikasi 6 skenario (`SK1-SK3`, `S1-S3`), 36 uji OAT (`0` peringkat 1 berubah, `15` urutan berubah, `36` total uji), dan 5 blok Rank Reversal (hapus A1 -> `Berubah`, hapus A2/A3/A4 -> `Tetap`, hapus A5 -> `Berubah`).
- **`tests/Unit/SawComparatorTest.php`**: verifikasi `V SAW` (`0,9267; 0,7489; 0,6942; 0,6183; 0,5248`) dan seluruh selisih peringkat = `0`.
- **`tests/Unit/ValidasiDataUjiTest.php`**: seluruh **24 kasus** `Data_Uji_Validasi` (`W0-W5`, `N0-N13`, `T0-T3`) sesuai kolom `Hasil diharapkan` (`VALID`, `DITOLAK`, `PERHATIAN`).
- **`tests/Feature/AuthAndWorkflowTest.php` & `ValidasiFormRequestTest.php`**: alur end-to-end semua rute, CRUD, dan pesan validasi Bahasa Indonesia.
- **`tests/Feature/DesignSystemComplianceTest.php`**: memindai seluruh view halaman (di luar `resources/views/components/`) agar tidak ada tag `<a` atau `<button` polos.

---

## 5. Daftar Halaman & Alur Pengguna

Alur berurutan mengikuti `Petunjuk` dengan **Stepper 6 Langkah** dan indikator kelengkapan (`Selesai`, `Perlu Diperiksa`, `Belum Lengkap`) yang selalu tampak di bagian atas:

1. **Login (`/login`)**: form login tunggal + info akun simulasi.
2. **Dashboard (`/dashboard`)**: banner `DATA SIMULASI`, ringkasan status validasi, rekomendasi #1, dan daftar progres 6 langkah.
3. **Langkah 1 · Alternatif (`/alternatif`)**: daftar, tambah, ubah, hapus, dan atur urutan alternatif; toggle `Khusus Admin`.
4. **Langkah 2 · Kriteria & Bobot (`/kriteria-bobot`)**: daftar kriteria, pedoman skor 1-5, input bobot dengan counter live `Total = 100`, alasan bobot, dan dukungan tambah/edit kriteria.
5. **Langkah 3 · Input Skor (`/skor`)**: matriks skor 1-5, pedoman skor tampil dekat input, kunci `C3 = 1` pada fitur khusus admin, input `Sumber Penilai` & `Alasan`.
6. **Langkah 4 · Estimasi Biaya & Waktu (`/estimasi`)**: parameter tarif/kapasitas + referensi UMP, ringkasan otomatis C4 & C5, biaya non-SDM, serta CRUD rincian tugas & jam per alternatif.
7. **Langkah 5 · Hasil & Prioritas (`/hasil`)**: kartu rekomendasi, tabel peringkat dengan bar visual `V`, biaya kumulatif vs anggaran ilustrasi yang dapat diubah, dan panel lipat `"Lihat langkah perhitungan"` (Langkah 1-7 TOPSIS).
8. **Langkah 6 · Analisis Lanjutan**: tab bersama untuk **Sensitivitas** (`/analisis/sensitivitas`), **Rank Reversal** (`/analisis/rank-reversal`), dan **Banding SAW** (`/analisis/banding-saw`).
9. **Panel Validasi (`/validasi`)**: daftar lengkap status pemeriksaan dengan tautan langsung ke langkah terkait.

---

## 6. Design System, Aturan Keterklikan, & Mekanisme Penegakan

### Token Visual & Format Angka
- **Token terpusat di [resources/css/app.css](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/css/app.css):** palet warna semantik dengan kontras minimal **WCAG AA** (`#1E3A8A` primary dengan teks putih ~10,3:1; teks utama `#0F172A`; muted `#475569` >= 7,5:1; status success/warning/danger/info kontras tinggi; focus ring `#2563EB` 2px dengan offset 2px).
- **Format angka lokal Indonesia (`App\Support\FormatIndonesia`):** Rupiah `Rp 3.000.000`, desimal koma `0,8438`, persentase `95,8%`, dan `tabular-nums` pada seluruh tabel angka.
- **Kamus istilah konsisten workbook:** `Alternatif`, `Kriteria`, `Bobot`, `Skor`, `Matriks Keputusan`, `Nilai Preferensi (V)`, `Peringkat`, `Urutan Unik`, `Solusi Ideal Positif (A+)`, `Solusi Ideal Negatif (A-)`.

### Aturan Keterklikan (Affordance) & Aksesibilitas
- **Terlihat bisa diklik tanpa hover:** tombol selalu berbentuk tegas (latar/border, padding, radius); tautan dalam teks selalu memiliki `underline` (`underline-offset-4`); tab/menu punya batas dan penanda aktif jelas; ikon aksi wajib disertai label teks atau tooltip eksplisit.
- **5 state wajib pada seluruh kontrol interaktif:** `hover`, `focus-visible` (ring fokus jelas), `active`, `disabled`, dan `loading` (saat submit form untuk mencegah double-submit).
- **Target sentuh minimal `44px x 44px`** (`min-h-[44px]`) pada semua tombol, tab, tautan navigasi, dan kontrol form.
- **Responsif hingga layar HP (360px+):** menu navigasi mobile, stepper ramah layar kecil, dan tabel dibungkus horizontal scroll.
- **State halaman lengkap:** `empty`, `loading`, dan `error` (ringkasan error + error inline per field dengan `aria-invalid`).

### Komponen Blade Bersama (`resources/views/components/`)
- `<x-button>` (varian: `primary`, `secondary`, `danger`, `ghost`; mendukung mode link via `href` & `loadingText`)
- `<x-link>` (tautan inline bergaris bawah)
- `<x-nav-link>` dan `<x-tab>`
- `<x-input>`, `<x-select>`, `<x-textarea>`, `<x-checkbox>`
- `<x-card>`, `<x-table>`, `<x-badge>`, `<x-alert>`, `<x-stepper>`, `<x-empty-state>`, `<x-collapsible>`

### Cara Menegakkan (Enforcement)
1. **Larangan elemen klik polos:** Tidak boleh menulis tag `<a ...>` atau `<button ...>` langsung di halaman view mana pun; wajib memakai komponen di atas.
2. **Automated Guard Test (`DesignSystemComplianceTest`):** memindai seluruh file Blade di `resources/views/` (kecuali `resources/views/components/`) dan menggagalkan test suite jika ditemukan `<a\b` atau `<button\b` mentah.
3. **Checklist Audit Akhir:** uji keyboard navigation (`Tab` / `Enter` / `Space`), uji viewport 375px / 768px / 1280px, dan uji kontras status.

---

## 7. Tahapan Kerja Berurutan & Kriteria Selesai (Fase 1)

1. **Tahap 1 · Pembersihan Fondasi, Skema DB, & Seeder Workbook:** hapus kode lama yang tidak relevan, refactor migrasi & model, buat `UserSeeder` & `WorkbookSimulasiSeeder`.
   - *Selesai bila:* `php artisan migrate:fresh --seed` bersih; data seed 100% cocok dengan workbook dan berlabel `DATA SIMULASI`.
2. **Tahap 2 · Pure Service Engine & Unit Tests:** bangun `App\Domain\Decision\*` + `FormatIndonesia`, serta seluruh unit test (termasuk 24 kasus `Data_Uji_Validasi`).
   - *Selesai bila:* seluruh unit test lulus 100%; `V` dasar, OAT (`0/15/36`), Rank Reversal, dan Banding SAW cocok persis dengan workbook.
3. **Tahap 3 · Design System, Komponen Blade, Layout, Auth, & Dashboard:** siapkan aset CSS/JS, bangun semua komponen `<x-*>`, layout + stepper + login + dashboard, dan `DesignSystemComplianceTest`.
   - *Selesai bila:* build aset sukses, login/dashboard jalan, guard test 0 pelanggaran.
4. **Tahap 4 · Alur Input (Langkah 1-4):** bangun Alternatif, Kriteria & Bobot (live total 100), Input Skor (pedoman dekat input + aturan C3 admin = 1), dan Estimasi Biaya & Waktu (CRUD tugas + hitung C4/C5 otomatis).
   - *Selesai bila:* seluruh CRUD & `ValidasiFormRequestTest` lulus dengan pesan Bahasa Indonesia sesuai workbook.
5. **Tahap 5 · Hasil & Prioritas (Langkah 5) + Panel Validasi:** bangun halaman Hasil (peringkat, bar V, rekomendasi, biaya kumulatif vs anggaran, panel "Lihat langkah perhitungan"), halaman Validasi, dan tampilan siap-cetak.
   - *Selesai bila:* angka dan urutan cocok 100% dengan workbook; kasus error/perhatian (`T1`/`T2`) tertangani ramah.
6. **Tahap 6 · Analisis Lanjutan (Langkah 6: Sensitivitas, Rank Reversal, Banding SAW) & Audit Akhir:** bangun 3 halaman analisis + fitur tambah/edit skenario bobot, lengkapi `AuthAndWorkflowTest`, dan audit responsivitas + aksesibilitas.
   - *Selesai bila:* seluruh PHPUnit suite (Unit + Feature + DesignSystemComplianceTest) lulus 100%.

*(Fase 2: Log + Data_Pendukung + C3 Otomatis, dan Fase 3: Ekspor `.xlsx`/PDF lanjutan dikerjakan terpisah setelah Fase 1 tuntas.)*

---

## 8. Risiko, Asumsi Kerja, & Pertanyaan Terbuka

### Risiko Utama & Mitigasi
- **Presisi floating point pada seri `V` dan total bobot `100`:** gunakan toleransi `1e-9` untuk tie-breaker seri dan `1e-6` untuk validasi `sum(bobot) == 100`.
- **Jumlah alternatif `< 2` (TOPSIS) atau `< 3` (Rank Reversal):** tangani dengan state informatif dan pesan validasi jelas agar tidak pernah terjadi pembagian nol atau error server.
- **Data simulasi tertukar dengan data nyata:** tampilkan banner `DATA SIMULASI` yang menonjol selama `sesi_keputusan.is_simulasi = true`.

### Evaluasi Asumsi Kerja
Asumsi kerja pada prompt sudah sepenuhnya tepat dan selaras dengan workbook v2 (satu peran pengguna login pemilik/direktur, penilai sebagai teks, alternatif bisa ditambah/diedit, satu sesi keputusan aktif + skenario bobot sensitivitas). Sebagai nilai tambah agar engine generik N x M, kriteria juga disiapkan agar dapat dikelola secara dinamis.

### Pertanyaan Terbuka (Mohon Konfirmasi)

1. **Stack CSS & Build Frontend:** [package.json](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/package.json) sudah menyiapkan Tailwind CSS v4 + Vite 8, tetapi `node_modules` belum dipasang. Apakah kita lanjut menjalankan `npm install` + `npm run build` dengan Tailwind v4 + Vite (menghapus font CDN `bunny()` agar 100% offline), atau lebih memilih CSS murni tanpa `npm install`?
   - **Rekomendasi default:** Pakai **Tailwind CSS v4 + Vite** (offline penuh tanpa CDN eksternal) karena sudah tersedia di `package.json` dan paling bersih untuk menegakkan Design System, target sentuh 44px, serta responsivitas HP.
2. **Perlakuan Bobot Bernilai `0`:** Di workbook (`Input_Bobot!E11` dan `Data_Uji_Validasi`), validasi mengecek `MIN(bobot) >= 0` dan `SUM(bobot) = 100` (yang ditolak adalah negatif `-5` pada kasus `W4`). Apakah bobot `0` diizinkan (sesuai rumus workbook) dengan catatan `PERHATIAN`, atau harus ditolak (`> 0`)?
   - **Rekomendasi default:** Izinkan `>= 0` selama total tepat `100` (selaras 100% dengan rumus workbook), dengan badge `PERHATIAN` jika ada kriteria berbobot `0`.
3. **Input C4 & C5 untuk Alternatif Baru:** Saat pengguna menambah alternatif baru (misal A6), apakah C4 dan C5 tetap wajib dihitung melalui minimal 1 baris tugas di Langkah 4 (Estimasi Biaya & Waktu), atau perlu opsi input langsung biaya & waktu tanpa rincian tugas?
   - **Rekomendasi default:** Wajib melalui rincian tugas (minimal 1 baris tugas, jam > 0) di Langkah 4 agar rumus `C4 = jam * tarif + non_sdm` dan `C5 = ROUNDUP(jam / kapasitas)` selalu konsisten dan terlacak.
4. **Cakupan Eksekusi Pertama:** Apakah setelah persetujuan kita fokus menuntaskan **Fase 1 (inti)** terlebih dahulu (termasuk halaman laporan siap-cetak lewat browser), baru memutuskan kelanjutan ke **Fase 2** (Log + Data_Pendukung + C3 otomatis) dan **Fase 3** (ekspor Excel `.xlsx`)?
   - **Rekomendasi default:** Ya, selesaikan dan verifikasi penuh **Fase 1 (inti)** terlebih dahulu sebelum masuk ke Fase 2 atau Fase 3.

Silakan beri persetujuan atau penyesuaian atas rencana dan 4 pertanyaan di atas agar kita bisa langsung masuk ke tahap implementasi.