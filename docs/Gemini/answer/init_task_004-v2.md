Tidak ada tes yang dihapus atau digabung. Angka yang saya cantumkan di akhir tiap tahap adalah **angka kumulatif** dari perintah `php artisan test` (yang menjalankan seluruh berkas tes yang sudah ada hingga tahap tersebut), bukan jumlah tes pada satu berkas baru saja.

### 1. Rincian Jumlah Tes & Assertion per Berkas

| Berkas Tes | Tahap Dibuat | Jumlah Method Tes | Jumlah Assertion | Daftar Method Tes |
|---|---|---:|---:|---|
| [tests/Unit/ExampleTest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/tests/Unit/ExampleTest.php) | Bawaan Laravel (Tahap 1) | 1 | 1 | `test_that_true_is_true` |
| [tests/Feature/ExampleTest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/tests/Feature/ExampleTest.php) | Tahap 1 | 2 | 26 | `test_seeder_membuat_data_awal_sesuai_blueprint`, `test_login_logout_dan_pembatasan_peran_berfungsi` |
| [tests/Feature/Tahap2Test.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/tests/Feature/Tahap2Test.php) | Tahap 2 | 3 | 34 | `test_admin_dapat_mengelola_akun_penilai`, `test_admin_dapat_menginput_bobot_dan_validasi_berfungsi`, `test_penilai_dapat_input_nilai_dengan_validasi_dan_admin_hanya_readonly` |
| [tests/Feature/Tahap3Test.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/tests/Feature/Tahap3Test.php) | Tahap 3 | 3 | 58 | `test_perhitungan_topsis_dan_penjelasan_otomatis_akurat`, `test_admin_dan_penilai_dapat_melihat_halaman_hasil`, `test_peringatan_muncul_jika_ada_sel_yang_belum_terisi` |
| [tests/Feature/Tahap4Test.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/tests/Feature/Tahap4Test.php) | Tahap 4 | 3 | 21 | `test_uji_perubahan_bobot_menampilkan_perbandingan_tanpa_mengubah_database`, `test_validasi_uji_bobot_menolak_angka_nol_atau_negatif`, `test_admin_dan_penilai_dapat_mengakses_halaman_cetak_laporan` |
| **Total Keseluruhan** | **Tahap 1–4** | **12** | **140** | |

---

### 2. Perhitungan Kumulatif per Tahap (`php artisan test`)

- **Akhir Tahap 1:** `1 + 2` = **3 tes** (`1 + 26` = **27 assertion**)
- **Akhir Tahap 2:** `3 (Tahap 1) + 3 (Tahap 2)` = **6 tes** (`27 + 34` = **61 assertion**)
- **Akhir Tahap 3:** `6 (Tahap 1–2) + 3 (Tahap 3)` = **9 tes** (`61 + 58` = **119 assertion**)
- **Akhir Tahap 4:** `9 (Tahap 1–3) + 3 (Tahap 4)` = **12 tes** (`119 + 21` = **140 assertion**)