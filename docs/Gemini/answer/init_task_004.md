Created UjiBobotRequest.php
Created UjiBobotController.php
Edited HasilController.php
Edited web.php

`UjiBobotRequest`, `UjiBobotController`, aksi `HasilController@cetak`, serta rute `/uji-bobot` dan `/hasil/cetak` telah selesai dibuat. Selanjutnya saya akan menyusun tampilan halaman Uji Perubahan Bobot, halaman Cetak Laporan Hasil yang siap cetak melalui browser, serta memperbarui navigasi.

Created index.blade.php
Created cetak.blade.php
Edited index.blade.php
Edited app.blade.php
Edited dashboard.blade.php

Tampilan halaman Uji Perubahan Bobot (`uji-bobot/index.blade.php`), halaman Cetak Laporan (`hasil/cetak.blade.php`), serta pembaruan navigasi telah selesai dibuat. Selanjutnya saya akan menyusun dan menjalankan pengujian otomatis `Tahap4Test` untuk memverifikasi fitur uji bobot sementara dan cetak laporan.

Created Tahap4Test.php
Ran run all tests including Tahap4Test

**Tahap 4** telah selesai dikerjakan dan diverifikasi. Seluruh tahapan (Tahap 1 s.d. Tahap 4) kini lengkap sesuai blueprint.

### Ringkasan Tahap 4

1. **Uji Perubahan Bobot Sementara (Admin & Penilai)**
   - Form Request: [UjiBobotRequest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Requests/UjiBobotRequest.php) (validasi bobot sementara angka `> 0` untuk tiap kriteria).
   - Controller & Tampilan: [UjiBobotController.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Controllers/UjiBobotController.php) dan [index.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/uji-bobot/index.blade.php).
     - Menampilkan bobot saat ini sebagai nilai awal dan menormalisasi total bobot uji menjadi `1,0000`.
     - Menjalankan simulasi TOPSIS melalui [TopsisService.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Services/TopsisService.php) menggunakan rata-rata nilai yang sama **tanpa menyimpan bobot sementara ke basis data** dan **tanpa mengubah bobot asli**.
     - Menampilkan **Peringkat Asli** dan **Peringkat Uji** secara berdampingan, lengkap dengan penanda `Naik`, `Turun`, atau `Tetap` pada tiap alternatif serta kesimpulan `"Peringkat Berubah"` / `"Peringkat Tidak Berubah"`.

2. **Cetak Laporan Hasil TOPSIS (Admin & Penilai)**
   - Controller & Tampilan: `HasilController@cetak` di [HasilController.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Controllers/HasilController.php) dan [cetak.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/hasil/cetak.blade.php).
   - Halaman laporan siap cetak (`@media print`) untuk mencetak atau menyimpan PDF langsung lewat fitur cetak browser (`window.print()`) tanpa paket atau layanan pihak ketiga.

3. **Rute, Navigasi & Pengujian Otomatis**
   - Rute `GET /uji-bobot`, `POST /uji-bobot`, dan `GET /hasil/cetak` terdaftar di [routes/web.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/routes/web.php).
   - Navigasi diperbarui di [app.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/layouts/app.blade.php), [dashboard.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/dashboard.blade.php), dan [hasil/index.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/hasil/index.blade.php).
   - Seluruh pengujian otomatis ([ExampleTest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/tests/Feature/ExampleTest.php), [Tahap2Test.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/tests/Feature/Tahap2Test.php), [Tahap3Test.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/tests/Feature/Tahap3Test.php), dan [Tahap4Test.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/tests/Feature/Tahap4Test.php)) lulus (`12 passed, 140 assertions`).

### Cara Menjalankan Aplikasi

```powershell
php artisan serve
```

Akun pengujian dari seeder (kata sandi: `password`):
- **Admin:** `admin`
- **Penilai:** `penilai1`, `penilai2`, `penilai3`