# Laporan Perbaikan Bug: `kriteria.satuan` Nullable & Audit Kolom Opsional Alur Modular

Tanggal: 2026-12-17
Referensi tugas sebelumnya: [v3-task_010.md](v3-task_010.md)

## Akar Masalah

Saat pengguna menambahkan kriteria modular melalui `POST /modular/{sesi}/kriteria` hanya dengan mengisi `Nama Kriteria` dan membiarkan `Satuan` serta `Keterangan` kosong, server menghasilkan galat `500` (`SQLSTATE[23000]: Integrity constraint violation: 19 NOT NULL constraint failed: kriteria.satuan`).

Penyebabnya:
- Pada migrasi awal [0001_01_01_000005_create_kriteria_table.php](../../../database/migrations/0001_01_01_000005_create_kriteria_table.php) baris 24, kolom `kriteria.satuan` dibuat sebagai `$table->string('satuan', 50);` (`NOT NULL` tanpa nilai default).
- [ModularKriteriaRequest.php](../../../app/Http/Requests/ModularKriteriaRequest.php) menerima `satuan` sebagai `nullable`, dan `ModularController::storeKriteria()` / `updateKriteria()` menyimpan `null` ketika input kosong.

## Pilihan Solusi & Alasan

Dipilih **opsi 1: mengubah kolom `kriteria.satuan` menjadi `nullable` melalui migrasi baru** ([2026_12_17_000004_make_satuan_nullable_on_kriteria_table.php](../../../database/migrations/2026_12_17_000004_make_satuan_nullable_on_kriteria_table.php)) dibanding mengisi string bawaan seperti `"-"` atau `"Poin"` di aplikasi:

1. **Konsistensi dengan kontrak validasi dan kolom opsional lain:** `ModularKriteriaRequest`, `ModularSessionAssembler` (`$krit->satuan ?? ''`), dan seluruh view modular sudah memperlakukan `satuan` kosong (`null` atau `''`) sebagai tidak memiliki satuan, sama seperti `kriteria.keterangan`, `alternatif.catatan`, dan `sesi_keputusan.tujuan`.
2. **Menghindari teks semu di UI:** bila aplikasi mengisi default seperti `"-"` atau `"Skor"`, tampilan hasil atau biaya akan memunculkan satuan palsu yang membingungkan pengguna (misalnya `Anggaran 10.000 -`).
3. **Aman bagi SQLite produksi dengan data lama:** migrasi membungkus `change()` dalam `Schema::withoutForeignKeyConstraints(...)` sehingga proses pembangunan ulang tabel di SQLite tidak memicu `ON DELETE CASCADE` ke tabel `nilai_skor` maupun menghapus data studi kasus yang sudah ada.

## Hasil Audit Kolom Opsional Lain di Alur Modular

Pemeriksaan menyeluruh atas seluruh migrasi, model, FormRequest, dan controller alur modular:

| Tabel | Kolom Opsional / Terkait | Status Skema | Kesimpulan |
|---|---|---|---|
| `sesi_keputusan` | `deskripsi`, `tujuan`, `biaya_kriteria_id` | Sudah `nullable` | Aman |
| `sesi_keputusan` | `tarif_per_jam`, `kapasitas_tim_per_minggu`, `ump_referensi`, `jam_kerja_per_bulan`, `anggaran_ilustrasi` | `NOT NULL` dengan `default` dan selalu diisi angka di `ProvisionSimulasiSession` / `ModularController` | Aman |
| `alternatif` | `masalah_dasar`, `pengguna_utama`, `catatan` | Sudah `nullable` | Aman |
| `alternatif` | `biaya_non_sdm`, `khusus_admin`, `urutan` | `NOT NULL` dengan `default` | Aman |
| `kriteria` | `aturan_khusus`, `keterangan`, `sumber_penilai`, `alasan_bobot`, `pedoman_skor` | Sudah `nullable` | Aman |
| `kriteria` | `satuan` | Sebelumnya `NOT NULL` tanpa default -> diperbaiki menjadi `nullable` pada migrasi `2026_12_17_000004` | Diperbaiki |
| `nilai_skor` | `nilai`, `sumber_penilai`, `alasan` | Sudah `nullable` | Aman |
| `skenario_bobot` | `deskripsi` | Sudah `nullable` | Aman |

## Perubahan yang Dilakukan

1. **Migrasi baru:** [2026_12_17_000004_make_satuan_nullable_on_kriteria_table.php](../../../database/migrations/2026_12_17_000004_make_satuan_nullable_on_kriteria_table.php) menjadikan `kriteria.satuan` boleh `null` (`up()`) dan mengisi `''` untuk baris `null` sebelum mengembalikan constraint (`down()`), keduanya di dalam `Schema::withoutForeignKeyConstraints(...)`.
2. **Perapihan view saat satuan kosong:**
   - [modular/hasil.blade.php](../../../resources/views/modular/hasil.blade.php): hanya mencetak satuan kriteria biaya bila `filled($biayaKriteria->satuan)` agar tidak ada spasi menggantung sebelum titik.
   - [modular/kriteria.blade.php](../../../resources/views/modular/kriteria.blade.php): menyeragamkan label form edit menjadi `Satuan (Opsional)` dan `Keterangan (Opsional)`.
3. **Tes regresi:** menambahkan `test_kriteria_modular_dengan_satuan_dan_keterangan_kosong_berhasil_disimpan_dan_tampil_wajar` di [ModularTopsisFlowTest.php](../../../tests/Feature/ModularTopsisFlowTest.php) yang menguji pembuatan kriteria dengan string kosong maupun tanpa field `satuan`/`keterangan`, pengosongan ulang lewat `PUT`, penandaan kriteria tanpa satuan sebagai `biaya_kriteria_id`, serta verifikasi tampilan di halaman `/kriteria`, `/bobot`, `/nilai`, `/ringkasan`, dan `/hasil`.

## Hasil Verifikasi & Audit

- **Migrasi pada `database/database.sqlite` lokal (data eksisting):**
  - `php artisan migrate --force` berjalan sukses (`2026_12_17_000004_make_satuan_nullable_on_kriteria_table ... 51.67ms DONE`).
  - Pemeriksaan SQLite sesudah migrasi: `kriteria = 6` baris dan `nilai_skor = 20` baris tetap utuh (0 data hilang), dan `PRAGMA table_info(kriteria)` mengonfirmasi `satuan` memiliki `notnull = 0` (`keterangan` juga `notnull = 0`).
- **Asset build:** `npm.cmd run build` berhasil (`app-sxYFI80P.css`, `app-DvXJsujX.js`).
- **PHPUnit:** `php artisan test --without-tty` -> **60 passed, 3179 assertions** (0 failed, 0 skipped). Nilai `V` studi kasus Ira Stationery v3 tetap persis sama (`A1 0,8010`, `A3 0,5218`, `A2 0,5154`, `A5 0,4757`, `A4 0,2228`).
- **Pemindai dash (`scan_dashes.py`):** **Total temuan: 0** pada seluruh berkas yang dibuat dan diubah.
- **Audit Playwright + `@axe-core/playwright` (`4.14.1`) pada 10 halaman modular (termasuk skenario tambah kriteria dengan `satuan` dan `keterangan` kosong lewat browser) x 3 viewport (`375px`, `768px`, `1280px`) = 30 run:**
  - Pelanggaran WCAG AA (`violations`): **0**
  - Kontras warna belum pasti (`incompleteContrast`): **0**
  - Kegagalan affordance diam: **0**
  - Kegagalan navigasi keyboard: **0**
  - Overflow horizontal: **0**
  - Target sentuh di bawah 44px: **0**
  - Kegagalan tata letak kartu nilai mobile: **0**
  - Console error & permintaan eksternal: **0**
- **Kebersihan Git (`git ls-files`):** `.env` dan `database.sqlite` tidak ter-track.

## Catatan Deployment untuk Server (`spk.myeclipse.my.id`)

- Saat melakukan tarik pembaruan di server, cukup jalankan `php artisan migrate --force` (tanpa `migrate:fresh` sehingga data pengguna yang sudah ada tetap terjaga).
