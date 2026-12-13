Created TopsisService.php

`TopsisService` telah selesai dibuat untuk menghitung rata-rata nilai per sel, seluruh tahapan TOPSIS, pemeringkatan, dan kalimat penjelasan otomatis per alternatif. Selanjutnya saya akan membuat `HasilController`, rute `/hasil`, tampilan halaman hasil & langkah perhitungan, serta memperbarui menu navigasi.

Created HasilController.php
Edited web.php
Edited web.php
Created index.blade.php
Edited app.blade.php
Edited dashboard.blade.php

`HasilController`, rute `/hasil`, tampilan `resources/views/hasil/index.blade.php`, serta pembaruan menu navigasi telah selesai dibuat. Selanjutnya saya akan menyusun dan menjalankan pengujian otomatis `Tahap3Test` untuk memverifikasi keakuratan perhitungan TOPSIS dan halaman hasil.

Created Tahap3Test.php
Ran run all feature and unit tests

**Tahap 3** telah selesai dikerjakan dan diverifikasi.

### Ringkasan Tahap 3

1. **Layanan Perhitungan TOPSIS ([TopsisService.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Services/TopsisService.php))**
   - `rataRata()`: merata-ratakan nilai per sel (5 alternatif × 6 kriteria = 30 sel) dari seluruh penilai yang sudah mengisi, sekaligus memvalidasi kelengkapan setiap sel.
   - `hitung(?array $bobotOpsional = null)`: menjalankan seluruh langkah metode TOPSIS secara dinamis saat halaman dibuka tanpa menyimpan hasil ke basis data:
     1. Matriks Keputusan ($X$) dan pembagi normalisasi vektor ($\sqrt{\sum x_{ij}^2}$)
     2. Normalisasi Vektor ($R$)
     3. Normalisasi Terbobot ($Y = w_j \cdot r_{ij}$) dengan total bobot ternormalisasi $\sum w_j = 1$
     4. Solusi Ideal Positif ($A^+$) dan Solusi Ideal Negatif ($A^-$) sesuai tipe kriteria (`Benefit` vs `Cost`)
     5. Jarak ke Solusi Ideal Positif ($D_i^+$) dan Negatif ($D_i^-$)
     6. Nilai Preferensi ($V_i = \frac{D_i^-}{D_i^+ + D_i^-}$)
   - `peringkat()` & `kalimatRingkas()`: mengurutkan alternatif secara menurun berdasarkan $V_i$ dan menyusun satu kalimat penjelasan otomatis per alternatif yang memuat kriteria terkuat dan kriteria terlemah berdasarkan kedekatan nilai terbobotnya ke solusi ideal.
   - Menerima parameter opsional `$bobotOpsional` untuk digunakan pada fitur **Uji Perubahan Bobot** di Tahap 4.

2. **Controller, Rute, dan Halaman Hasil & Penjelasan**
   - Controller: [HasilController.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Controllers/HasilController.php) dan rute `GET /hasil` di [routes/web.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/routes/web.php) (dapat diakses oleh **Admin** maupun **Penilai** sesuai blueprint).
   - Tampilan: [index.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/hasil/index.blade.php) menampilkan:
     - Peringatan kelengkapan data apabila masih ada sel yang belum memiliki minimal satu nilai.
     - Tabel Peringkat Prioritas Pengembangan Fitur beserta kalimat penjelasan ringkas tiap alternatif.
     - Rincian seluruh tabel tahapan perhitungan TOPSIS (Langkah 1 s.d. Langkah 6).
   - Pengujian otomatis di [Tahap3Test.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/tests/Feature/Tahap3Test.php) (`9 passed, 119 assertions`).

Silakan konfirmasi jika sudah sesuai untuk lanjut ke **Tahap 4 (uji perubahan bobot + cetak laporan)**.