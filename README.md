# SPK Prioritas Pengembangan Fitur Website Ira Stationery Gorontalo

Aplikasi web **Sistem Pendukung Keputusan (SPK)** berbasis **Laravel 13 + SQLite** menggunakan metode **TOPSIS** (*Technique for Order of Preference by Similarity to Ideal Solution*) untuk menentukan prioritas pengembangan fitur website **Toko Online Ira Stationery Gorontalo**.

Seluruh logika perhitungan, aturan validasi, dan data awal mengikuti workbook acuan `Perhitungan TOPSIS_Ira_Stationery_v3.xlsx` (8 sheet). Data bawaan hasil seeder diberi tanda **DATA SIMULASI** dan ditujukan untuk pengujian sistem sebelum diisi data nyata toko.

---

## Teknologi & Arsitektur

- **Backend:** PHP `>= 8.3`, Laravel 13 (`^13.17`), SQLite (`database/database.sqlite`), pure domain services pada `app/Domain/Decision/`.
- **Frontend:** Blade Templates dengan komponen Design System bersama (`resources/views/components/x-*`), Tailwind CSS v4 + Vite 8 (100% aset lokal tanpa CDN/font eksternal).
- **Autentikasi:** Satu peran pengambil keputusan (Direktur / Pemilik) berbasis `username` dan kata sandi; sumber penilai dicatat sebagai teks per kriteria atau skor.

---

## Prasyarat (Ubuntu)

Pastikan paket berikut terpasang di server Ubuntu (`22.04` / `24.04` LTS):

1. **PHP minimum `8.3`** (sesuai `composer.json`: `"php": "^8.3"`) beserta seluruh ekstensi wajib dari `composer.lock` dan driver SQLite (`ctype`, `dom`, `fileinfo`, `filter`, `hash`, `iconv`, `json`, `libxml`, `mbstring`, `openssl`, `pcre`, `session`, `tokenizer`, `pdo_sqlite`, `sqlite3`, plus `curl` / `zip` untuk Composer dan `fpm` untuk Nginx):
   ```sh
   sudo apt update
   sudo apt install -y php8.3-cli php8.3-fpm php8.3-sqlite3 php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip unzip git
   ```
   Periksa ekstensi aktif:
   ```sh
   php -v
   php -m | grep -E "pdo_sqlite|sqlite3|mbstring|dom|xml|fileinfo|openssl|ctype|tokenizer"
   ```
2. **Composer `>= 2.x`:**
   ```sh
   composer -V
   ```
3. **Node.js & npm:** Vite 8 mensyaratkan **Node.js `^20.19.0` atau `>= 22.12.0`** beserta **npm** untuk membangun aset CSS/JS lokal:
   ```sh
   node -v
   npm -v
   ```

---

## Setup dari Nol (Ubuntu)

Ikuti langkah berikut secara berurutan di direktori target (misalnya `/var/www/spk-ira`):

### 1. Clone Repositori

```sh
git clone https://github.com/Etherveo/spk-ira.git spk-ira
cd spk-ira
```

### 2. Pasang Dependensi PHP

- **Untuk server / produksi (tanpa menjalankan PHPUnit):**
  ```sh
  composer install --no-dev --optimize-autoloader
  ```
  *(Aman digunakan karena seeder dan seluruh alur aplikasi tidak memakai `Faker` ataupun paket `require-dev`; `UserSeeder` dan `WorkbookSimulasiSeeder` membaca `.env` dan data statis simulasi v3.)*
- **Untuk lingkungan uji / pengembangan (bila ingin menjalankan `php artisan test`):**
  ```sh
  composer install
  ```

### 3. Salin `.env.example` dan Isi Variabel Wajib

```sh
cp .env.example .env
```

Buka `.env` lalu pastikan seluruh variabel wajib berikut terisi sesuai lingkungan tujuan:

| Variabel `.env` | Nilai Wajib / Contoh | Keterangan |
|---|---|---|
| `APP_ENV` | `production` *(atau `local` saat dev)* | Lingkungan aplikasi Laravel. |
| `APP_KEY` | *(diisi oleh langkah 4)* | Kunci enkripsi aplikasi; wajib terisi sebelum dijalankan. |
| `APP_DEBUG` | `false` *(wajib di server)* | Nonaktifkan detail error di produksi agar info sensitif tidak bocor. |
| `APP_URL` | `http://IP-ATAU-DOMAIN:8000` atau `https://domain.anda` | Harus sama dengan alamat dan skema (`http` / `https`) akses browser. |
| `DB_CONNECTION` | `sqlite` | Driver basis data lokal SQLite (`database/database.sqlite`). |
| `SESSION_DRIVER` | `database` | Menyimpan sesi login di tabel `sessions` pada SQLite. |
| `SESSION_SECURE_COOKIE` | `false` untuk HTTP, `true` hanya untuk HTTPS | **Penting:** hanya boleh `true` bila situs diakses lewat **HTTPS**. Jika masih memakai HTTP (`http://...`), **wajib biarkan `false`**; jika tidak, cookie sesi ditolak browser dan login selalu gagal/kembali ke `/login`. |
| `SEED_DIREKTUR_NAMA` | `"Direktur Ira Stationery"` | Nama tampilan akun pengambil keputusan. |
| `SEED_DIREKTUR_USERNAME` | `direktur` | Username login; wajib tidak kosong saat seeding. |
| `SEED_DIREKTUR_PASSWORD` | `GantiDenganSandiKuat!2026` | Kata sandi login; **wajib diisi** karena `UserSeeder` menolak nilai kosong. |
| `SEED_DIREKTUR_JABATAN` | `"Direktur / Pemilik"` | Label jabatan pada UI. |

Contoh baris `.env` yang paling sering diubah pada server uji HTTP (`http://IP:8000`):
```env
APP_ENV=production
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=sqlite
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=false
SEED_DIREKTUR_NAMA="Direktur Ira Stationery"
SEED_DIREKTUR_USERNAME=direktur
SEED_DIREKTUR_PASSWORD=isi-kata-sandi-yang-kuat
SEED_DIREKTUR_JABATAN="Direktur / Pemilik"
```
*(Ganti `APP_URL` ke `https://domain.anda` dan `SESSION_SECURE_COOKIE=true` jika sudah memakai HTTPS di belakang Nginx.)*

### 4. Generate App Key

```sh
php artisan key:generate --force
```
*(Flag `--force` menghindari konfirmasi interaktif saat `APP_ENV=production`.)*

### 5. Buat Berkas SQLite, Migrasi, dan Seeder Awal

```sh
touch database/database.sqlite
php artisan migrate --seed --force
```
*(Gunakan `--force` ketika `APP_ENV=production` agar migrasi dan seeder berjalan tanpa prompt konfirmasi.)*

### 6. Pasang Dependensi Frontend & Bangun Aset Vite

```sh
npm ci
npm run build
```
Perintah ini menghasilkan manifes dan aset produksi lokal pada `public/build/manifest.json`.

### 7. Atur Izin Tulis Direktori (Ubuntu)

SQLite menyimpan basis data sekaligus membuat berkas jurnal/lock di dalam direktori `database/`, dan Laravel menulis log serta cache tampilan ke `storage/` dan `bootstrap/cache/`. Jika dijalankan lewat web server (misalnya `www-data`), berikan kepemilikan dan izin tulis pada direktori tersebut:

```sh
sudo chown -R $USER:www-data storage bootstrap/cache database
sudo chmod -R 775 storage bootstrap/cache database
sudo chmod 664 database/database.sqlite
```

### 8. Menjalankan Aplikasi

- **Opsi A: Uji sementara dengan server bawaan Laravel** (cukup untuk uji fungsi cepat lewat HTTP; pastikan `SESSION_SECURE_COOKIE=false`):
  ```sh
  php artisan serve --host=0.0.0.0 --port=8000
  ```
  Buka `http://IP-SERVER:8000/login` dan masuk memakai `SEED_DIREKTUR_USERNAME` serta `SEED_DIREKTUR_PASSWORD`.

- **Opsi B: Produksi dengan Nginx + PHP-FPM (`php8.3-fpm`)**
  Simpan konfigurasi di `/etc/nginx/sites-available/spk-ira`:
  ```nginx
  server {
      listen 80;
      server_name domain-atau-ip-anda;
      root /var/www/spk-ira/public;

      index index.php;
      charset utf-8;

      location / {
          try_files $uri $uri/ /index.php?$query_string;
      }

      location ~ \.php$ {
          fastcgi_pass unix:/run/php/php8.3-fpm.sock;
          fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
          include fastcgi_params;
      }

      location ~ /\.(?!well-known).* {
          deny all;
      }
  }
  ```
  Aktifkan site dan muat ulang Nginx:
  ```sh
  sudo ln -s /etc/nginx/sites-available/spk-ira /etc/nginx/sites-enabled/
  sudo nginx -t
  sudo systemctl reload nginx
  ```
  Jika menggunakan TLS/HTTPS di Nginx atau reverse proxy (misalnya Certbot/Cloudflare), set `SESSION_SECURE_COOKIE=true` dan `APP_URL=https://...` di `.env`.

### 9. Verifikasi Cepat Setelah Setup

1. Login lewat `/login`.
2. Buka `/hasil` dan pastikan urutan prioritas serta nilai preferensi `V` bawaan simulasi v3 sesuai:
   - `#1` **A1** (Pengingat jadwal pengambilan): **`0,8010`**
   - `#2` **A3** (Harga grosir (rim dan karton)): **`0,5218`**
   - `#3` **A2** (Notifikasi stok menipis untuk admin): **`0,5154`**
   - `#4` **A5** (Rating dan ulasan produk): **`0,4757`**
   - `#5` **A4** (Laporan penjualan otomatis): **`0,2228`**
3. Bila memasang dependensi penuh (`composer install` tanpa `--no-dev`), verifikasi seluruh suite tes otomatis:
   ```sh
   php artisan test
   ```

---

## Perilaku `db:seed` Dua Kali & Reset Data Awal

- **Menjalankan `php artisan db:seed` dua kali:**
  - `UserSeeder` memakai `User::updateOrCreate(['username' => ...])`. Akun dengan `username` sama akan diperbarui (`nama`, `password`, `jabatan`) tanpa membuat akun ganda; apabila `SEED_DIREKTUR_USERNAME` diubah di `.env`, akan dibuat akun baru dengan username tersebut.
  - `WorkbookSimulasiSeeder` memakai `updateOrCreate` untuk sesi simulasi, 5 alternatif (`A1`-`A5`), 6 kriteria (`C1`-`C6`), 20 nilai skor, dan 6 skenario bawaan, serta menghapus lalu mengisi ulang 28 rincian tugas kerja untuk `A1`-`A5`.
  - Efeknya: **data bawaan v3 diperbarui ulang tanpa duplikasi**, tetapi **alternatif tambahan buatan pengguna (`A6`, dst.) maupun skenario bobot kustom tetap ada dan tidak dihapus** oleh `db:seed`.
- **Mengembalikan basis data benar-benar ke kondisi awal bersih:**
  ```sh
  php artisan migrate:fresh --seed --force
  ```
  *(Peringatan: `migrate:fresh` menghapus seluruh tabel SQLite termasuk data input manual, skenario kustom, dan sesi login aktif, lalu membangun ulang dari migrasi dan seeder v3.)*

---

## Jika Gagal (Pemecahan Masalah)

| No | Galat / Gejala | Penyebab & Solusi |
|---|---|---|
| 1 | `Permission denied` pada `storage/logs/laravel.log`, `bootstrap/cache`, atau `SQLSTATE[HY000]: General error: 8 attempt to write a readonly database` | User proses web (`www-data`) tidak punya izin tulis ke `storage/`, `bootstrap/cache/`, **folder `database/`**, atau berkas `database/database.sqlite`. Jalankan `chown` dan `chmod` seperti Langkah 7 di atas (pastikan folder `database/` ikut writable karena SQLite membuat berkas jurnal/lock). |
| 2 | `.env` belum lengkap (`No application encryption key has been specified` atau login terus kembali ke `/login` tanpa error / error `419 Page Expired`) | Pastikan `cp .env.example .env` dan `php artisan key:generate --force` sudah dijalankan. Jika login gagal/kembali ke `/login` saat memakai HTTP (`http://...`), cek `SESSION_SECURE_COOKIE`: pastikan nilainya `false` (bukan `true`). Setelah mengubah `.env`, jalankan `php artisan config:clear`. |
| 3 | `Vite manifest not found at: .../public/build/manifest.json` atau tampilan tanpa gaya CSS | Aset frontend belum dibangun. Pastikan Node.js `>= 20.19.0` / `>= 22.12.0` terpasang, lalu jalankan `npm ci` dan `npm run build`. |
| 4 | Seeder gagal: `RuntimeException: SEED_DIREKTUR_USERNAME dan SEED_DIREKTUR_PASSWORD wajib diisi di berkas .env...` | Salah satu variabel seeder masih kosong di `.env`. Isi `SEED_DIREKTUR_USERNAME` dan `SEED_DIREKTUR_PASSWORD` pada `.env`, jalankan `php artisan config:clear` bila konfigurasi sempat di-cache, lalu jalankan ulang `php artisan db:seed --force` (atau `php artisan migrate:fresh --seed --force`). |
| 5 | `Failed to listen on 0.0.0.0:8000` / `Address already in use` | Port `8000` sedang dipakai proses lain. Periksa dengan `ss -tulpn \| grep :8000`, hentikan proses lama, atau jalankan pada port lain misalnya `php artisan serve --host=0.0.0.0 --port=8080`. |

---

## Alur Fitur Fase 1

1. **Dashboard (`/dashboard`):** Ringkasan jumlah alternatif, kriteria & total bobot, status validasi, rekomendasi #1, dan indikator alur 6 langkah.
2. **Langkah 1 - Alternatif (`/alternatif`):** Tambah, edit, dan hapus alternatif fitur beserta penanda `khusus_admin` (mengunci skor `C3 = 1` otomatis; melepas penanda ini mengembalikan `C3` ke kondisi belum diisi dan menahan perhitungan TOPSIS sampai `C3` dinilai ulang). Alternatif baru dapat disimpan tanpa tugas (status `Belum Lengkap`), namun hasil TOPSIS ditahan hingga minimal 1 tugas kerja (`> 0` jam) dan seluruh skor terisi.
3. **Langkah 2 - Kriteria & Bobot (`/kriteria-bobot`):** Ubah bobot kriteria (`total = 100`, live counter, bobot `0` diizinkan dengan catatan `PERHATIAN`), serta edit nama, sumber penilai, alasan bobot, dan pedoman skor 1 sampai 5. *(Keputusan Fase 1: kode/atribut benefit-cost `C1`-`C6` tidak ditambah/hapus dari UI agar aturan `C3`, `C4`, `C5`, dan skenario bawaan tetap utuh.)*
4. **Langkah 3 - Input Skor (`/skor`):** Pengisian skor bulat 1 sampai 5 untuk kriteria `C1`, `C2`, `C3`, `C6` lengkap dengan pedoman skor, sumber penilai, dan alasan.
5. **Langkah 4 - Estimasi Biaya & Waktu (`/estimasi`):** Pengaturan parameter global (`tarif_per_jam`, `kapasitas_tim_per_minggu`, `ump_referensi`, `jam_kerja_per_bulan`, `anggaran_ilustrasi`), referensi tarif UMP otomatis, `biaya_non_sdm`, dan CRUD rincian tugas kerja untuk menghitung `C4` (biaya) dan `C5 = ROUNDUP(total_jam / kapasitas)` (waktu minggu).
6. **Langkah 5 - Hasil & Validasi (`/hasil`, `/validasi`):** Urutan prioritas TOPSIS lengkap dengan nilai preferensi `V`, bar proporsional, simulasi biaya kumulatif vs anggaran ilustrasi (dapat diubah langsung via `PUT /hasil/anggaran`), panel `Lihat langkah perhitungan` (7 tahap), mode cetak `@media print`, serta checklist 9 pemeriksaan aktif di `/validasi` (dari total 12 pemeriksaan workbook v3: #1-#8 aktif, #9-#11 berbasis log ditunda ke Fase 2, dan #12 total bobot skenario aktif pada nomor 9).
7. **Langkah 6 - Analisis Lanjutan (`/analisis/sensitivitas`, `/analisis/rank-reversal`, `/analisis/banding-saw`):** Perbandingan 7 skenario bobot + tambah/hapus skenario kustom *(keputusan Fase 1: tanpa fitur edit skenario kustom)* + 36 uji OAT, uji rank reversal penghapusan alternatif (normalisasi & ideal dihitung ulang tiap penghapusan), serta pembandingan metode SAW vs TOPSIS.

---

## Pemetaan 8 Sheet Workbook v3 ke Fitur Aplikasi (Fase 1)

| No | Nama Sheet Workbook v3 | Halaman / Fitur Aplikasi | Status |
|---|---|---|---|
| 1 | `Panduan` | Alur 6 langkah (`Stepper`, navigasi berurutan, dan `Dashboard`) | Selesai |
| 2 | `Data` | Indikator operasional, 174 log pesanan dummy, log kejadian, dan agregasi skor `C2`/`C3` otomatis | Ditunda ke Fase 2 *(penanda `khusus_admin` A2 & A4 sudah aktif)* |
| 3 | `Kriteria` | Daftar 6 kriteria, pedoman skor 1 sampai 5, dan pengaturan bobot total = 100 (`/kriteria-bobot`, `/kriteria-bobot/{id}/edit`) | Selesai |
| 4 | `Alternatif` | Kelola 5 alternatif (`/alternatif`), skor 1 sampai 5 + alasan (`/skor`), serta estimasi tugas/biaya/waktu `C4`/`C5` (`/estimasi`) | Selesai |
| 5 | `TOPSIS` | `TopsisEngine`, `DecisionSessionAssembler`, dan panel 7 langkah perhitungan pada `/hasil` | Selesai |
| 6 | `Hasil` | Urutan prioritas `/hasil`, bar `V`, simulasi & ubah anggaran, dan mode cetak `@media print` | Selesai *(ekspor PDF/Excel: Ditunda ke Fase 3)* |
| 7 | `Uji` | Skenario bobot, 36 uji OAT (`/analisis/sensitivitas`), pembanding SAW (`/analisis/banding-saw`), dan rank reversal (`/analisis/rank-reversal`) | Selesai |
| 8 | `Validasi` | Halaman `/validasi` & `DecisionMatrixValidator` (9 aktif: #1-#8 dan #12 menjadi #9; 3 pemeriksaan log #9-#11 ditunda ke Fase 2) serta 24 data uji (`ValidasiDataUjiTest`, `TopsisEngineTest`, dll.) | Selesai *(kecuali #9-#11 berbasis log Fase 2)* |

---

## Catatan Produksi

Sebelum menjalankan aplikasi pada lingkungan produksi atau server publik:

1. **Nonaktifkan mode debug dan tetapkan lingkungan produksi di `.env`:**
   ```env
   APP_ENV=production
   APP_DEBUG=false
   ```
2. **Atur `SESSION_SECURE_COOKIE` sesuai protokol akses (`HTTPS` vs `HTTP`):**
   - Jika situs sudah memakai **HTTPS** (`APP_URL=https://...`), aktifkan `SESSION_SECURE_COOKIE=true`.
   - Jika situs masih diakses via **HTTP** (`APP_URL=http://...`), **biarkan `SESSION_SECURE_COOKIE=false`** agar cookie sesi tidak ditolak browser saat login.
3. **Gunakan kata sandi kuat pada akun pengambil keputusan:** pastikan `SEED_DIREKTUR_PASSWORD` pada `.env` memakai kata sandi yang panjang, acak, dan berbeda dari nilai contoh pengembangan lokal.
4. **Pengamanan autentikasi bawaan (throttle memakai IP):** sistem menerapkan pembatasan percobaan masuk (`RateLimiter` maksimal 5 percobaan gagal per kombinasi `username` dan alamat IP klien via `$request->ip()` dalam 60 detik), regenerasi ID sesi setelah login berhasil (`session()->regenerate()`), serta proses keluar khusus metode `POST /logout` dengan verifikasi token CSRF dan invalidasi sesi.
5. **Konfigurasi Trusted Proxies di belakang proxy / load balancer:** karena pembatasan percobaan login membaca alamat IP melalui `$request->ip()`, pastikan daftar proxy tepercaya dikonfigurasi pada `bootstrap/app.php` menggunakan `$middleware->trustProxies(at: ...)` dengan IP proxy/subnet yang tepercaya (misalnya Nginx atau Cloudflare; hindari wildcard sembarangan kecuali sesuai arsitektur jaringan) apabila aplikasi berjalan di belakang reverse proxy, load balancer, atau CDN. Tanpa konfigurasi ini, `$request->ip()` akan terbaca sebagai IP proxy sehingga seluruh pengguna berbagi kuota throttle yang sama.
