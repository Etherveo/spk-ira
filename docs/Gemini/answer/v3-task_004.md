Ran list migrations, models, controllers, providers, and robots.txt
Analyzed database.php:L1-184
Analyzed logging.php:L1-140
Analyzed User.php:L1-33
Analyzed SesiKeputusan.php:L1-63
Analyzed AppServiceProvider.php:L1-24
Analyzed robots.txt:L1-2
Analyzed 0001_01_01_000000_create_users_table.php:L1-42
Analyzed 0001_01_01_000003_create_sesi_keputusan_table.php:L1-36
Analyzed AlternatifController.php:L1-220
Analyzed EstimasiController.php:L1-146
Analyzed KriteriaBobotController.php:L1-108
Analyzed SkorController.php:L1-99
Analyzed AnalisisController.php:L1-174
Analyzed ResolvesActiveSession.php:L1-21
Analyzed HasilController.php:L1-48
Ran find every call to SesiKeputusan::aktif() across app, routes, and database
Ran inspect FormRequests for session/scoping references
Ran find all SesiKeputusan::aktif occurrences recursively
Analyzed console.php:L1-8
Analyzed DesignSystemComplianceTest.php:L1-150
Ran verify foreign keys, cascades, and unique indexes on child tables

Berikut rencana **Fase Baru: Akun per Pengguna dengan Data Terisolasi**. Belum ada berkas yang diubah; seluruh rancangan disusun dari pembacaan kode saat ini tanpa mengubah logika engine TOPSIS pada `app/Domain/Decision/`.

---

### 1. Perubahan Skema (Migrasi Aman untuk Data Eksisting)

Seluruh tabel anak (`alternatif`, `kriteria`, `nilai_skor`, `estimasi_tugas`, `skenario_bobot`) saat ini sudah memiliki `cascadeOnDelete()` dan indeks unik per `sesi_keputusan_id`, sehingga multi-pengguna dan multi-sesi per pengguna tidak menimbulkan konflik indeks. Dua migrasi baru yang aman untuk basis data yang sudah berisi data:

1. **`add_user_id_to_sesi_keputusan_table`:**
   - Menambahkan `user_id` (`foreignId('user_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete()`) dan indeks `['user_id', 'is_aktif']`.
   - **Backfill aman:** di dalam `up()`, seluruh baris `sesi_keputusan` yang sudah ada (`user_id IS NULL`) diisi dengan `id` akun direktur (berdasarkan `config('spk.seed.username')`, fallback ke user pertama di `users`). Setelah tidak ada nilai `NULL`, kolom diubah menjadi `NOT NULL` (bila tabel `users` kosong pada kondisi uji khusus, constraint `NOT NULL` tetap aman karena `sesi_keputusan` juga kosong).
   - Menambahkan relasi `User::sesiKeputusan(): HasMany` dan `SesiKeputusan::user(): BelongsTo` (siap untuk banyak sesi per pengguna pada modul TOPSIS fleksibel mendatang; saat ini 1 sesi aktif per pengguna).
2. **`add_activity_and_welcome_to_users_table`:**
   - Menambahkan `welcome_seen_at` (`timestamp('welcome_seen_at')->nullable()`) agar akun baru hasil registrasi diarahkan ke halaman sambutan `/selamat-datang` (akun direktur hasil seed dapat langsung diset terisi namun tetap bisa membuka `/selamat-datang` kapan saja).
   - Menambahkan `last_active_at` (`timestamp('last_active_at')->nullable()->index()`) untuk melacak aktivitas terakhir *(bagian usulan #1 untuk perintah pembersihan akun tidak aktif; dapat dihilangkan bila usulan prune dibatalkan)*.

---

### 2. Peta Route & Mekanisme Scoping (Anti-Terlewat)

#### Mekanisme Scoping yang Dipilih: Scoped Route Model Binding + Resolusi Sesi Berbasis `Auth::user()`

- **Mekanisme utama:** daftarkan explicit scoped binding (`Route::bind`) di [AppServiceProvider.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Providers/AppServiceProvider.php) untuk parameter `alternatif`, `kriteria`, `tugas`, dan `skenario`, yang membatasi query hanya pada sesi aktif milik `Auth::user()` (`whereHas('sesiKeputusan', ...)` atau `whereHas('alternatif.sesiKeputusan', ...)`). Bila ID tidak dimiliki pengguna yang login, Laravel langsung mengembalikan **`404 Not Found`** sebelum `FormRequest` maupun controller dieksekusi.
- **Alasan memilih ini dibanding Policy saja atau Global Scope:**
  - Policy saja rawan terlewat bila ada method controller baru yang lupa memanggil `$this->authorize(...)`. Dengan `Route::bind`, isolasi berlaku otomatis untuk setiap route ber-parameter model.
  - Global Scope pada semua model berisiko memutus perintah Artisan CLI, seeder, dan unit/feature test yang berjalan tanpa `Auth::check()`.
- **Lapisan kedua (defense in depth):**
  - Ganti `SesiKeputusan::aktif()` global di [SesiKeputusan.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Models/SesiKeputusan.php) menjadi `SesiKeputusan::aktifUntuk(User $user): ?self` (hapus pemanggilan tanpa `User` agar tidak ada kode yang diam-diam mengambil sesi milik akun pertama di DB).
  - Perbarui [ResolvesActiveSession.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Controllers/Concerns/ResolvesActiveSession.php), [LoginController.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Controllers/LoginController.php), serta seluruh 4 `FormRequest` yang saat ini memanggil `SesiKeputusan::aktif()` ([StoreAlternatifRequest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Requests/StoreAlternatifRequest.php), [StoreSkenarioBobotRequest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Requests/StoreSkenarioBobotRequest.php), [UpdateBobotRequest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Requests/UpdateBobotRequest.php), [UpdateSkorRequest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/app/Http/Requests/UpdateSkorRequest.php)) agar seluruhnya memakai `SesiKeputusan::aktifUntuk($user)`.
  - Tetap pertahankan `$this->pastikanMilikSesiAktif(...)` pada controller.

#### Peta Route

- **Route Guest Baru:**
  - `GET /daftar` (`register`): menampilkan form registrasi (atau pesan "Registrasi sedang ditutup" bila `SPK_INVITE_CODE` kosong).
  - `POST /daftar` (`register.store`): throttle per IP, cek `SPK_INVITE_CODE` (`hash_equals`), cek batas `SPK_MAX_USERS` di dalam transaksi, validasi kata sandi, buat user + provision sesi simulasi, login + regenerasi sesi, redirect ke `/selamat-datang`.
- **Route Auth Baru:**
  - `GET /selamat-datang` (`welcome.show`): halaman sambutan & panduan alur 6 langkah.
  - `POST /sesi/reset-simulasi` (`sesi.resetSimulasi`): mengembalikan sesi aktif milik pengguna yang login ke data simulasi awal v3 (dengan konfirmasi UI).
- **Seluruh 11 Route Ber-ID Eksisting (semuanya otomatis ter-scope oleh `Route::bind`):**
  - `GET /alternatif/{alternatif}/edit`, `PUT /alternatif/{alternatif}`, `DELETE /alternatif/{alternatif}`
  - `GET /kriteria-bobot/{kriteria}/edit`, `PUT /kriteria-bobot/{kriteria}`
  - `PUT /skor/{kriteria}`
  - `PUT /estimasi/alternatif/{alternatif}/non-sdm`, `POST /estimasi/alternatif/{alternatif}/tugas`, `PUT /estimasi/tugas/{tugas}`, `DELETE /estimasi/tugas/{tugas}`
  - `DELETE /analisis/skenario/{skenario}`

---

### 3. Desain Service Provisioning (`App\Services\ProvisionSimulasiSession`)

Satu sumber kebenaran data simulasi v3 (`app/Services/ProvisionSimulasiSession.php`):
- `buatUntukUser(User $user, bool $jadikanAktif = true): SesiKeputusan` -> membuat `SesiKeputusan` baru milik `$user` beserta 5 alternatif (`A1`-`A5`, `A1.biaya_non_sdm = 300000`), 6 kriteria (`C1`-`C6` + pedoman + bobot), 28 tugas estimasi, 20 skor penilaian + sumber penilai + alasan, dan 6 skenario bobot (`SK1`-`SK3`, `S1`-`S3`) di dalam `DB::transaction(...)`.
- `resetKeSimulasiAwal(SesiKeputusan $sesi): SesiKeputusan` -> di dalam `DB::transaction(...)`, menghapus alternatif, kriteria, dan skenario pada `$sesi` tersebut saja (cascade menghapus skor dan tugas sesi itu tanpa menyentuh akun/sesi lain), mereset parameter sesi ke nilai awal v3, lalu mengisi ulang seluruh data simulasi v3.
- `sinkronkanUntukDirektur(User $user): SesiKeputusan` -> dipakai oleh [WorkbookSimulasiSeeder.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/database/seeders/WorkbookSimulasiSeeder.php): bila direktur belum punya sesi simulasi, panggil `buatUntukUser($user)`; bila sudah ada (saat `db:seed` dijalankan ulang), perbarui data bawaan secara idempoten seperti perilaku sebelumnya.

---

### 4. Perubahan pada Seeder, Konfigurasi, Panduan UI, Log Audit, dan Tes Eksisting

- **Seeder:** [WorkbookSimulasiSeeder.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/database/seeders/WorkbookSimulasiSeeder.php) disederhanakan menjadi pemanggil `ProvisionSimulasiSession` untuk akun direktur hasil [UserSeeder.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/database/seeders/UserSeeder.php).
- **Konfigurasi:**
  - [config/spk.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/config/spk.php) & [.env.example](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/.env.example): tambah `SPK_INVITE_CODE=`, `SPK_MAX_USERS=30`, `LOG_STACK=daily`, `LOG_DAILY_DAYS=30`, `LOG_AUDIT_DAYS=30`, `DB_SQLITE_BUSY_TIMEOUT=5000`, `DB_SQLITE_JOURNAL_MODE=WAL`, `DB_SQLITE_SYNCHRONOUS=NORMAL`.
  - [config/database.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/config/database.php): aktifkan default `busy_timeout => env('DB_SQLITE_BUSY_TIMEOUT', 5000)`, `journal_mode => env('DB_SQLITE_JOURNAL_MODE', 'WAL')`, `synchronous => env('DB_SQLITE_SYNCHRONOUS', 'NORMAL')`.
  - [config/logging.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/config/logging.php): ubah fallback `stack` ke `daily`, tambahkan saluran `audit` (`driver => 'daily'`, `path => storage_path('logs/audit.log')`, `max_files => env('LOG_AUDIT_DAYS', 30)`).
  - [public/robots.txt](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/public/robots.txt): ubah ke `Disallow: /`, dan tambahkan `<meta name="robots" content="noindex, nofollow">` di `<head>` [layouts/app.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/layouts/app.blade.php).
- **Log Audit & Halaman Error Indonesia:**
  - Saluran `audit` mencatat peristiwa autentikasi (`login.success`, `login.failed`, `login.throttled`, `logout`, `register.success`, `register.failed`, `register.throttled`, `session.reset_simulasi`, serta perintah artisan akun) dengan konteks `user_id`, `username`, `ip`, `url`, `method` dan **tanpa pernah mencatat kata sandi atau kode undangan**.
  - Handler pengecualian di [bootstrap/app.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/bootstrap/app.php): membuat kode referensi unik (`ERR-YYYYMMDD-XXXXXX`), menulis galat mentah + stack trace ke saluran `daily` beserta konteks (`ref_id`, `user_id`, `url`, `method`), dan merender halaman error berbahasa Indonesia berbasis komponen `x-*`: `resources/views/errors/404.blade.php`, `419.blade.php`, dan `500.blade.php` (menampilkan kode referensi tanpa membocorkan stack trace saat `APP_DEBUG=false`).
- **Panduan Alur & Tombol Reset:**
  - Halaman `resources/views/welcome.blade.php` (`/selamat-datang`) + komponen ringkas `<x-step-guide>` yang dipasang pada 6 halaman langkah (`/alternatif`, `/kriteria-bobot`, `/skor`, `/estimasi`, `/hasil` + `/validasi`, `/analisis/*`).
  - Tombol `"Kembalikan ke data simulasi awal"` di [dashboard.blade.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/resources/views/dashboard.blade.php) memakai form `POST` + `@csrf` + `data-confirm-message` + `<x-button variant="danger">`.
- **Perintah Artisan (TANDA USULAN MENUNGGU KEPUTUSAN PEMILIK PROYEK):**
  - `[USULAN]` `app/Console/Commands/SpkResetPasswordCommand.php` (`spk:reset-password {username}`): ganti sandi akun + hapus sesi login aktif user tersebut. *(Bila usulan diganti ke reset via UI admin, kelas perintah ini diganti/didampingi controller admin.)*
  - `[USULAN]` `app/Console/Commands/SpkDeleteUserCommand.php` (`spk:delete-user {username} [--force]`): hapus akun beserta cascade seluruh datanya; lindungi akun direktur kecuali `--force`. *(Bila usulan diganti ke self-delete di profil UI, tetap memakai `cascadeOnDelete()` yang sama.)*
  - `[USULAN]` `app/Console/Commands/SpkPruneInactiveUsersCommand.php` (`spk:prune-inactive {--days=30} {--dry-run} {--force}`): hapus akun non-direktur tidak aktif lebih dari `N` hari. *(Bila usulan dibatalkan, kelas ini, middleware `last_active_at`, dan kolom `last_active_at` tidak perlu dibuat.)*
- **Perubahan Tes Eksisting:**
  - Sesuaikan seluruh pemanggilan `SesiKeputusan::aktif()` pada tes feature (`DecisionSessionAssemblerTest`, `Tahap1FondasiTest`, `Tahap4InputCrudTest`, `Tahap5HasilValidasiTest`, `WorkbookSeederParityTest`) ke `SesiKeputusan::aktifUntuk($user)`.
  - Perluas [WorkbookSeederParityTest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/tests/Feature/WorkbookSeederParityTest.php) agar membuktikan salinan data untuk akun direktur hasil seed **dan** salinan data untuk akun baru hasil `ProvisionSimulasiSession` keduanya identik dengan fixture v3.

---

### 5. Daftar Tes Baru

1. **`tests/Feature/DataIsolationTest.php` (Krusial):**
   - Membuat Pengguna A dan Pengguna B (masing-masing punya sesi simulasi penuh + 1 skenario kustom).
   - **Membangkitkan daftar seluruh route ber-parameter ID secara otomatis dari `Route::getRoutes()`** (memfilter route yang memiliki `{alternatif}`, `{kriteria}`, `{tugas}`, `{skenario}`, dan memverifikasi tidak ada route ber-ID yang luput dari pemetaan).
   - Membuktikan Pengguna A selalu mendapat `404` saat mencoba `GET`, `POST`, `PUT`, atau `DELETE` memakai ID milik Pengguna B, dan data Pengguna B di DB tidak berubah sedikit pun.
   - Membuktikan perubahan data pada Pengguna A (ubah bobot, skor, estimasi, tambah alternatif, reset simulasi) tidak mengubah nilai `V` atau isi DB milik Pengguna B.
2. **`tests/Feature/RegistrationAndResetTest.php`:**
   - Registrasi ditutup (`403`/pesan jelas) saat `SPK_INVITE_CODE` kosong.
   - Registrasi ditolak saat kode undangan salah, saat jumlah akun mencapai `SPK_MAX_USERS`, saat kata sandi di bawah kebijakan minimum, atau saat melampaui batas throttle IP.
   - Registrasi berhasil membuat akun, menyalin sesi simulasi v3, login + regenerasi sesi, dan mengarahkan ke `/selamat-datang`.
   - Tombol `POST /sesi/reset-simulasi` mengembalikan data Pengguna A ke kondisi simulasi v3 (menghapus alternatif/skenario kustom Pengguna A) tanpa menyentuh Pengguna B.
3. **`tests/Feature/AuditLogAndErrorPagesTest.php`:**
   - Memverifikasi peristiwa login gagal/berhasil, throttle, registrasi, dan logout tercatat pada log audit **tanpa pernah mengandung string kata sandi atau kode undangan**.
   - Memverifikasi halaman `404`, `419`, dan `500` berbahasa Indonesia; pada galat `500`, kode referensi `ERR-...` tampil di HTML dan tertulis bersama stack trace serta konteks (`user_id`, `url`, `method`) di file log `daily`.
   - Memverifikasi `robots.txt` berisi `Disallow: /` dan `<meta name="robots" content="noindex, nofollow">` hadir di HTML.
4. **`tests/Feature/UserArtisanCommandsTest.php`** *(mengikuti keputusan 3 usulan)*:
   - Menguji `spk:reset-password`, `spk:delete-user` (termasuk proteksi akun direktur dan cascade delete data), serta `spk:prune-inactive` (`--dry-run` dan eksekusi nyata).
5. **Kepatuhan UI & Aksesibilitas:**
   - [DesignSystemComplianceTest.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/tests/Feature/DesignSystemComplianceTest.php) otomatis memindai seluruh view baru (`/daftar`, `/selamat-datang`, `errors/404`, `419`, `500`, dan panel `<x-step-guide>`).
   - Audit `@axe-core/playwright` + affordance + keyboard di 375/768/1280px diperluas mencakup `/daftar` dan `/selamat-datang`.

---

### 6. Urutan Kerja dalam Tahap Kecil & Kriteria Selesai

| Tahap | Ruang Lingkup | Kriteria Selesai |
|---|---|---|
| **Tahap A** | Migrasi skema (`user_id` di `sesi_keputusan` + backfill aman, `welcome_seen_at`, `last_active_at`), relasi model, `ProvisionSimulasiSession`, refaktor `WorkbookSimulasiSeeder`, konfigurasi SQLite WAL/`busy_timeout`. | Migrasi jalan bersih pada DB baru maupun DB eksisting; `WorkbookSeederParityTest` lulus untuk direktur dan user baru; seluruh 42 tes lama tetap lulus. |
| **Tahap B** | Isolasi data penuh (`SesiKeputusan::aktifUntuk`, scoped `Route::bind`, update semua controller & 4 `FormRequest`), plus `POST /sesi/reset-simulasi` dan `DataIsolationTest` otomatis dari route list. | `DataIsolationTest` lulus untuk seluruh 11+ route ber-ID lintas akun; tidak ada pemanggilan `SesiKeputusan::aktif()` global tersisa. |
| **Tahap C** | Registrasi (`/daftar`) dengan `SPK_INVITE_CODE`, `SPK_MAX_USERS`, throttle, kebijakan sandi, halaman `/selamat-datang`, komponen `<x-step-guide>` di 6 halaman langkah, tombol reset simulasi di Dashboard. | `RegistrationAndResetTest` dan `DesignSystemComplianceTest` lulus; audit Playwright + `axe-core` di 375/768/1280px untuk `/daftar`, `/selamat-datang`, dan halaman langkah menunjukkan 0 pelanggaran. |
| **Tahap D** | Log audit `daily` (tanpa password), exception handler + `ref_id` + halaman error `404`/`419`/`500` berbahasa Indonesia, `robots.txt` + meta `noindex`, 3 perintah Artisan *(bila disetujui)*, pembaruan `README.md` (cara baca log, variabel `.env` baru, perintah Artisan). | `AuditLogAndErrorPagesTest`, `UserArtisanCommandsTest`, seluruh `php artisan test`, dan `scan_dashes.py` (`Total temuan: 0`) lulus. |

---

### 7. Risiko & Keberatan

1. **Konkurensi penulisan SQLite:** mengaktifkan `WAL` dan `busy_timeout=5000` memadai untuk pengujian puluhan teman bersamaan, tetapi karena `SESSION_DRIVER=database` dan `CACHE_STORE=database` juga menulis ke berkas SQLite yang sama, penulisan bersamaan tinggi tetap memiliki batas. Mitigasi: pembaruan `last_active_at` di-throttle (maks 1 kali per 15 menit), bukan setiap request, dan di `README.md` dicatat opsi `CACHE_STORE=file` bila diperlukan.
2. **Halaman `errors/500.blade.php` vs ketergantungan sesi/DB:** saat terjadi error 500 akibat kegagalan DB/sesi, template error tidak boleh memanggil query DB atau relasi user agar tidak memicu error berantai, namun tetap wajib memakai komponen `x-*` agar lolos `DesignSystemComplianceTest`.
3. **Kode undangan bersama (`SPK_INVITE_CODE`):** bersifat shared secret; bila tersebar, siapa pun dapat mendaftar hingga `SPK_MAX_USERS`. Mitigasi: batas `SPK_MAX_USERS`, throttle registrasi per IP, dan opsi menutup registrasi seketika dengan mengosongkan `SPK_INVITE_CODE`.
4. **Tanpa lupa kata sandi mandiri:** pengguna bergantung pada admin untuk menjalankan perintah `spk:reset-password`. Wajar untuk lingkup uji coba terbatas, namun perlu pesan bantuan singkat di halaman `/login`.

---

### 8. Pertanyaan Terbuka (Dengan Rekomendasi Default)

1. **Batas default `SPK_MAX_USERS`:** rekomendasi default **`30`** akun (dapat diubah di `.env`). Setuju?
2. **Kebijakan kata sandi registrasi:** rekomendasi default minimal **8 karakter dengan kombinasi huruf dan angka** (`Password::min(8)->letters()->numbers()`). Setuju, atau ingin menambah syarat simbol/panjang lain?
3. **Retensi log harian (`LOG_DAILY_DAYS` dan `LOG_AUDIT_DAYS`):** rekomendasi default **`30` hari**. Setuju?
4. **Status 3 usulan (perintah Artisan reset kata sandi, hapus akun, dan prune akun tidak aktif):** apakah ketiganya disetujui masuk di Tahap D, atau ada yang ingin diubah/ditunda?

Silakan beri persetujuan atau penyesuaian atas rencana dan 4 pertanyaan di atas sebelum saya mulai mengerjakan Tahap A.