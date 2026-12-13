# SPK Prioritas Pengembangan Fitur Website Ira Stationery Gorontalo

Aplikasi web **Sistem Pendukung Keputusan (SPK)** berbasis **Laravel 13 + SQLite** menggunakan metode **TOPSIS** (*Technique for Order of Preference by Similarity to Ideal Solution*) untuk menentukan prioritas pengembangan fitur website **Toko Online Ira Stationery Gorontalo**.

Seluruh logika perhitungan, aturan validasi, dan data awal mengikuti workbook acuan `Perhitungan_TOPSIS_Ira_Stationery_v2.xlsx`. Data bawaan hasil seeder diberi tanda **DATA SIMULASI** dan ditujukan untuk pengujian sistem sebelum diisi data nyata toko.

---

## Teknologi & Arsitektur

- **Backend:** PHP 8.3+ (diuji pada PHP 8.5), Laravel 13, SQLite (`database/database.sqlite`), pure domain services pada `app/Domain/Decision/`.
- **Frontend:** Blade Templates dengan komponen Design System bersama (`resources/views/components/x-*`), Tailwind CSS v4 + Vite 8 (100% aset lokal tanpa CDN/font eksternal).
- **Autentikasi:** Satu peran pengambil keputusan (Direktur / Pemilik) berbasis `username` dan kata sandi; sumber penilai dicatat sebagai teks per kriteria atau skor.

---

## Cara Menjalankan dari Nol

Pastikan **PHP (>= 8.3)** dengan ekstensi `pdo_sqlite`/`sqlite3`, **Composer**, dan **Node.js + npm** sudah terpasang.

1. **Pasang dependensi PHP:**
   ```sh
   composer install
   ```

2. **Siapkan berkas `.env` dan isi akun pengambil keputusan:**
   ```sh
   cp .env.example .env
   php artisan key:generate
   ```
   Buka `.env`, pastikan `DB_CONNECTION=sqlite`, lalu isi variabel akun seeder berikut (wajib diisi karena seeder menolak nilai kosong):
   ```env
   SEED_DIREKTUR_NAMA="Direktur Ira Stationery"
   SEED_DIREKTUR_USERNAME=direktur
   SEED_DIREKTUR_PASSWORD=isi-kata-sandi-yang-kuat
   SEED_DIREKTUR_JABATAN="Direktur / Pemilik"
   ```

3. **Buat basis data SQLite (jika belum ada) dan jalankan migrasi + seeder:**
   - Windows PowerShell:
     ```powershell
     if (!(Test-Path database\database.sqlite)) { New-Item -ItemType File database\database.sqlite | Out-Null }
     ```
   - Linux/macOS:
     ```sh
     touch database/database.sqlite
     ```
   Lalu jalankan:
   ```sh
   php artisan migrate --seed
   ```

4. **Pasang dependensi frontend dan build aset Vite:**
   ```sh
   npm install
   npm run build
   ```

5. **Jalankan server pengembangan lokal:**
   ```sh
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di browser dan masuk menggunakan `SEED_DIREKTUR_USERNAME` dan `SEED_DIREKTUR_PASSWORD` dari berkas `.env`.

6. **Jalankan seluruh pengujian otomatis:**
   ```sh
   php artisan test
   ```

---

## Alur Fitur Fase 1

1. **Dashboard (`/dashboard`):** Ringkasan jumlah alternatif, kriteria & total bobot, status validasi, rekomendasi #1, dan indikator alur 6 langkah.
2. **Langkah 1 - Alternatif (`/alternatif`):** Tambah, edit, dan hapus alternatif fitur beserta penanda `khusus_admin` (mengunci skor `C3 = 1` otomatis; melepas penanda ini mengembalikan `C3` ke kondisi belum diisi dan menahan perhitungan TOPSIS sampai `C3` dinilai ulang). Alternatif baru dapat disimpan tanpa tugas (status `Belum Lengkap`), namun hasil TOPSIS ditahan hingga minimal 1 tugas kerja (`> 0` jam) dan seluruh skor terisi.
3. **Langkah 2 - Kriteria & Bobot (`/kriteria-bobot`):** Ubah bobot kriteria (`total = 100`, live counter, bobot `0` diizinkan dengan catatan `PERHATIAN`), serta edit nama, sumber penilai, alasan bobot, dan pedoman skor 1 sampai 5. *(Keputusan Fase 1: kode/atribut benefit-cost `C1`-`C6` tidak ditambah/hapus dari UI agar aturan `C3`, `C4`, `C5`, dan skenario bawaan tetap utuh.)*
4. **Langkah 3 - Input Skor (`/skor`):** Pengisian skor bulat 1 sampai 5 untuk kriteria `C1`, `C2`, `C3`, `C6` lengkap dengan pedoman skor, sumber penilai, dan alasan.
5. **Langkah 4 - Estimasi Biaya & Waktu (`/estimasi`):** Pengaturan parameter global (`tarif_per_jam`, `kapasitas_tim_per_minggu`, `ump_referensi`, `jam_kerja_per_bulan`, `anggaran_ilustrasi`), referensi tarif UMP otomatis, `biaya_non_sdm`, dan CRUD rincian tugas kerja untuk menghitung `C4` (biaya) dan `C5 = ROUNDUP(total_jam / kapasitas)` (waktu minggu).
6. **Langkah 5 - Hasil & Validasi (`/hasil`, `/validasi`):** Urutan prioritas TOPSIS lengkap dengan nilai preferensi `V`, bar proporsional, simulasi biaya kumulatif vs anggaran ilustrasi (dapat diubah langsung via `PUT /hasil/anggaran`), panel `Lihat langkah perhitungan` (7 tahap), mode cetak `@media print`, serta checklist 9 pemeriksaan aktif di `/validasi` (dari total 11 pemeriksaan workbook, 2 pemeriksaan log ditunda ke Fase 2).
7. **Langkah 6 - Analisis Lanjutan (`/analisis/sensitivitas`, `/analisis/rank-reversal`, `/analisis/banding-saw`):** Perbandingan 7 skenario bobot + tambah/hapus skenario kustom *(keputusan Fase 1: tanpa fitur edit skenario kustom)* + 36 uji OAT, uji rank reversal penghapusan alternatif (normalisasi & ideal dihitung ulang tiap penghapusan), serta pembandingan metode SAW vs TOPSIS.

---

## Pemetaan 18 Sheet Workbook ke Fitur Aplikasi (Penutup Fase 1)

| No | Nama Sheet Workbook | Halaman / Fitur Aplikasi | Status |
|---|---|---|---|
| 1 | `Petunjuk` | Alur 6 langkah (`Stepper`, navigasi berurutan, dan `Dashboard`) | Selesai |
| 2 | `Alternatif` | Kelola Alternatif (`/alternatif`, `/alternatif/tambah`, `/alternatif/{id}/edit`) | Selesai |
| 3 | `Kriteria_Pedoman` | Daftar kriteria & edit pedoman skor 1 sampai 5 (`/kriteria-bobot`, `/kriteria-bobot/{id}/edit`) | Selesai |
| 4 | `Log_Pesanan` | Data dummy log transaksi pesanan pendukung skor otomatis | Ditunda ke Fase 2 |
| 5 | `Log_Pelanggan` | Data dummy log pelanggan website pendukung skor otomatis | Ditunda ke Fase 2 |
| 6 | `Log_Kejadian` | Data dummy log kejadian operasional pendukung skor otomatis | Ditunda ke Fase 2 |
| 7 | `Data_Pendukung` | Agregasi log menjadi dasar skor C2 dan C3 otomatis | Ditunda ke Fase 2 |
| 8 | `Estimasi_Biaya_Waktu` | Kelola parameter tarif/kapasitas/UMP/anggaran & rincian tugas C4/C5 (`/estimasi`) | Selesai |
| 9 | `Input_Bobot` | Pengaturan bobot kriteria dengan validasi total = 100 & live counter (`/kriteria-bobot`) | Selesai |
| 10 | `Input_Skor` | Form input skor 1 sampai 5, penilai, alasan, dan aturan `C3` admin (`/skor`) | Selesai |
| 11 | `Matriks_Keputusan` | `DecisionSessionAssembler` & Langkah 1 panel perhitungan pada `/hasil` | Selesai |
| 12 | `TOPSIS_Hitung` | `TopsisEngine` & panel 7 langkah perhitungan pada `/hasil` | Selesai |
| 13 | `Urutan_Prioritas` | Halaman `/hasil`, bar `V`, simulasi & ubah anggaran, cetak `@media print` | Selesai *(ekspor PDF/Excel: Ditunda ke Fase 3)* |
| 14 | `Sensitivitas` | Skenario bobot bawaan/kustom dan 36 uji OAT (`/analisis/sensitivitas`) | Selesai |
| 15 | `Rank_Reversal` | Ringkasan dan 5 blok hitung ulang penghapusan alternatif (`/analisis/rank-reversal`) | Selesai |
| 16 | `Banding_SAW` | Pembandingan SAW vs TOPSIS & matriks normalisasi SAW (`/analisis/banding-saw`) | Selesai |
| 17 | `Validasi` | Halaman `/validasi` & `DecisionMatrixValidator` (9 pemeriksaan aktif; 2 pemeriksaan log ditunda ke Fase 2) | Selesai |
| 18 | `Data_Uji_Validasi` | Fixture JSON & pengujian otomatis (`ValidasiDataUjiTest`, `TopsisEngineTest`, dll.) | Selesai |

---

## Catatan Produksi

Sebelum menjalankan aplikasi pada lingkungan produksi atau server publik:

1. **Nonaktifkan mode debug dan tetapkan lingkungan produksi di `.env`:**
   ```env
   APP_ENV=production
   APP_DEBUG=false
   ```
2. **Aktifkan cookie sesi aman (HTTPS):**
   ```env
   SESSION_SECURE_COOKIE=true
   ```
   Pastikan `SESSION_SECURE_COOKIE=true` diaktifkan ketika aplikasi disajikan melalui HTTPS (`APP_URL=https://...`).
3. **Gunakan kata sandi kuat pada akun pengambil keputusan:** pastikan `SEED_DIREKTUR_PASSWORD` pada `.env` memakai kata sandi yang panjang, acak, dan berbeda dari nilai contoh pengembangan lokal.
4. **Pengamanan autentikasi bawaan (throttle memakai IP):** sistem menerapkan pembatasan percobaan masuk (`RateLimiter` maksimal 5 percobaan gagal per kombinasi `username` dan alamat IP klien via `$request->ip()` dalam 60 detik), regenerasi ID sesi setelah login berhasil (`session()->regenerate()`), serta proses keluar khusus metode `POST /logout` dengan verifikasi token CSRF dan invalidasi sesi.
5. **Konfigurasi Trusted Proxies di belakang proxy / load balancer:** karena pembatasan percobaan login membaca alamat IP melalui `$request->ip()`, pastikan daftar proxy tepercaya dikonfigurasi pada `bootstrap/app.php` menggunakan `$middleware->trustProxies(at: ...)` dengan IP proxy/subnet yang tepercaya (misalnya Nginx atau Cloudflare; hindari wildcard sembarangan kecuali sesuai arsitektur jaringan) apabila aplikasi berjalan di belakang reverse proxy, load balancer, atau CDN. Tanpa konfigurasi ini, `$request->ip()` akan terbaca sebagai IP proxy sehingga seluruh pengguna berbagi kuota throttle yang sama.
