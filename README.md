# SPK Prioritas Pengembangan Fitur Website Ira Stationery Gorontalo

Aplikasi web **Sistem Pendukung Keputusan (SPK)** berbasis **Laravel 13 + SQLite** menggunakan metode **TOPSIS** (*Technique for Order of Preference by Similarity to Ideal Solution*) dengan alur murni **Alternatif -> Kriteria -> Bobot Kriteria -> Input Skor (Skala Label 1 sampai 5) -> Hasil**.

Aplikasi dilengkapi contoh bawaan studi kasus penentuan prioritas fitur website **Toko Online Ira Stationery Gorontalo** (5 alternatif fitur x 5 kriteria berlabel) beserta analisis sensitivitas (OAT otomatis), pembanding metode SAW, dan uji Rank Reversal. Setiap akun pengguna memiliki ruang kerja terisolasi agar beberapa penguji dapat mencoba skenario masing-masing tanpa saling bertabrakan.

---

## Teknologi & Arsitektur

- **Backend:** PHP `>= 8.3`, Laravel 13 (`^13.17`), SQLite (`database/database.sqlite`), pure domain services pada `app/Domain/Decision/`.
- **Frontend:** Blade Templates dengan komponen Design System bersama (`resources/views/components/x-*`), Tailwind CSS v4 + Vite 8 (100% aset lokal tanpa CDN/font eksternal).
- **Autentikasi & Isolasi Akun:** Setiap pengguna memiliki akun (`username` + kata sandi tanpa email, registrasi melalui `/daftar` dengan kuota maksimal `SPK_MAX_USERS=10`) dan ruang kerja terisolasi (`user_id` pada `sesi_keputusan`), sehingga pengujian paralel oleh beberapa teman tidak saling memengaruhi. Sumber penilai studi kasus tetap dicatat sebagai teks.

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
| `SPK_MAX_USERS` | `10` | Batas maksimal total akun terdaftar (dicek atomik saat pendaftaran di `/daftar`). |
| `DB_SQLITE_BUSY_TIMEOUT` | `5000` | Waktu tunggu lock SQLite (milidetik) untuk penulisan bersamaan. |
| `DB_SQLITE_JOURNAL_MODE` | `WAL` | Mode jurnal SQLite agar pembacaan dan penulisan paralel lebih lancar. |
| `DB_SQLITE_SYNCHRONOUS` | `NORMAL` | Pengaturan sinkronisasi jurnal SQLite. |
| `LOG_STACK` | `daily` | Saluran log utama (`daily` memutar berkas per tanggal). |
| `LOG_DAILY_DAYS` | `30` | Lama penyimpanan (hari) log aplikasi harian (`storage/logs/laravel-*.log`). |
| `LOG_AUDIT_DAYS` | `30` | Lama penyimpanan (hari) log audit autentikasi dan sesi (`storage/logs/audit-*.log`). |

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
2. Buka sesi contoh Ira Stationery (`/dashboard` -> klik **Lihat Hasil** pada sesi simulasi bawaan) dan pastikan urutan prioritas serta nilai preferensi `V` untuk 5 kriteria (bobot usulan interim `25 / 30 / 25 / 10 / 10`) sesuai hitung manual TOPSIS:
   - `#1` **A1** (Pengingat jadwal pengambilan): **`0,7829`**
   - `#2` **A2** (Notifikasi stok menipis untuk admin): **`0,7035`**
   - `#3` **A3** (Harga grosir (rim dan karton)): **`0,6136`**
   - `#4` **A5** (Rating dan ulasan produk): **`0,3936`**
   - `#5` **A4** (Laporan penjualan otomatis): **`0,2578`**
3. Bila memasang dependensi penuh (`composer install` tanpa `--no-dev`), verifikasi seluruh suite tes otomatis:
   ```sh
   php artisan test
   ```

---

## Perilaku `db:seed` Dua Kali & Reset Data Awal

- **Menjalankan `php artisan db:seed` dua kali:**
  - `UserSeeder` memakai `User::updateOrCreate(['username' => ...])`. Akun dengan `username` sama akan diperbarui (`nama`, `password`, `jabatan`) tanpa membuat akun ganda; apabila `SEED_DIREKTUR_USERNAME` diubah di `.env`, akan dibuat akun baru dengan username tersebut.
  - `WorkbookSimulasiSeeder` memanggil `ProvisionSimulasiSession::sinkronkanUntukDirektur()` yang memperbarui sesi simulasi (`is_simulasi = true`) milik akun direktur ke contoh 5 alternatif (`A1`-`A5`), 5 kriteria berlabel (`C1`-`C5`), dan 25 sel skor `1..5` (plus `basis_angka` rujukan untuk `C3` Biaya dan `C4` Waktu).
  - Sesi lain buatan pengguna tetap aman dan tidak dihapus oleh `db:seed`.
- **Mengembalikan basis data benar-benar ke kondisi awal bersih:**
  ```sh
  php artisan migrate:fresh --seed --force
  ```
  *(Peringatan: `migrate:fresh` menghapus seluruh tabel SQLite termasuk akun pendaftar tambahan, sesi buatan pengguna, dan sesi login aktif, lalu membangun ulang migrasi dan seeder contoh 5 kriteria.)*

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

## Alur Tunggal Aplikasi (5 Langkah Murni TOPSIS)

Seluruh pengguna memakai satu alur yang sama baik untuk menyusun kasus baru dari nol maupun mencoba contoh Ira Stationery:

1. **Dashboard (`/dashboard`) & Panduan (`/selamat-datang`):**
   - Daftar sesi keputusan milik akun yang sedang login (membuat sesi baru kosong, menekan **Muat Contoh Ira Stationery** untuk mengisi data contoh secara deterministik, menduplikat sesi, mengganti nama/tujuan, atau menghapus sesi).
2. **Langkah 1 - Alternatif (`/sesi/{sesi}/alternatif`):**
   - Input kandidat alternatif cukup dengan **Nama Alternatif** (unik per sesi) dan **Keterangan Opsional**. Kode `A1`, `A2`, ... dibuat otomatis oleh sistem. Minimal dibutuhkan 2 alternatif.
3. **Langkah 2 - Kriteria & Skala Label (`/sesi/{sesi}/kriteria`):**
   - Input kriteria (minimal 2 kriteria, kode `C1`, `C2`, ... otomatis), pilih sifat **Benefit** atau **Cost**, serta pilih preset 5 label skor atau sesuaikan teks labelnya. Kolom `Satuan` dan `Keterangan` bersifat opsional (boleh kosong).
   - **Arah label ditegaskan di UI:** pada **Benefit**, skor `5` berarti paling baik (`Sangat Bermanfaat` s.d. `1 Tidak Bermanfaat`); pada **Cost**, skor `5` berarti paling buruk (`Sangat Mahal` / `Sangat Lama` / `Sangat Berisiko`) dan `1` berarti paling baik (`Sangat Murah` / `Sangat Cepat` / `Sangat Aman`).
4. **Langkah 3 - Bobot Kriteria (`/sesi/{sesi}/bobot`):**
   - Isi bobot kepentingan tiap kriteria (`>= 0`) dengan indikator total live menuju tepat `100`. Tersedia tombol **Normalisasi Otomatis ke 100**. Bobot `0` diizinkan dengan peringatan bahwa kriteria tersebut tidak memengaruhi peringkat.
5. **Langkah 4 - Input Skor Berlabel (`/sesi/{sesi}/skor`):**
   - Pengisian dilakukan melalui **dropdown 5 opsi berlabel** per kriteria (tampil sebagai kartu per alternatif pada layar HP `< 768px` dan tabel pada layar lebih lebar).
   - Untuk kriteria dengan rentang numerik seperti **Biaya (`Rupiah`)** dan **Waktu (`Minggu`)**, tersedia kolom opsional **Basis Angka** pendamping yang memberi saran skor label secara deterministik (`Terapkan Saran`). Yang masuk perhitungan TOPSIS tetap skor label `1` sampai `5`.
6. **Langkah 5 - Ringkasan, Hasil TOPSIS, & Analisis Lanjutan (`/sesi/{sesi}/ringkasan`, `/hasil`, `/analisis/*`):**
   - Halaman ringkasan memudahkan pengecekan seluruh alternatif, bobot, dan matriks skor beserta jalan pintas edit sebelum melihat hasil.
   - Halaman hasil menampilkan peringkat utama, bar proporsional `V`, penegasan bahwa `V` (`0` sampai `1`) bukan persen dan bukan peluang, peringatan apabila selisih `V < 0,02`, penjelasan kalimat sederhana mengapa peringkat #1 unggul dan peringkat bawah tertinggal, rincian 6 langkah perhitungan buka-tutup (`X`, `R`, `Y`, `A+/A-`, `D+/D-`, `V`), serta mode cetak `@media print`.
   - Tersedia 3 halaman analisis baca setelah hasil: **Sensitivitas Ubah Satu Bobot Otomatis (OAT)** (`-50%`, `-25%`, `-10%`, `+10%`, `+25%`, `+50%`), **Uji Rank Reversal** (`N - 1`), dan **Pembanding SAW vs TOPSIS**.

---

## Set 5 Kriteria Contoh Ira & Verifikasi Silang terhadap Excel

Set contoh Ira Stationery memakai 5 kriteria dengan rentang basis numerik deterministik berikut:

| Kode | Kriteria | Sifat | Bobot Usulan (Interim) | Skala Label 1 sampai 5 |
|---|---|---|---|---|
| `C1` | Manfaat | Benefit | `25` | `5` Sangat Bermanfaat s.d. `1` Tidak Bermanfaat |
| `C2` | Urgensi kebutuhan | Benefit | `30` | `5` Sangat Mendesak s.d. `1` Tidak Mendesak |
| `C3` | Biaya pengembangan | Cost | `25` | `1` Sangat Murah (`<= Rp 2 jt`), `2` Murah (`<= Rp 4 jt`), `3` Sedang (`<= Rp 6 jt`), `4` Mahal (`<= Rp 8 jt`), `5` Sangat Mahal (`> Rp 8 jt`) |
| `C4` | Waktu pengembangan | Cost | `10` | `1` Sangat Cepat (`<= 1 mgg`), `2` Cepat (`<= 2 mgg`), `3` Sedang (`<= 3 mgg`), `4` Lama (`<= 4 mgg`), `5` Sangat Lama (`> 4 mgg`) |
| `C5` | Risiko teknis | Cost | `10` | `1` Sangat Aman s.d. `5` Sangat Berisiko |

**Cara memverifikasi perhitungan web dengan Excel:**
1. Salin matriks skor bulat `1..5` (kolom `C1`..`C5`, baris `A1`..`A5`) yang tampil pada bagian **Langkah 1: Matriks Keputusan (X)** di halaman `/sesi/{sesi}/hasil` ke Excel.
2. Pada contoh Ira Stationery, matriks `X` yang masuk perhitungan TOPSIS adalah:
   - `A1`: `[4, 4, 2, 2, 4]` -> `V = 0,7829` (Peringkat `#1`)
   - `A2`: `[4, 3, 2, 2, 2]` -> `V = 0,7035` (Peringkat `#2`)
   - `A3`: `[5, 3, 3, 3, 4]` -> `V = 0,6136` (Peringkat `#3`)
   - `A5`: `[3, 2, 3, 3, 3]` -> `V = 0,3936` (Peringkat `#4`)
   - `A4`: `[3, 3, 5, 4, 3]` -> `V = 0,2578` (Peringkat `#5`)
3. Hitung di Excel memakai rumus normalisasi vektor `r_ij = x_ij / SQRT(SUMSQ(kolom_j))`, terbobot `y_ij = (bobot_j / 100) * r_ij`, solusi ideal `A+`/`A-` (`MAX`/`MIN` untuk Benefit, `MIN`/`MAX` untuk Cost), jarak Euclidean `D+`/`D-`, dan `V = D- / (D+ + D-)`. Cocokkan angka setiap langkah dengan panel **Lihat rincian 6 langkah perhitungan TOPSIS** di halaman hasil.

---

## Akun Pengguna, Pendaftaran, & Isolasi Data

1. **Pendaftaran (`/daftar`) dan Tombol Tampil/Sembunyi Sandi:**
   - Pengguna baru dapat mendaftar memakai `username` (huruf kecil, angka, `-`, `_`, panjang 3 sampai 30 karakter) dan kata sandi (kebijakan interim: minimal 8 karakter dengan huruf dan angka) tanpa perlu surel ataupun kode undangan.
   - Kolom kata sandi pada `/login` dan `/daftar` dilengkapi tombol *eye toggle* aksesibel keyboard untuk menampilkan atau menyembunyikan ketikan tanpa mengirim formulir.
   - Pendaftaran dibatasi kuota maksimal `SPK_MAX_USERS` (default `10` akun, termasuk `direktur` hasil seed) di dalam transaksi database agar aman dari pendaftaran bersamaan, serta dilindungi rate limiter per IP (maksimal 5 percobaan gagal per 600 detik).
   - Belum ada fitur lupa kata sandi; pemilik akun perlu menyimpan kredensialnya.
2. **Panduan Awal (`/selamat-datang`) & Data Terisolasi:**
   - Akun yang baru mendaftar tidak langsung dipaksa masuk ke data contoh. Pengguna diarahkan ke `/selamat-datang` untuk memahami alur 5 langkah TOPSIS, lalu dapat memilih **Muat Contoh Ira Stationery** atau membuat sesi baru dari nol di `/dashboard`.
   - Setiap akun memiliki salinan sesi keputusan tersendiri yang terisolasi via *scoped route binding* di `AppServiceProvider`, sehingga akses lintas pengguna ke route ber-ID selalu mengembalikan `404`.

---

## Cara Membaca Log Aplikasi & Log Audit

Aplikasi menulis dua log harian dengan retensi bawaan 30 hari:

1. **Log Aplikasi Harian (`storage/logs/laravel-YYYY-MM-DD.log`):**
   - Pengecualian server tak terduga (kode status `500`) dicatat lengkap bersama *stack trace*, `user_id`, `url`, `method`, dan kode referensi unik berformat `ERR-YYYYMMDD-XXXXXX`.
   - Saat pengguna melihat halaman error `500` berbahasa Indonesia dan melaporkan kode `ERR-...`, cari kode tersebut di berkas harian tanggal bersangkutan:
     ```sh
     grep "ERR-20261217" storage/logs/laravel-2026-12-17.log
     ```
2. **Log Audit Autentikasi & Sesi (`storage/logs/audit-YYYY-MM-DD.log`):**
   - Mencatat peristiwa `login.success`, `login.failed`, `login.throttled`, `logout`, `register.success`, `register.quota_exceeded`, `register.throttled`, `sesi.created`, `sesi.contoh_ira_loaded`, `sesi.duplicated`, dan `sesi.deleted` beserta `user_id`, `username`, `ip`, `method`, dan `url`.
   - `AuditLogger` menyaring kolom `password`, `password_confirmation`, dan `token` sehingga kata sandi tidak pernah tercatat ke dalam log.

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
