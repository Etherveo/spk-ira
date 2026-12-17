# Laporan Tahap 1: Fondasi Skala Label 5 Opsi, Basis Angka Opsional, Validator, dan Fixture Baru

Tanggal: 2026-12-17
Referensi rencana: [v3-task_012.md](v3-task_012.md)

## Ringkasan Perubahan

1. **Kolom opsional `nilai_skor.basis_angka`**
   - Menambahkan migrasi aman [2026_12_17_000005_add_basis_angka_to_nilai_skor_table.php](../../../database/migrations/2026_12_17_000005_add_basis_angka_to_nilai_skor_table.php) berupa `decimal(15, 2) nullable` pada tabel `nilai_skor` tanpa mengubah atau menghapus data eksisting.
   - Memperbarui [NilaiSkor.php](../../../app/Models/NilaiSkor.php) agar mendukung `basis_angka` (`$fillable` dan cast `float`).

2. **Helper Skala Label 5 Opsi Berarah Benefit/Cost (`SkalaLabelHelper`)**
   - Membuat [SkalaLabelHelper.php](../../../app/Domain/Decision/SkalaLabelHelper.php) berisi preset skala terarah:
     - **Benefit (`5 = paling baik .. 1 = paling buruk`):** `manfaat`, `urgensi`, `benefit_umum`.
     - **Cost (`5 = paling buruk .. 1 = paling baik`):** `biaya` (`<= Rp 2.000.000` s.d. `> Rp 8.000.000`), `waktu` (`<= 1 minggu` s.d. `> 4 minggu`), `risiko`, `cost_umum`.
   - Menyediakan metode normalisasi opsi `5..1` (`opsiUntukKriteria`), pembangunan struktur JSON `pedoman_skor` (`bangunPedomanDariInput`), serta pemetaan deterministik basis angka opsional ke skor saran `1..5` (`sarankanSkorDariBasisAngka`).

3. **Validator & Assembler Alur Tunggal**
   - Membuat [SpkMatrixValidator.php](../../../app/Domain/Decision/SpkMatrixValidator.php) untuk memvalidasi minimal 2 alternatif, minimal 2 kriteria, total bobot = 100 (peringatan jika ada bobot 0), kelengkapan seluruh sel skor bilangan bulat `1..5`, serta peringatan jika satu kolom kriteria memiliki nilai yang sama persis di seluruh alternatif.
   - Membuat [SpkSessionAssembler.php](../../../app/Services/SpkSessionAssembler.php) untuk menyusun konteks 5 langkah (`Alternatif`, `Kriteria`, `Bobot Kriteria`, `Input Skor`, `Hasil & Prioritas`), memanggil `TopsisEngine::hitung(..., 0.0)` tanpa mengubah rumus engine, mendeteksi selisih nilai `V < 0,02`, dan menyusun penjelasan kalimat sederhana keunggulan peringkat #1 serta ketertinggalan peringkat terbawah.

4. **Fixture Contoh Ira 5 Kriteria Terverifikasi Independen & Unit Tests**
   - Membuat [generate_contoh_ira_fixture.py](../../../scripts/generate_contoh_ira_fixture.py) yang menghitung secara independen matriks TOPSIS 5 kriteria (`C1` Manfaat bobot 25, `C2` Urgensi 30, `C3` Biaya 25, `C4` Waktu 10, `C5` Risiko 10), 30 uji OAT, 5 blok Rank Reversal, dan pembanding SAW, serta membangkitkan [contoh_ira_5kriteria_expected.json](../../../tests/Fixtures/contoh_ira_5kriteria_expected.json).
   - Membuat [SkalaLabelHelperTest.php](../../../tests/Unit/SkalaLabelHelperTest.php) dan [ContohIraTopsisTest.php](../../../tests/Unit/ContohIraTopsisTest.php) (menguji kesesuaian `TopsisEngine`, `SensitivityAnalyzer::analisisOat`, `RankReversalAnalyzer`, dan `SawComparator` terhadap fixture hitung manual hingga toleransi `1e-9`).

## Catatan Penyesuaian Tes Selama Tahap 1

- Pada run pertama Tahap 1, `ContohIraTopsisTest::test_oat_rank_reversal_dan_saw_contoh_ira_lima_kriteria` gagal pada `assertSame($expectedOat['ringkasan'], $oat['ringkasan'])` karena urutan kunci array `ringkasan` antara JSON fixture dan output `SensitivityAnalyzer::analisisOat()` berbeda posisi (`jumlah_uji` di urutan 1 vs 3), sementara seluruh angkanya sama (`jumlah_uji = 30`, `uji_peringkat_1_berubah = 1`, `uji_urutan_berubah = 2`). Pengujian diubah ke pengecekan `assertSame` per kunci tanpa mengubah nilai fixture maupun kode domain.

## Hasil Verifikasi Tahap 1

- **Migrasi SQLite lokal:** `php artisan migrate --force` berhasil (`613.95ms DONE`), kolom `nilai_skor.basis_angka` (`numeric`, `notnull = 0`) aktif tanpa kehilangan data lama.
- **PHPUnit:** `php artisan test --without-tty` -> **65 passed, 3531 assertions** (0 failed, 0 skipped).
- **Pemindai dash (`scan_dashes.py`):** **Total temuan: 0** pada seluruh berkas Tahap 1.

## Status Git & Commit

- Seluruh berkas Tahap 1 dan laporan ini di-commit ke `main` dan di-push ke `origin main`.

## Pertanyaan Terbuka yang Masih Tersisa (Menunggu Keputusan Pemilik Proyek)

1. **Usulan pembagian ulang bobot 5 kriteria contoh Ira (`25, 30, 25, 10, 10`):** apakah komposisi interim ini disetujui sebagai bobot final contoh?
2. **Rentang basis numerik Biaya (`<= 2 jt` s.d. `> 8 jt`) dan Waktu (`<= 1 minggu` s.d. `> 4 minggu`):** apakah rentang interim ini sudah sesuai kebutuhan?
3. **Batas 10 akun (`SPK_MAX_USERS=10`):** apakah menghitung akun `direktur` hasil seed (`1 + 9 = 10`, interim saat ini) atau 10 pendaftar di luar `direktur`?
4. **Kebijakan kata sandi final dan masa retensi log:** interim saat ini minimal 8 karakter (huruf dan angka) serta retensi log 30 hari.
5. **Perintah Artisan hapus akun dan pembersihan akun tidak aktif:** tetap ditunda atau perlu ditambahkan?
6. **Batas maksimum alternatif dan kriteria per sesi:** apakah perlu ditetapkan batas atas?
