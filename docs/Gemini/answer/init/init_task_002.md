Created BobotRequest.php
Created NilaiRequest.php

`BobotRequest` dan `NilaiRequest` telah selesai dibuat dengan aturan validasi sesuai blueprint. Selanjutnya saya akan membuat `AkunController`, `BobotController`, dan `PenilaianController` serta memperbarui grup rute di `routes/web.php`.

Created AkunController.php
Created BobotController.php
Created PenilaianController.php
Edited web.php

`AkunController`, `BobotController`, `PenilaianController`, serta pembaruan rute di `routes/web.php` telah selesai dibuat. Selanjutnya saya akan menyusun tampilan Blade untuk pengelolaan akun penilai, input bobot kriteria, dan matriks penilaian.

Created index.blade.php
Created create.blade.php
Created edit.blade.php
Created index.blade.php
Created index.blade.php

Tampilan Blade untuk pengelolaan akun (`akun/index`, `akun/create`, `akun/edit`), input bobot (`bobot/index`), dan matriks penilaian (`penilaian/index`) telah selesai dibuat. Selanjutnya saya akan menambahkan `NilaiSeeder` untuk data dummy pengujian serta memperbarui menu navigasi di layout dan dashboard.

Created NilaiSeeder.php
Edited DatabaseSeeder.php
Edited app.blade.php
Edited dashboard.blade.php
Edited index.blade.php
Edited index.blade.php
Edited app.blade.php
Edited app.blade.php
Created Tahap2Test.php

`NilaiSeeder`, pembaruan navigasi, serta berkas pengujian otomatis `Tahap2Test` telah selesai dibuat. Selanjutnya saya akan menjalankan ulang migrasi dan seeder pada SQLite serta mengeksekusi seluruh pengujian otomatis untuk memverifikasi Tahap 2.

Ran seed database and run all tests

**Tahap 2** telah selesai dikerjakan dan diverifikasi.

### Ringkasan Tahap 2

1. **Kelola Akun Penilai (Khusus Admin)**
   - Controller: [AkunController.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Controllers/AkunController.php) (daftar akun penilai beserta status kelengkapan 30 sel penilaian, tambah akun, ubah akun, hapus akun, dengan proteksi agar akun Admin tidak dapat dihapus/diubah perannya).
   - Tampilan: [index.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/akun/index.blade.php), [create.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/akun/create.blade.php), dan [edit.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/akun/edit.blade.php).

2. **Input Bobot Kriteria (Khusus Admin)**
   - Form Request: [BobotRequest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Requests/BobotRequest.php) (validasi angka `> 0` untuk tiap kriteria).
   - Controller & Tampilan: [BobotController.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Controllers/BobotController.php) dan [index.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/bobot/index.blade.php). Bobot asli disimpan di tabel `kriteria`, sedangkan bobot ternormalisasi ($\sum w_j = 1$) dihitung secara dinamis saat halaman dibuka tanpa disimpan ke basis data.

3. **Input Nilai (Penilai) & Tampilan Read-Only (Admin)**
   - Form Request: [NilaiRequest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Requests/NilaiRequest.php) (validasi matriks 5 alternatif × 6 kriteria: `C1`, `C2`, `C3`, `C6` bilangan bulat `1–5`; `C4` dan `C5` angka `> 0`).
   - Controller & Tampilan: [PenilaianController.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Controllers/PenilaianController.php) dan [index.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/penilaian/index.blade.php).
     - **Penilai** melihat dan mengisi/memperbarui matriks nilainya sendiri.
     - **Admin** melihat seluruh matriks isian dari tiap Penilai secara *read-only*.

4. **Seeder Nilai Dummy & Pengujian**
   - [NilaiSeeder.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/database/seeders/NilaiSeeder.php) mengisi data dummy awal (5 alternatif × 6 kriteria untuk ketiga Penilai = 90 sel) agar aplikasi langsung siap diuji.
   - Pengujian otomatis di [Tahap2Test.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/tests/Feature/Tahap2Test.php) (`6 passed, 61 assertions`).

Silakan konfirmasi jika sudah sesuai untuk lanjut ke **Tahap 3 (perhitungan TOPSIS + halaman hasil & penjelasan)**.