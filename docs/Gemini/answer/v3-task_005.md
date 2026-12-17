# Rencana Panjang Fase Baru: Akun per Pengguna Terisolasi & TOPSIS Modular

Dokumen ini menyusun ulang rencana `v3-task_004.md` dengan memasukkan 3 keputusan baru pemilik proyek:
1. **Sistem dibangun modular:** pengguna dapat menyusun sesi TOPSIS dengan data mereka sendiri (alternatif, kriteria, bobot, nilai, dan analisis lanjutan), sementara studi kasus Ira Stationery v3 tetap berjalan utuh tanpa mengubah rumus maupun nilai preferensi `V` (`A1 = 0,8010`, `A3 = 0,5218`, `A2 = 0,5154`, `A5 = 0,4757`, `A4 = 0,2228`).
2. **Registrasi akun mandiri tanpa reset password, dengan eye toggle:** satu pengguna memiliki satu ruang data terisolasi di basis data yang sama (dapat menyimpan 1 sesi studi kasus dan banyak sesi modular). Form daftar dan login hanya memakai `username` dan `password`, serta wajib memiliki tombol eye toggle yang aksesibel lewat keyboard.
3. **Batas total akun 10** melalui `SPK_MAX_USERS` (nilai bawaan `10`, dicek di dalam transaksi DB).

---

## 1. Perubahan Skema & Migrasi Aman untuk Data Eksisting

Seluruh tabel anak (`alternatif`, `kriteria`, `nilai_skor`, `estimasi_tugas`, `skenario_bobot`) sudah menggunakan `cascadeOnDelete()` dan indeks unik per `sesi_keputusan_id`. Tiga migrasi baru ditambahkan tanpa menghapus atau merusak data yang sudah ada:

1. **`2026_12_17_000001_add_user_id_and_mode_to_sesi_keputusan_table.php`**
   - Menambahkan kolom pada `sesi_keputusan`:
     - `user_id` (`foreignId('user_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete()`)
     - `mode` (`string('mode', 20)->default('studi_kasus')->after('user_id')`): bernilai `'studi_kasus'` atau `'modular'`
     - `tujuan` (`text('tujuan')->nullable()->after('deskripsi')`): untuk tujuan keputusan pada sesi modular
     - `biaya_kriteria_id` (`unsignedBigInteger('biaya_kriteria_id')->nullable()->after('anggaran_ilustrasi')`): menandai maksimal 1 kriteria `cost` sebagai kriteria biaya kumulatif opsional pada sesi modular (on delete set null / ditangani aman di SQLite saat hapus kriteria)
     - Indeks komposit `['user_id', 'mode', 'is_aktif']`.
   - **Strategi migrasi aman untuk DB yang sudah terisi:** di dalam `up()`, sebelum mengubah `user_id` menjadi wajib, seluruh baris `sesi_keputusan` eksisting yang ber-`user_id IS NULL` diisi otomatis dengan `id` akun direktur (`username = config('spk.seed.username')`, fallback ke user pertama). Jika `users` masih kosong sekaligus `sesi_keputusan` kosong, tetap aman. Setelah tidak ada `NULL`, `user_id` diubah menjadi `nullable(false)`.
   - `down()` pada SQLite: hapus indeks, FK, dan kolom baru dengan aman.

2. **`2026_12_17_000002_add_keterangan_to_kriteria_table.php`**
   - Menambahkan `keterangan` (`text('keterangan')->nullable()->after('satuan')`) pada `kriteria` untuk catatan penjelasan kriteria pada sesi modular.

3. **`2026_12_17_000003_add_welcome_seen_at_to_users_table.php`**
   - Menambahkan `welcome_seen_at` (`timestamp('welcome_seen_at')->nullable()->after('jabatan')`) pada `users`.

### Konfigurasi SQLite untuk Penulisan Bersamaan
- Di [config/database.php](file:///c:/Users/Public/Downloads/nmpng/laravel/SPK/dss/config/database.php) koneksi `sqlite`:
  - `'busy_timeout' => env('DB_SQLITE_BUSY_TIMEOUT', 5000)`
  - `'journal_mode' => env('DB_SQLITE_JOURNAL_MODE', 'WAL')`
  - `'synchronous' => env('DB_SQLITE_SYNCHRONOUS', 'NORMAL')`

---

## 2. Mekanisme Isolasi Data & Peta Route

### Mekanisme Utama: Scoped Route Model Binding + `SesiKeputusan::aktifUntuk(User $user)`
- **Scoped `Route::bind` di `AppServiceProvider`:** seluruh parameter route (`sesi`, `alternatif`, `kriteria`, `tugas`, `skenario`) diikat ke query yang memeriksa kepemilikan `user_id === Auth::id()` (`where('user_id', Auth::id())` atau `whereHas('sesiKeputusan', ...)` / `whereHas('alternatif.sesiKeputusan', ...)`). Permintaan terhadap ID milik pengguna lain otomatis gugur sebagai **`404 Not Found`** sebelum `FormRequest` dan controller berjalan.
- **Alasan pemilihan:**
  - Policy saja mudah terlewat bila ada endpoint baru lupa memanggil `$this->authorize()`. Scoped `Route::bind` menutup seluruh route ber-parameter secara otomatis di satu tempat.
  - Global scope pada model berisiko memutus command Artisan CLI dan tes non-HTTP yang berjalan tanpa `Auth::check()`.
- **Lapisan kedua (defense in depth):**
  - Menghapus `SesiKeputusan::aktif()` global tanpa parameter user dan menggantinya dengan `SesiKeputusan::aktifUntuk(User $user, string $mode = 'studi_kasus'): ?self`.
  - Memperbarui `ResolvesActiveSession`, `LoginController`, dan 4 `FormRequest` (`StoreAlternatifRequest`, `StoreSkenarioBobotRequest`, `UpdateBobotRequest`, `UpdateSkorRequest`) agar selalu memakai `Auth::user()`.
  - Mempertahankan pengecekan `$this->pastikanMilikSesiAktif(...)` pada controller studi kasus, dan pengecekan relasi induk pada controller modular (mis. kriteria biaya harus milik sesi yang sama dan bertipe `cost`).

### Peta Route Lengkap

1. **Tamu (`guest`):**
   - `GET /login` (`login`), `POST /login` (`login.attempt`): eye toggle password + throttle login + audit log.
   - `GET /daftar` (`register`), `POST /daftar` (`register.store`): registrasi hanya `username` + `password` + `password_confirmation` (tanpa email, tanpa kode undangan, tanpa reset password), eye toggle password, throttle IP, batas `SPK_MAX_USERS` (default `10`) di dalam transaksi DB.
2. **Sambutan & Studi Kasus (`auth`):**
   - `POST /logout` (`logout`)
   - `GET /selamat-datang` (`welcome.show`): halaman panduan alur & pilihan mulai (sesi modular kosong / muat studi kasus / muat contoh modular)
   - `POST /selamat-datang/muat-studi-kasus` (`welcome.loadStudiKasus`)
   - `GET /dashboard` (`dashboard`)
   - `POST /sesi/reset-simulasi` (`sesi.resetSimulasi`): hanya berlaku pada sesi `mode = studi_kasus` dengan `is_simulasi = true` milik user aktif
   - Seluruh route studi kasus yang ada (`/alternatif*`, `/kriteria-bobot*`, `/skor*`, `/estimasi*`, `/hasil*`, `/validasi`, `/analisis*`): tetap utuh, otomatis terisolasi per user.
3. **TOPSIS Modular (`auth`, prefix `/modular`):**
   - `GET /modular` (`modular.index`): daftar sesi modular milik user, tombol buat baru, tombol muat contoh modular terisi
   - `POST /modular` (`modular.store`): buat sesi modular kosong baru
   - `POST /modular/contoh` (`modular.contoh`): buat salinan contoh modular terisi & terverifikasi
   - `PUT /modular/{sesi}` (`modular.update`): ganti nama sesi
   - `POST /modular/{sesi}/duplikat` (`modular.duplikat`): salin sesi lengkap (tujuan, alternatif, kriteria, bobot, nilai, skenario, opsi biaya) ke sesi draft baru milik user yang sama
   - `DELETE /modular/{sesi}` (`modular.destroy`): hapus sesi milik user dengan konfirmasi
   - **Langkah 1 (Tujuan & Alternatif):**
     - `GET /modular/{sesi}/alternatif` (`modular.alternatif.index`)
     - `PUT /modular/{sesi}/tujuan` (`modular.tujuan.update`)
     - `POST /modular/{sesi}/alternatif` (`modular.alternatif.store`)
     - `PUT /modular/{sesi}/alternatif/{alternatif}` (`modular.alternatif.update`)
     - `DELETE /modular/{sesi}/alternatif/{alternatif}` (`modular.alternatif.destroy`)
   - **Langkah 2 (Kriteria & Biaya Opsional):**
     - `GET /modular/{sesi}/kriteria` (`modular.kriteria.index`)
     - `POST /modular/{sesi}/kriteria` (`modular.kriteria.store`)
     - `PUT /modular/{sesi}/kriteria/{kriteria}` (`modular.kriteria.update`)
     - `DELETE /modular/{sesi}/kriteria/{kriteria}` (`modular.kriteria.destroy`)
     - `PUT /modular/{sesi}/anggaran` (`modular.anggaran.update`): pilih 1 kriteria `cost` sebagai kriteria biaya + anggaran (atau kosongkan untuk menonaktifkan)
   - **Langkah 3 (Bobot):**
     - `GET /modular/{sesi}/bobot` (`modular.bobot.index`)
     - `PUT /modular/{sesi}/bobot` (`modular.bobot.update`)
     - `POST /modular/{sesi}/bobot/normalisasi` (`modular.bobot.normalisasi`): normalisasi proporsional ke total 100
   - **Langkah 4 (Nilai):**
     - `GET /modular/{sesi}/nilai` (`modular.nilai.index`)
     - `PUT /modular/{sesi}/nilai` (`modular.nilai.update`)
   - **Ringkasan & Langkah 5 (Hasil):**
     - `GET /modular/{sesi}/ringkasan` (`modular.ringkasan`)
     - `GET /modular/{sesi}/hasil` (`modular.hasil`)
   - **Analisis Lanjutan Modular (Tahap 5):**
     - `GET /modular/{sesi}/analisis/sensitivitas` (`modular.analisis.sensitivitas`)
     - `POST /modular/{sesi}/analisis/skenario` (`modular.analisis.skenario.store`)
     - `DELETE /modular/{sesi}/analisis/skenario/{skenario}` (`modular.analisis.skenario.destroy`)
     - `GET /modular/{sesi}/analisis/banding-saw` (`modular.analisis.bandingSaw`)
     - `GET /modular/{sesi}/analisis/rank-reversal` (`modular.analisis.rankReversal`)

---

## 3. Desain TOPSIS Modular (Untuk Pengguna Awam, Tanpa Mengubah Rumus Engine)

Rumus matematika di `TopsisEngine`, `SensitivityAnalyzer`, `RankReversalAnalyzer`, dan `SawComparator` **tidak diubah**. Perubahan dilakukan pada lapisan validasi modular (`ModularMatrixValidator`), `ModularSessionAssembler`, controller, dan tampilan UI:

1. **Penjelasan Konsep dengan Bahasa Sederhana di Dalam Aplikasi:**
   - **Alternatif:** pilihan fitur atau kandidat yang dibandingkan (minimal 2, disarankan 3 atau lebih). Kode (`A1`, `A2`, ...) dibuat otomatis oleh sistem; pengguna cukup mengisi nama dan catatan opsional.
   - **Kriteria & Atribut:** aspek penilai (minimal 2 kriteria) dengan nama, atribut (`Benefit` = makin besar makin baik vs `Cost` = makin besar makin buruk, dijelaskan tepat di samping kontrol pilih atribut), satuan, bobot, dan keterangan opsional. Kode (`C1`, `C2`, ...) dibuat otomatis oleh sistem.
   - **Bobot:** tingkat kepentingan tiap kriteria (total wajib 100). Indikator total tampil live, peringatan bila belum 100, tombol **Normalisasi Otomatis** untuk membagi ulang bobot agar genap 100, dan bobot `0` diizinkan dengan catatan peringatan bahwa kriteria itu tidak memengaruhi peringkat.
   - **Nilai:** matriks alternatif kali kriteria berupa angka `>= 0` (boleh desimal dan bersatuan nyata seperti rupiah, jam, atau persen), dilengkapi panel bantuan opsional skala `1` sampai `5`. Semua sel wajib terisi sebelum hasil dihitung.
   - **Hasil TOPSIS:** menampilkan urutan peringkat paling menonjol, nilai `V` antara `0` dan `1` beserta keterangan tegas bahwa `V` bukan persen dan bukan peluang, jarak `D+` dan `D-`, catatan otomatis bila selisih `V` antar peringkat berurutan tipis (`< 0,02`), serta narasi otomatis mengapa peringkat #1 unggul dan mengapa peringkat terakhir tertinggal.
2. **Aturan Validasi Khusus Sesi Modular (`ModularMatrixValidator`):**
   - Menolak `< 2` alternatif atau `< 2` kriteria dengan keterangan jelas.
   - Menolak nama alternatif atau nama kriteria yang kosong atau duplikat dalam satu sesi.
   - Menolak sel kosong, bukan angka, atau `< 0`, dengan pesan yang menunjuk sel `Alternatif - Kriteria` terkait di tempat input.
   - Menolak kolom kriteria yang semua nilainya `0` (pembagi normalisasi `sqrt(sum(x^2)) = 0`).
   - Memberi peringatan (`PERHATIAN`, bukan blokir) bila satu kolom kriteria memiliki nilai yang identik untuk semua alternatif.
   - Memblokir hasil bila total bobot `!= 100`.
   - **Tidak** memberlakukan aturan khas studi kasus (tidak ada `c3_admin_satu` dan tidak ada kewajiban `estimasi_tugas`).
3. **Alur Stepper & Responsivitas Mobile:**
   - Progres langkah berurutan: `1. Tujuan & Alternatif` -> `2. Kriteria` -> `3. Bobot` -> `4. Nilai` -> `5. Hasil` (plus subhalaman `Ringkasan` sebelum hasil dan `Analisis Lanjutan` setelah hasil).
   - Tiap langkah memuat komponen `<x-step-guide>` yang menjelaskan apa yang dilakukan dan mengapa, serta draft otomatis tersimpan di SQLite agar pengguna dapat berpindah antar langkah atau kembali lagi tanpa kehilangan isian.
   - Pada langkah Nilai, layar `< 768px` merender **kartu per alternatif** (bukan tabel lebar yang membutuhkan scroll horizontal berlapis), sementara desktop merender matriks rapi yang diuji di 375px, 768px, dan 1280px.
4. **Rincian 6 Langkah Hitung, Biaya Kumulatif Opsional, Contoh Terisi, & Analisis Lanjutan:**
   - Panel buka-tutup pada `/modular/{sesi}/hasil` merangkum lalu menguraikan 6 langkah TOPSIS: (1) Matriks Keputusan X, (2) Matriks Ternormalisasi R, (3) Matriks Terbobot Y, (4) Solusi Ideal `A+` & `A-`, (5) Jarak `D+` & `D-`, (6) Nilai Preferensi `V` & Peringkat.
   - Biaya kumulatif opsional aktif hanya bila pengguna menandai 1 kriteria `cost` sebagai kriteria biaya dan mengisi anggaran `> 0`; bila tidak disetel, bagian biaya kumulatif tidak ditampilkan.
   - Contoh terisi modular (4 alternatif x 4 kriteria dengan 1 kriteria biaya `cost` dan anggaran contoh) dapat dimuat oleh pengguna baru dan diverifikasi nilainya secara eksak oleh unit test `ModularExampleCalculationTest`.
   - Analisis lanjutan modular menggunakan `SensitivityAnalyzer`, `SawComparator`, dan `RankReversalAnalyzer` dengan penjelasan bahasa awam pada setiap halaman.

---

## 4. Desain Service Provisioning, Seeder, Log Audit, Error Pages, & Keamanan

- **`App\Services\ProvisionSimulasiSession`:** satu service pusat untuk:
  - `buatUntukUser(User $user, bool $jadikanAktif = true): SesiKeputusan` (salinan studi kasus Ira Stationery v3)
  - `resetKeSimulasiAwal(SesiKeputusan $sesi): SesiKeputusan`
  - `sinkronkanUntukDirektur(User $user): SesiKeputusan` (dipanggil `WorkbookSimulasiSeeder`, menjaga perilaku idempoten `db:seed` 2x tanpa duplikasi)
  - `buatSesiModularKosong(User $user, string $nama, ?string $tujuan = null): SesiKeputusan`
  - `buatSesiModularContoh(User $user): SesiKeputusan`
  - `duplikatSesiModular(SesiKeputusan $sumber, User $user): SesiKeputusan`
- **Log Audit (`daily`) & Error Pages Bahasa Indonesia:**
  - Saluran `daily` (`storage/logs/laravel-YYYY-MM-DD.log`, retensi interim 30 hari) dan saluran `audit` (`storage/logs/audit-YYYY-MM-DD.log`, retensi interim 30 hari).
  - Mencatat peristiwa `login.success`, `login.failed`, `login.throttled`, `logout`, `register.success`, `register.failed`, `register.limit_reached`, `register.throttled`, `session.load_studi_kasus`, `session.reset_simulasi`, dan aksi CRUD sesi modular (tanpa pernah mencatat kata sandi).
  - Exception handler di `bootstrap/app.php` membuat kode referensi unik `ERR-YYYYMMDD-XXXXXX`, mencatat stack trace + konteks (`user_id`, `url`, `method`, `ref_id`) ke log `daily`, dan menampilkan halaman `404`, `419`, dan `500` berbahasa Indonesia berbasis komponen `x-*`.
- **Anti-indeks:** `public/robots.txt` berisi `Disallow: /` dan `<meta name="robots" content="noindex, nofollow">` di layout utama maupun layout error.

---

## 5. Perubahan Tes Eksisting & Daftar Tes Baru

### Tes Eksisting yang Diperbarui
- Seluruh pemanggil `SesiKeputusan::aktif()` pada `DecisionSessionAssemblerTest`, `Tahap1FondasiTest`, `Tahap4InputCrudTest`, `Tahap5HasilValidasiTest`, dan `WorkbookSeederParityTest` diperbarui ke `SesiKeputusan::aktifUntuk($user)`.
- `WorkbookSeederParityTest` diperluas agar memeriksa salinan direktur hasil seeder **dan** salinan pengguna baru hasil `ProvisionSimulasiSession`.

### Tes Baru yang Dibuat
1. `tests/Feature/DataIsolationTest.php`: membangkitkan daftar route ber-ID otomatis dari `Route::getRoutes()` (studi kasus + modular + analisis modular) dan memverifikasi Pengguna A selalu mendapat `404` untuk ID milik Pengguna B tanpa mengubah DB Pengguna B.
2. `tests/Feature/RegistrationAndWelcomeTest.php`: registrasi sukses (`username` + `password` tanpa kode undangan), validasi username duplikat, kebijakan password interim, throttle IP, batas `SPK_MAX_USERS=10` (termasuk uji batas transaksi), keberadaan eye toggle keyboard-aksesibel di form login & daftar, halaman `/selamat-datang`, muat studi kasus, dan reset simulasi terisolasi.
3. `tests/Feature/AuditLogAndErrorPagesTest.php`: audit log autentikasi bebas password, halaman `404`/`419`/`500` bahasa Indonesia, kode referensi `ERR-...` tampil di `500` dan tercatat bersama stack trace + konteks di log `daily`, serta `robots.txt` + meta `noindex`.
4. `tests/Unit/ModularExampleCalculationTest.php`: verifikasi hitung manual TOPSIS atas data contoh modular terisi pada toleransi `1e-9`.
5. `tests/Feature/ModularTopsisFlowTest.php`: CRUD sesi modular, duplikat, validasi nama kosong/duplikat, aturan `< 2` alternatif/kriteria, sel kosong/negatif/kolom nol/kolom seragam, normalisasi bobot otomatis, bobot 0 + peringatan, kartu mobile langkah Nilai, ringkasan sebelum hasil, hasil 6 langkah + narasi + biaya kumulatif opsional.
6. `tests/Feature/ModularAnalisisLanjutanTest.php`: halaman sensitivitas (skenario + OAT), Banding SAW, dan Rank Reversal pada sesi modular.
7. Seluruh view baru wajib lolos `DesignSystemComplianceTest` dan audit `@axe-core/playwright` + affordance + keyboard di 375px, 768px, dan 1280px.

---

## 6. Urutan Kerja Bertahap & Kriteria Selesai

| Tahap | Isi Pekerjaan | Laporan | Kriteria Selesai |
|---|---|---|---|
| **Tahap 0** | Tulis rencana panjang `v3-task_005.md`, pastikan `.gitignore` tidak mengabaikan `docs/Gemini/`. | `v3-task_005.md` | `php artisan test` & `scan_dashes.py` lulus; commit + push `.gitignore` dan `docs/Gemini/`. |
| **Tahap 1** | Migrasi aman (`user_id`, `mode`, `tujuan`, `biaya_kriteria_id`, `keterangan`, `welcome_seen_at`), SQLite WAL & `busy_timeout`, `ProvisionSimulasiSession`, refaktor seeder, scoped `Route::bind`, `aktifUntuk(User)`, `DataIsolationTest`. | `v3-task_006.md` | Migrasi aman pada DB eksisting, `WorkbookSeederParityTest` & `DataIsolationTest` lulus, nilai V studi kasus tetap persis, seluruh suite + dash scan lulus, commit + push. |
| **Tahap 2** | Eye toggle aksesibel di login & daftar, registrasi `/daftar` (tanpa invite code, `SPK_MAX_USERS=10` interim, throttle, sandi interim), `/selamat-datang`, `<x-step-guide>`, tombol reset simulasi di dashboard, empty state dashboard tanpa studi kasus. | `v3-task_007.md` | `RegistrationAndWelcomeTest`, `DesignSystemComplianceTest`, Playwright/axe (375/768/1280px), seluruh tes, dan dash scan lulus; commit + push. |
| **Tahap 3** | Log `daily` + saluran `audit` bebas kata sandi, handler error + kode `ERR-...` + halaman `404`/`419`/`500` Indonesia, `robots.txt` + meta `noindex`. | `v3-task_008.md` | `AuditLogAndErrorPagesTest`, `DesignSystemComplianceTest`, Playwright/axe (375/768/1280px), seluruh tes, dan dash scan lulus; commit + push. |
| **Tahap 4** | Inti TOPSIS modular: `ModularMatrixValidator`, `ModularSessionAssembler`, daftar sesi modular, contoh terisi terverifikasi, duplikat, wizard 5 langkah (tujuan/alternatif, kriteria + biaya opsional, bobot + normalisasi otomatis, nilai kartu HP, ringkasan, hasil 6 langkah + narasi + biaya kumulatif), perluas `DataIsolationTest`. | `v3-task_009.md` | `ModularExampleCalculationTest`, `ModularTopsisFlowTest`, `DataIsolationTest`, `DesignSystemComplianceTest`, Playwright/axe (375/768/1280px termasuk kartu mobile Nilai), nilai V studi kasus tidak berubah, dash scan lulus; commit + push. |
| **Tahap 5** | Analisis lanjutan modular (sensitivitas, Banding SAW, Rank Reversal), perluas `DataIsolationTest`, perbarui `README.md` (daftar akun, batas 10 akun, sesi modular, `.env` baru, cara baca log). | `v3-task_010.md` | `ModularAnalisisLanjutanTest`, `DataIsolationTest`, Playwright/axe (375/768/1280px), `php artisan test`, `scan_dashes.py`, dan cek `git ls-files` lulus; commit + push. |

---

## 7. Risiko & Opsi Interim

1. **Konkurensi penulisan SQLite saat registrasi dan pengisian bersamaan:** dimitigasi dengan `WAL`, `busy_timeout=5000`, `synchronous=NORMAL`, serta pengecekan `SPK_MAX_USERS` di dalam `DB::transaction`.
2. **Halaman `errors/500.blade.php` saat DB/sesi bermasalah:** view error menggunakan `errors/layout.blade.php` yang berdiri sendiri tanpa query DB atau pembacaan relasi user, namun tetap memakai komponen `x-*` agar lolos `DesignSystemComplianceTest`.
3. **Opsi interim yang dipakai agar tahap dapat berjalan (mudah diubah nanti):**
   - **[INTERIM #1]** `SPK_MAX_USERS=10` menghitung seluruh akun di tabel `users` **termasuk** akun direktur hasil seed (diatur terpusat di satu helper kuota pada `RegisterController` / `config/spk.php`).
   - **[INTERIM #2]** Kebijakan kata sandi registrasi memakai `Password::min(8)->letters()->numbers()` (diatur di satu method `RegisterRequest`).
   - **[INTERIM #3]** Retensi log `daily` dan `audit` memakai bawaan `30` hari (`LOG_DAILY_DAYS=30`, `LOG_AUDIT_DAYS=30` di `.env.example` / `config/logging.php`).
   - **[INTERIM #4]** Perintah Artisan hapus akun dan prune akun tidak aktif **belum dibuat** pada fase ini sambil menunggu keputusan pemilik proyek (tidak mengganggu alur aplikasi).

---

## 8. Pertanyaan Terbuka (Wajib Diputuskan Pemilik Proyek)

1. **Batas 10 akun (`SPK_MAX_USERS=10`):** apakah batas 10 akun menghitung akun `direktur` hasil seeder (sehingga tersisa 9 slot pendaftar baru) atau hanya menghitung pendaftar baru di luar akun direktur? *(Sementara memakai opsi interim: menghitung seluruh akun di `users`, termasuk direktur.)*
2. **Kebijakan kata sandi final & retensi log:** apakah syarat minimal 8 karakter dengan huruf dan angka sudah cukup, atau perlu aturan lain (misalnya simbol/huruf kapital)? Apakah retensi log 30 hari pada `daily` dan `audit` sudah sesuai kebutuhan ruang disk server? *(Sementara memakai opsi interim: min 8 karakter huruf + angka, retensi 30 hari.)*
3. **Perintah CLI hapus akun & prune akun tidak aktif:** apakah tetap dibutuhkan untuk tahap perawatan lanjutan? *(Sementara belum dikerjakan agar tidak mendahului keputusan.)*
4. **Batas maksimum alternatif & kriteria per sesi modular:** apakah perlu dibatasi (misalnya maksimal 20 alternatif dan 15 kriteria per sesi) untuk menjaga kenyamanan UI dan waktu hitung di server kecil, atau dibiarkan terbuka? *(Sementara di tahap awal tidak dikunci keras di atas 2, dengan rancangan siap ditambah batas maksimum di validator/FormRequest bila disetujui.)*
