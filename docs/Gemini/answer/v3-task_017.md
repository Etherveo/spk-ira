# Laporan Tahap 1: Fondasi Label Opsi 2, Kriteria 3/5 Opsi, Contoh Ira Baru, dan Kuota 10 Pendaftar

Tanggal: 17 Desember 2026
Status: Selesai

## 1. Ringkasan Perubahan Tahap 1

1. **Migrasi & Model Aman untuk Data Lama:**
   - Menambahkan migrasi `database/migrations/2026_12_17_000006_add_pengaturan_rentang_and_jumlah_opsi.php` untuk menambah kolom `sesi_keputusan.pengaturan_rentang` (`json`, nullable) dan `kriteria.jumlah_opsi` (`unsignedTinyInteger`, default `5`).
   - Memperbarui `app/Models/SesiKeputusan.php` (atribut `pengaturan_rentang`, cast array, dan metode `isFormatLama(): bool` untuk mendeteksi sesi pra-revisi 6 kriteria / aturan khusus / cost terbalik Opsi 1) serta `app/Models/Kriteria.php` (`jumlah_opsi`).

2. **Arah Label Opsi 2 & Skala 3/5 Opsi (`app/Domain/Decision/SkalaLabelHelper.php`):**
   - Menyelaraskan seluruh preset (`manfaat`, `urgensi`, `benefit_umum`, `biaya`, `waktu`, `risiko`, `cost_umum`) ke arah **Opsi 2**: baik kriteria Benefit maupun Cost memakai skor tertinggi (`5` atau `3`) sebagai kondisi paling baik dan skor `1` sebagai paling buruk.
   - Menghilangkan kata `"Tidak"` dari seluruh opsi terendah (`Kurang Bermanfaat`, `Kurang Mendesak`, dll.).
   - Mengganti makna kriteria **Risiko** menjadi risiko terhadap sistem yang sedang berjalan (down, transaksi terganggu, data rusak/hilang, sulit dibatalkan) lengkap dengan deskripsi basis per label.
   - Menyediakan daftar 5 chip saran cepat (`saranCepat()`), normalisasi preferensi rentang per sesi (`defaultPengaturanRentang()`, `normalisasiPengaturanRentang()`, `rentangUntukPreset()`), serta dukungan 3 opsi dan 5 opsi per kriteria.

3. **Pencegahan Pembalikan Cost Ganda & Konteks Sesi (`app/Services/SpkSessionAssembler.php`, `SpkMatrixValidator.php`, `SpkAnalisisController.php`):**
   - `SpkMatrixValidator` memvalidasi sel matriks sesuai `1..jumlah_opsi` (3 atau 5).
   - `SpkSessionAssembler` membangun `kriteria_hitung` dengan atribut hitung `'benefit'` untuk seluruh sesi Opsi 2 agar kolom Cost tidak dibalik dua kali oleh `TopsisEngine`, `SensitivityAnalyzer`, `SawComparator`, maupun `RankReversalAnalyzer` (sambil tetap mempertahankan perilaku kompatibel bila sesi terdeteksi `isFormatLama()`).
   - Menaikkan `SENSITIVE_GAP_THRESHOLD` menjadi `0,05`, menyiapkan `tag_alasan`, `keunggulan_p1`, `kekurangan_p1`, `status_ringkas`, serta penamaan stepper (`Alternatif`, `Kriteria`, `Bobot`, `Skor`, `Hasil`).
   - Memperbarui `SpkAnalisisController::rankReversal` agar mengirim `$konteks['kriteria_hitung']`.

4. **Contoh Ira Stationery Patokan Baru & Request Kriteria/Skor:**
   - Memperbarui `app/Services/ProvisionSimulasiSession.php` (bobot 25/30/25/10/10, 5 kriteria `Manfaat`, `Urgensi`, `Biaya`, `Waktu`, `Risiko`, skor Cost Opsi 2 diturunkan dari nilai rupiah dan minggu lama, skor Risiko dinilai ulang sesuai risiko sistem berjalan, tanpa `basis_angka`, `satuan`, maupun `keterangan` kriteria).
   - Memperbarui `SpkKriteriaRequest` & `SpkController` untuk menerima `jumlah_opsi` (`3` atau `5`), membersihkan nilai skor `> 3` bila kriteria diubah ke 3 opsi, dan menghapus input `satuan`, `keterangan`, serta `basis_angka`.

5. **Kebijakan Kuota 10 Pendaftar di Luar Direktur:**
   - Memperbarui `config/spk.php`, `app/Http/Controllers/RegisterController.php`, dan `resources/views/auth/register.blade.php` sehingga `SPK_MAX_USERS=10` menghitung pendaftar di luar akun `SEED_DIREKTUR_USERNAME`.

6. **Fixture Acuan & Penjelasan Perubahan Tes:**
   - Memperbarui `scripts/generate_contoh_ira_fixture.py` dan menimpa `tests/Fixtures/contoh_ira_5kriteria_expected.json` dengan hasil hitung manual TOPSIS/OAT/Rank Reversal/SAW Opsi 2 baru (`V`: A1 `0,8189`, A2 `0,7088`, A3 `0,5876`, A5 `0,4057`, A4 `0,3174`).
   - **Tes yang diperbarui (bukan kegagalan tersembunyi, melainkan perubahan kontrak revisi):**
     - `SkalaLabelHelperTest`: menguji arah Opsi 2 (skor tinggi = paling baik di benefit dan cost, tanpa `"Tidak"`), opsi 3 & 5, serta pengaturan rentang dinamis sesi; menghapus uji `sarankanSkorDariBasisAngka` yang fitur basis angkanya dihapus.
     - `ContohIraTopsisTest`, `Tahap1FondasiTest`, `DataIsolationTest`: diperbarui dari fixture 5 kriteria lama (`0,7829` dst.) ke fixture Opsi 2 baru (`0,8189` dst.), ditambah uji `test_assembler_contoh_ira_tidak_membalik_cost_ganda_dan_cocok_persis_dengan_fixture`.
     - `RegistrationAndWelcomeTest`: disesuaikan dengan kuota 10 pendaftar di luar direktur (total `User::count()` = 11 saat kuota pendaftar penuh).
     - `SpkUnifiedFlowTest`: menghapus pengujian `basis_angka`/`ringkasan`, menambah uji anti-pembalikan-ganda (`Biaya` skor 5 mengungguli skor 1) dan pembersihan skor `> 3` saat kriteria diubah ke 3 opsi, serta memperbarui nilai V contoh Ira.

## 2. Hasil Pengujian & Verifikasi

- `php artisan migrate:fresh --seed --force`: berhasil (15 migrasi dan 2 seeder selesai tanpa galat).
- `php artisan test --without-tty`: **39 passed, 1370 assertions** (seluruh suite Unit dan Feature lulus).
- Pemindai dash (`scan_dashes.py` pada seluruh berkas Tahap 1): **0 temuan**.
- Audit `@axe-core/playwright` pada `/daftar` (satu-satunya view Blade yang berubah pada Tahap 1) di `375px`, `768px`, dan `1280px`: **0 pelanggaran WCAG AA** dan **0 overflow** di ketiga viewport.

## 3. Pertanyaan Terbuka Tersisa

1. Perlu tidaknya perintah Artisan pemeliharaan untuk menghapus akun atau memangkas (`prune`) akun tidak aktif setelah jangka waktu tertentu.
2. Batas maksimum jumlah alternatif dan jumlah kriteria per sesi (bila diperlukan selain minimal 2).
