# Laporan Tahap 1: Fondasi Skema, SQLite Concurrency, Provisioning Service, & Isolasi Data

Tahap 1 selesai dikerjakan dan seluruh pengujian otomatis lulus tanpa mengubah rumus maupun nilai preferensi `V` studi kasus workbook v3 (`A1 = 0,8010`, `A3 = 0,5218`, `A2 = 0,5154`, `A5 = 0,4757`, `A4 = 0,2228`).

---

## Ringkasan Perubahan

1. **Migrasi Skema Aman untuk Data Eksisting:**
   - [2026_12_17_000001_add_user_id_and_mode_to_sesi_keputusan_table.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/database/migrations/2026_12_17_000001_add_user_id_and_mode_to_sesi_keputusan_table.php): menambahkan `user_id`, `mode`, `tujuan`, `biaya_kriteria_id`, serta indeks `sesi_user_mode_aktif_idx` (`['user_id', 'mode', 'is_aktif']`) pada tabel `sesi_keputusan`, disertai backfill otomatis untuk baris lama (`user_id IS NULL`) ke akun direktur.
   - [2026_12_17_000002_add_keterangan_to_kriteria_table.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/database/migrations/2026_12_17_000002_add_keterangan_to_kriteria_table.php): menambahkan kolom `keterangan` opsional pada tabel `kriteria`.
   - [2026_12_17_000003_add_welcome_seen_at_to_users_table.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/database/migrations/2026_12_17_000003_add_welcome_seen_at_to_users_table.php): menambahkan kolom `welcome_seen_at` pada tabel `users`.
2. **Konfigurasi SQLite & Kuota Akun:**
   - [config/database.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/config/database.php): mengaktifkan `busy_timeout = 5000`, `journal_mode = WAL`, dan `synchronous = NORMAL` dari `.env` untuk mendukung penulisan bersamaan SQLite.
   - [config/spk.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/config/spk.php) & [.env.example](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/.env.example): menambahkan `SPK_MAX_USERS=10` (opsi interim: menghitung seluruh akun di `users` termasuk akun direktur) serta `DB_SQLITE_*`.
3. **Model, `ProvisionSimulasiSession`, & Seeder:**
   - [User.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Models/User.php), [SesiKeputusan.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Models/SesiKeputusan.php), dan [Kriteria.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Models/Kriteria.php): menambahkan relasi kepemilikan `user_id`, guard `creating` agar `SesiKeputusan` tidak pernah dibuat tanpa pemilik, dan mengganti `SesiKeputusan::aktif()` global menjadi `SesiKeputusan::aktifUntuk(User $user, string $mode = 'studi_kasus')`.
   - [ProvisionSimulasiSession.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Services/ProvisionSimulasiSession.php): satu service pusat penyalin data simulasi v3 (`buatUntukUser`, `sinkronkanUntukDirektur`, `resetKeSimulasiAwal`, `buatSesiModularKosong`).
   - [WorkbookSimulasiSeeder.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/database/seeders/WorkbookSimulasiSeeder.php) & [UserSeeder.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/database/seeders/UserSeeder.php): memakai `ProvisionSimulasiSession` dan menandai `welcome_seen_at` untuk akun direktur hasil seeder.
4. **Mekanisme Isolasi Data (Scoped Route Binding):**
   - [AppServiceProvider.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Providers/AppServiceProvider.php): mendaftarkan `Route::bind` ter-scope (`sesi`, `alternatif`, `kriteria`, `tugas`, `skenario`) yang membatasi query berdasarkan `Auth::id()` dan langsung mengembalikan `404` bila ID milik pengguna lain.
   - [ResolvesActiveSession.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Controllers/Concerns/ResolvesActiveSession.php), [LoginController.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Controllers/LoginController.php), serta 4 `FormRequest` ([StoreAlternatifRequest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Requests/StoreAlternatifRequest.php), [StoreSkenarioBobotRequest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Requests/StoreSkenarioBobotRequest.php), [UpdateBobotRequest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Requests/UpdateBobotRequest.php), [UpdateSkorRequest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Requests/UpdateSkorRequest.php)): seluruhnya diarahkan ke `SesiKeputusan::aktifUntuk($user)`.

---

## Catatan Penyesuaian Tes & Hasil Uji

- **Penyesuaian tes eksisting:** memperbarui pemanggilan `SesiKeputusan::aktif()` ke `SesiKeputusan::aktifUntuk($user)` pada `DecisionSessionAssemblerTest`, `Tahap1FondasiTest`, `Tahap4InputCrudTest`, `Tahap5HasilValidasiTest`, dan `WorkbookSeederParityTest` (sekaligus menambah verifikasi salinan pengguna baru hasil `ProvisionSimulasiSession`).
- **Tes yang diedit setelah gagal sekali (`DataIsolationTest`):** pada run pertama, `test_pengguna_a_tidak_bisa_mengakses_atau_mengubah_data_pengguna_b_lewat_semua_route_ber_id` gagal karena daftar `Route::getRoutes()` juga memuat route bawaan Laravel 13 `storage/{path}` (`storage.local`). Yang salah adalah filter pada tesnya yang belum mengecualikan `storage/{path}` (bukan bug di kode aplikasi). Setelah mengecualikan `$uri === 'storage/{path}'`, seluruh route ber-ID aplikasi teruji mengembalikan `404` lintas akun.
- **Hasil `php artisan test --without-tty`:** **44 passed, 2824 assertions** (`15781 ms`).
- **Hasil `scan_dashes.py`:** **Total temuan: 0**.
- **Commit & Push:** dibuat commit khusus Tahap 1 pada `main` dan langsung di-push ke `origin main`. *(Tahap 1 tidak menambah maupun mengubah halaman Blade, sehingga audit Playwright/axe dijalankan mulai Tahap 2.)*

---

## Pertanyaan Terbuka yang Masih Tersisa (Belum Diputuskan)

1. **Batas 10 akun (`SPK_MAX_USERS=10`):** apakah batas menghitung akun direktur hasil seeder (opsi interim aktif) atau hanya akun pendaftar baru?
2. **Kebijakan kata sandi final & retensi log:** opsi interim memakai minimal 8 karakter dengan huruf dan angka, serta retensi log 30 hari.
3. **Perintah CLI hapus akun & prune akun tidak aktif:** belum dikerjakan sambil menunggu keputusan.
4. **Batas maksimum alternatif & kriteria per sesi modular:** perlu tidaknya batas atas demi performa & kenyamanan UI.
