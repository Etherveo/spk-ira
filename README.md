# SPK Prioritas Pengembangan Fitur Website — Ira Stationery Gorontalo

Aplikasi web lokal **Sistem Pendukung Keputusan (SPK)** untuk menentukan prioritas pengembangan fitur pada website katalog & booking **Toko Online Ira Stationery Gorontalo** menggunakan metode **TOPSIS** (*Technique for Order of Preference by Similarity to Ideal Solution*).

- **Arah tugas:** Pengembangan
- **Antarmuka:** Bahasa Indonesia
- **Penyimpanan & Perhitungan:** Hasil perhitungan TOPSIS, bobot ternormalisasi, dan rata-rata nilai **tidak disimpan** ke basis data, melainkan dihitung ulang secara langsung setiap kali halaman dibuka (tanpa riwayat).

---

## Teknologi yang Digunakan

- **Framework:** Laravel 13 (PHP 8.3+)
- **Basis Data:** SQLite (`database/database.sqlite`)
- **Frontend:** Blade Templates + CSS/JavaScript native
- **Tanpa paket atau layanan pihak ketiga:** Tidak ada integrasi API eksternal, tidak ada paket PDF/UI tambahan (cetak PDF menggunakan fitur cetak browser).

---

## Fitur Utama

1. **Login / Logout & Pembatasan Peran**
   - Autentikasi berbasis `username` dan kata sandi (tanpa registrasi publik dan tanpa login pihak ketiga).
   - Dua peran internal toko: **Admin** dan **Penilai** (pembeli tidak ikut serta), dibatasi oleh middleware `CekPeran`.
2. **Kelola Akun Penilai (Admin)**
   - Admin dapat melihat daftar akun Penilai beserta status kelengkapan isian matriks (30 sel), menambah akun Penilai baru, mengubah data/kata sandi, dan menghapus akun Penilai.
3. **Input Bobot Kriteria (Admin)**
   - Admin memasukkan satu angka bobot final per kriteria (nilai `> 0`), misalnya rata-rata bobot dari ketiga penilai yang masing-masing membagi 100 poin.
   - Total bobot dinormalisasi otomatis menjadi `1` saat perhitungan.
4. **Input Nilai Matriks (Penilai) & Pantau Isian (Admin)**
   - **Penilai** mengisi dan memperbarui matriks **5 alternatif × 6 kriteria** miliknya sendiri.
   - **Admin** dapat melihat seluruh matriks isian dari tiap Penilai secara *read-only*.
   - Validasi input:
     - `C1`, `C2`, `C3`, `C6`: bilangan bulat `1–5`.
     - `C4` dan `C5`: angka `> 0`.
5. **Perhitungan TOPSIS**
   - Merata-ratakan nilai setiap sel dari seluruh penilai yang sudah mengisi.
   - Menampilkan peringatan apabila masih ada sel yang belum memiliki minimal satu nilai.
   - Menghitung matriks keputusan ($X$), pembagi dan normalisasi vektor ($R$), normalisasi terbobot ($Y$), solusi ideal positif ($A^+$) dan negatif ($A^-$), jarak ($D^+$, $D^-$), serta nilai preferensi ($V$) lalu mengurutkannya secara menurun.
6. **Halaman Hasil & Penjelasan**
   - Menampilkan peringkat prioritas fitur, tabel lengkap setiap tahapan perhitungan TOPSIS, serta **satu kalimat penjelasan ringkas otomatis** per alternatif yang menyebutkan kriteria terkuat dan terlemahnya berdasarkan kedekatan nilai terbobot ke solusi ideal.
7. **Uji Perubahan Bobot Sementara (Admin & Penilai)**
   - Memungkinkan pengguna mengubah bobot kriteria secara sementara (angka `> 0`) menggunakan matriks rata-rata nilai yang sama.
   - Menampilkan **Peringkat Asli** dan **Peringkat Uji** berdampingan dengan penanda status (`Naik`, `Turun`, atau `Tetap`) dan keterangan `"Peringkat Berubah"` atau `"Peringkat Tidak Berubah"`.
   - Bobot sementara **tidak disimpan** ke basis data dan **tidak mengubah** bobot asli.
8. **Cetak Laporan Hasil (Admin & Penilai)**
   - Menyediakan halaman laporan siap cetak (`/hasil/cetak`) yang dapat langsung dicetak atau disimpan sebagai PDF melalui dialog cetak browser (`window.print()`).

---

## Data Tetap: Alternatif & Kriteria

Alternatif dan kriteria bersifat **tetap** (diisi melalui seeder, tidak ada fitur tambah/ubah/hapus di antarmuka).

### Daftar Alternatif (5 Fitur)

| Kode | Nama Alternatif Fitur |
|---|---|
| **A1** | Pengingat jadwal pengambilan |
| **A2** | Notifikasi stok menipis untuk admin |
| **A3** | Pemeriksaan konsistensi nama & deskripsi produk |
| **A5** | Harga grosir |
| **A6** | Laporan penjualan otomatis |

> **Catatan:** Kode **A4 sengaja dikosongkan**. Penulisan kode dilakukan secara eksplisit di `AlternatifSeeder` dan tidak dinomori ulang atau diurutkan ulang secara otomatis.

### Daftar Kriteria (6 Kriteria)

| Kode | Kriteria | Tipe | Input Nilai |
|---|---|---|---|
| **C1** | Manfaat | Benefit | Skor 1–5 |
| **C2** | Urgensi | Benefit | Skor 1–5 |
| **C3** | Jumlah pengguna terdampak | Benefit | Skor 1–5 |
| **C4** | Biaya | Cost | Rupiah (estimasi, `> 0`) |
| **C5** | Waktu | Cost | Minggu (estimasi, `> 0`) |
| **C6** | Risiko teknis | Cost | Skor 1–5 (`5` = paling berisiko) |

---

## Cara Instalasi & Menjalankan Aplikasi

Pastikan **PHP (>= 8.3)** dengan ekstensi SQLite aktif dan **Composer** sudah terpasang di sistem Anda.

1. **Masuk ke direktori proyek dan pasang dependensi Composer:**
   ```sh
   composer install
   ```

2. **Siapkan berkas konfigurasi `.env` dan *application key*:**
   ```sh
   cp .env.example .env
   php artisan key:generate
   ```
   Pastikan pada `.env` koneksi basis data menggunakan SQLite:
   ```env
   DB_CONNECTION=sqlite
   ```

3. **Buat berkas basis data SQLite (jika belum ada):**
   - Windows (PowerShell):
     ```powershell
     New-Item -ItemType File -Path database\database.sqlite -Force
     ```
   - Linux / macOS:
     ```sh
     touch database/database.sqlite
     ```

4. **Jalankan migrasi dan seeder:**
   ```sh
   php artisan migrate:fresh --seed
   ```

5. **Jalankan server pengembangan lokal:**
   ```sh
   php artisan serve
   ```
   Buka browser dan akses `http://127.0.0.1:8000` (atau `http://localhost:8000`).

---

## Akun Default dari Seeder

`UserSeeder` membuat 4 akun internal awal dengan kata sandi default `password`:

| Peran | Nama | Username | Kata Sandi Default |
|---|---|---|---|
| **Admin** | Admin Ira Stationery | `admin` | `password` |
| **Penilai 1** | Penilai 1 (Pemilik Toko) | `penilai1` | `password` |
| **Penilai 2** | Penilai 2 (Pengelola Katalog) | `penilai2` | `password` |
| **Penilai 3** | Penilai 3 (Staf Operasional) | `penilai3` | `password` |

> **Peringatan Keamanan:** Segera ganti kata sandi default seluruh akun di atas sebelum aplikasi didemonstrasikan atau dikumpulkan. Admin dapat memperbarui kata sandi akun Penilai melalui menu **Kelola Akun**.

> **Catatan Data Pengujian:** `NilaiSeeder` mengisi 90 data nilai dummy (5 alternatif × 6 kriteria untuk ketiga Penilai) agar seluruh fitur dapat langsung diuji. Data dummy ini bersifat sementara dan akan diganti dengan dataset asli dari tim Ira Stationery Gorontalo.

---

## Alur Penggunaan Singkat per Peran

### 1. Peran Admin (`admin`)
1. Masuk ke sistem melalui halaman `/login`.
2. Buka menu **Kelola Akun** (`/akun`) jika perlu menambah, mengubah, atau menghapus akun Penilai.
3. Buka menu **Input Bobot** (`/bobot`) untuk memasukkan bobot final per kriteria (`> 0`).
4. Pantau isian matriks penilaian dari seluruh Penilai melalui menu **Isian Penilai** (`/penilaian`, *read-only*).
5. Buka **Hasil TOPSIS** (`/hasil`) untuk melihat peringkat prioritas, rincian langkah perhitungan, dan kalimat penjelasan tiap fitur.
6. Gunakan **Uji Bobot** (`/uji-bobot`) untuk simulasi perubahan bobot sementara, atau **Cetak Laporan** (`/hasil/cetak`) untuk mencetak/menyimpan PDF lewat browser.

### 2. Peran Penilai (`penilai`)
1. Masuk ke sistem menggunakan akun Penilai (`penilai1`, `penilai2`, atau `penilai3`).
2. Buka menu **Input Nilai** (`/penilaian`) untuk mengisi atau memperbarui matriks nilai 5 alternatif × 6 kriteria milik sendiri.
3. Buka **Hasil TOPSIS** (`/hasil`) untuk melihat peringkat prioritas dan penjelasan hasil perhitungan.
4. Gunakan **Uji Bobot** (`/uji-bobot`) untuk menguji pengaruh perubahan bobot secara sementara, dan **Cetak Laporan** (`/hasil/cetak`) untuk mencetak laporan hasil.

---

## Struktur Folder / Proyek

```text
app/
├── Http/
│   ├── Controllers/
│   │   ├── AkunController.php          # Kelola akun Penilai (Admin)
│   │   ├── BobotController.php         # Input bobot kriteria (Admin)
│   │   ├── HasilController.php         # Halaman hasil TOPSIS & cetak laporan
│   │   ├── LoginController.php         # Login, logout, dan dashboard
│   │   ├── PenilaianController.php     # Input nilai (Penilai) & read-only (Admin)
│   │   └── UjiBobotController.php      # Simulasi uji perubahan bobot sementara
│   ├── Middleware/
│   │   └── CekPeran.php                # Pembatasan akses berdasarkan peran (admin/penilai)
│   └── Requests/
│       ├── BobotRequest.php            # Validasi input bobot
│       ├── NilaiRequest.php            # Validasi matriks 5x6 nilai
│       └── UjiBobotRequest.php         # Validasi bobot sementara pada uji bobot
├── Models/
│   ├── Alternatif.php
│   ├── Kriteria.php
│   ├── Nilai.php
│   └── User.php
└── Services/
    └── TopsisService.php               # Rata-rata, hitung TOPSIS, peringkat, kalimat ringkas

database/
├── migrations/
│   ├── 0001_01_01_000000_create_users_table.php
│   ├── 0001_01_01_000001_create_cache_table.php
│   ├── 0001_01_01_000002_create_jobs_table.php
│   ├── 0001_01_01_000003_create_alternatif_table.php
│   ├── 0001_01_01_000004_create_kriteria_table.php
│   └── 0001_01_01_000005_create_nilai_table.php
└── seeders/
    ├── AlternatifSeeder.php
    ├── DatabaseSeeder.php
    ├── KriteriaSeeder.php
    ├── NilaiSeeder.php
    └── UserSeeder.php

resources/views/
├── akun/                               # index, create, edit
├── auth/                               # login
├── bobot/                              # index
├── hasil/                              # index, cetak
├── layouts/                            # app (layout utama & navigasi)
├── penilaian/                          # index (form Penilai & read-only Admin)
├── uji-bobot/                          # index
└── dashboard.blade.php

routes/
└── web.php                             # Grup rute umum, terautentikasi, admin, dan penilai

tests/
├── Feature/
│   ├── ExampleTest.php                 # Pengujian seeder, login/logout, dan middleware peran
│   ├── Tahap2Test.php                  # Pengujian kelola akun, input bobot, dan input nilai
│   ├── Tahap3Test.php                  # Pengujian perhitungan TOPSIS & halaman hasil
│   └── Tahap4Test.php                  # Pengujian uji perubahan bobot & cetak laporan
└── Unit/
    └── ExampleTest.php
```

---

## Cara Menjalankan Pengujian Otomatis

Untuk menjalankan seluruh rangkaian pengujian otomatis (PHPUnit menggunakan SQLite `:memory:` sesuai `phpunit.xml`):

```sh
php artisan test
```
