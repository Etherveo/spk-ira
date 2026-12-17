<?php

namespace App\Services;

use App\Models\Alternatif;
use App\Models\EstimasiTugas;
use App\Models\Kriteria;
use App\Models\NilaiSkor;
use App\Models\SesiKeputusan;
use App\Models\SkenarioBobot;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProvisionSimulasiSession
{
    public const NAMA_SESI_SIMULASI = 'Prioritas Pengembangan Fitur Website Ira Stationery Gorontalo (SIMULASI)';

    public const DESKRIPSI_SESI_SIMULASI = 'DATA SIMULASI untuk pengujian SPK metode TOPSIS (sumber: Perhitungan TOPSIS_Ira_Stationery_v3.xlsx). Bukan hasil survei atau data nyata Ira Stationery.';

    /**
     * Buat sesi studi kasus simulasi baru milik pengguna beserta salinan penuh data workbook v3.
     */
    public function buatUntukUser(User $user, bool $jadikanAktif = true): SesiKeputusan
    {
        return DB::transaction(function () use ($user, $jadikanAktif): SesiKeputusan {
            if ($jadikanAktif) {
                SesiKeputusan::where('user_id', $user->id)
                    ->where('mode', SesiKeputusan::MODE_STUDI_KASUS)
                    ->update(['is_aktif' => false]);
            }

            $sesi = SesiKeputusan::create([
                'user_id' => $user->id,
                'mode' => SesiKeputusan::MODE_STUDI_KASUS,
                'nama' => self::NAMA_SESI_SIMULASI,
                'deskripsi' => self::DESKRIPSI_SESI_SIMULASI,
                'tujuan' => null,
                'is_simulasi' => true,
                'is_aktif' => $jadikanAktif,
                'tarif_per_jam' => 50000,
                'kapasitas_tim_per_minggu' => 45,
                'ump_referensi' => 3405144,
                'jam_kerja_per_bulan' => 173,
                'anggaran_ilustrasi' => 15000000,
                'biaya_kriteria_id' => null,
            ]);

            $this->isiDataWorkbookV3($sesi);

            return $sesi->fresh();
        });
    }

    /**
     * Dipakai oleh WorkbookSimulasiSeeder agar menjalankan db:seed dua kali tetap idempoten.
     */
    public function sinkronkanUntukDirektur(User $user): SesiKeputusan
    {
        return DB::transaction(function () use ($user): SesiKeputusan {
            $sesi = SesiKeputusan::where('user_id', $user->id)
                ->where('mode', SesiKeputusan::MODE_STUDI_KASUS)
                ->where('nama', self::NAMA_SESI_SIMULASI)
                ->orderBy('id')
                ->first();

            if (! $sesi) {
                return $this->buatUntukUser($user, true);
            }

            $sesi->update([
                'deskripsi' => self::DESKRIPSI_SESI_SIMULASI,
                'is_simulasi' => true,
                'is_aktif' => true,
                'tarif_per_jam' => 50000,
                'kapasitas_tim_per_minggu' => 45,
                'ump_referensi' => 3405144,
                'jam_kerja_per_bulan' => 173,
                'anggaran_ilustrasi' => 15000000,
            ]);

            $this->isiDataWorkbookV3($sesi);

            return $sesi->fresh();
        });
    }

    /**
     * Kembalikan satu sesi studi kasus simulasi milik pengguna ke kondisi awal workbook v3.
     */
    public function resetKeSimulasiAwal(SesiKeputusan $sesi): SesiKeputusan
    {
        if ($sesi->mode !== SesiKeputusan::MODE_STUDI_KASUS || ! $sesi->is_simulasi) {
            throw new InvalidArgumentException('Hanya sesi studi kasus simulasi yang dapat dikembalikan ke data awal.');
        }

        return DB::transaction(function () use ($sesi): SesiKeputusan {
            $sesi->alternatif()->delete();
            $sesi->kriteria()->delete();
            $sesi->skenarioBobot()->delete();

            $sesi->update([
                'nama' => self::NAMA_SESI_SIMULASI,
                'deskripsi' => self::DESKRIPSI_SESI_SIMULASI,
                'is_simulasi' => true,
                'is_aktif' => true,
                'tarif_per_jam' => 50000,
                'kapasitas_tim_per_minggu' => 45,
                'ump_referensi' => 3405144,
                'jam_kerja_per_bulan' => 173,
                'anggaran_ilustrasi' => 15000000,
                'biaya_kriteria_id' => null,
            ]);

            $this->isiDataWorkbookV3($sesi);

            return $sesi->fresh();
        });
    }

    /**
     * Buat sesi TOPSIS modular kosong (draft) untuk pengguna.
     */
    public function buatSesiModularKosong(User $user, string $nama, ?string $tujuan = null): SesiKeputusan
    {
        return SesiKeputusan::create([
            'user_id' => $user->id,
            'mode' => SesiKeputusan::MODE_MODULAR,
            'nama' => trim($nama),
            'deskripsi' => 'Sesi TOPSIS modular buatan pengguna.',
            'tujuan' => filled($tujuan) ? trim((string) $tujuan) : null,
            'is_simulasi' => false,
            'is_aktif' => true,
            'tarif_per_jam' => 0,
            'kapasitas_tim_per_minggu' => 1,
            'ump_referensi' => 0,
            'jam_kerja_per_bulan' => 1,
            'anggaran_ilustrasi' => 0,
            'biaya_kriteria_id' => null,
        ]);
    }

    /**
     * Buat contoh sesi TOPSIS modular yang sudah terisi lengkap (4 alternatif x 4 kriteria)
     * agar pengguna baru dapat melihat bentuk akhir sebelum mengisi datanya sendiri.
     */
    public function buatSesiModularContoh(User $user): SesiKeputusan
    {
        return DB::transaction(function () use ($user): SesiKeputusan {
            $sesi = SesiKeputusan::create([
                'user_id' => $user->id,
                'mode' => SesiKeputusan::MODE_MODULAR,
                'nama' => 'Contoh Prioritas Modul Aplikasi Kasir Toko (Simulasi Modular)',
                'deskripsi' => 'Contoh sesi TOPSIS modular terisi 4 alternatif dan 4 kriteria campuran benefit dan cost.',
                'tujuan' => 'Menentukan modul aplikasi kasir yang paling layak dikerjakan lebih dulu dengan anggaran Rp12.000.000.',
                'is_simulasi' => true,
                'is_aktif' => true,
                'tarif_per_jam' => 0,
                'kapasitas_tim_per_minggu' => 1,
                'ump_referensi' => 0,
                'jam_kerja_per_bulan' => 1,
                'anggaran_ilustrasi' => 12000000,
                'biaya_kriteria_id' => null,
            ]);

            $altData = [
                ['kode' => 'A1', 'nama' => 'Kasir Barcode Cepat', 'catatan' => 'Mempercepat antrean kasir harian.', 'urutan' => 1],
                ['kode' => 'A2', 'nama' => 'Rekap Stok Harian Otomatis', 'catatan' => 'Memantau barang hampir habis setiap tutup toko.', 'urutan' => 2],
                ['kode' => 'A3', 'nama' => 'Program Poin Pelanggan', 'catatan' => 'Mendorong pelanggan belanja ulang.', 'urutan' => 3],
                ['kode' => 'A4', 'nama' => 'Katalog Harga Grosir Bertingkat', 'catatan' => 'Mendukung penjualan lusin dan karton.', 'urutan' => 4],
            ];

            $altModels = [];
            foreach ($altData as $item) {
                $altModels[$item['kode']] = Alternatif::create(array_merge($item, [
                    'sesi_keputusan_id' => $sesi->id,
                ]));
            }

            $kritData = [
                [
                    'kode' => 'C1',
                    'nama' => 'Dampak Penjualan Harian',
                    'atribut' => 'benefit',
                    'tipe_input' => 'skor',
                    'satuan' => 'Skor 1-5',
                    'keterangan' => 'Seberapa besar kontribusi fitur terhadap omzet harian.',
                    'bobot' => 35,
                    'urutan' => 1,
                ],
                [
                    'kode' => 'C2',
                    'nama' => 'Kemudahan Dipakai Kasir',
                    'atribut' => 'benefit',
                    'tipe_input' => 'skor',
                    'satuan' => 'Skor 1-5',
                    'keterangan' => 'Semakin tinggi berarti makin mudah dipelajari pegawai baru.',
                    'bobot' => 25,
                    'urutan' => 2,
                ],
                [
                    'kode' => 'C3',
                    'nama' => 'Biaya Pengembangan',
                    'atribut' => 'cost',
                    'tipe_input' => 'skor',
                    'satuan' => 'Rupiah',
                    'keterangan' => 'Estimasi biaya pembuatan dan pemasangan modul.',
                    'bobot' => 25,
                    'urutan' => 3,
                ],
                [
                    'kode' => 'C4',
                    'nama' => 'Waktu Pengerjaan',
                    'atribut' => 'cost',
                    'tipe_input' => 'skor',
                    'satuan' => 'Minggu',
                    'keterangan' => 'Perkiraan lama pengerjaan sampai siap dipakai.',
                    'bobot' => 15,
                    'urutan' => 4,
                ],
            ];

            $kritModels = [];
            foreach ($kritData as $item) {
                $kritModels[$item['kode']] = Kriteria::create(array_merge($item, [
                    'sesi_keputusan_id' => $sesi->id,
                ]));
            }

            $sesi->update([
                'biaya_kriteria_id' => $kritModels['C3']->id,
            ]);

            $matriks = [
                'A1' => ['C1' => 5, 'C2' => 4, 'C3' => 4500000, 'C4' => 3],
                'A2' => ['C1' => 4, 'C2' => 5, 'C3' => 3500000, 'C4' => 2],
                'A3' => ['C1' => 3, 'C2' => 3, 'C3' => 6000000, 'C4' => 5],
                'A4' => ['C1' => 4, 'C2' => 4, 'C3' => 5000000, 'C4' => 4],
            ];

            foreach ($matriks as $kodeAlt => $kolom) {
                foreach ($kolom as $kodeKrit => $nilai) {
                    NilaiSkor::create([
                        'alternatif_id' => $altModels[$kodeAlt]->id,
                        'kriteria_id' => $kritModels[$kodeKrit]->id,
                        'nilai' => $nilai,
                    ]);
                }
            }

            return $sesi->fresh();
        });
    }

    /**
     * Duplikat satu sesi TOPSIS modular beserta seluruh alternatif, kriteria, bobot, nilai, dan skenario.
     */
    public function duplikatSesiModular(SesiKeputusan $sumber, User $user, ?string $namaBaru = null): SesiKeputusan
    {
        $sumber->loadMissing(['alternatif.nilaiSkor', 'kriteria', 'skenarioBobot']);

        return DB::transaction(function () use ($sumber, $user, $namaBaru): SesiKeputusan {
            $duplikat = SesiKeputusan::create([
                'user_id' => $user->id,
                'mode' => SesiKeputusan::MODE_MODULAR,
                'nama' => $namaBaru ?? ($sumber->nama . ' (Salinan)'),
                'deskripsi' => $sumber->deskripsi,
                'tujuan' => $sumber->tujuan,
                'is_simulasi' => false,
                'is_aktif' => true,
                'tarif_per_jam' => 0,
                'kapasitas_tim_per_minggu' => 1,
                'ump_referensi' => 0,
                'jam_kerja_per_bulan' => 1,
                'anggaran_ilustrasi' => $sumber->anggaran_ilustrasi,
                'biaya_kriteria_id' => null,
            ]);

            $kritMap = [];
            foreach ($sumber->kriteria as $krit) {
                $kritBaru = Kriteria::create([
                    'sesi_keputusan_id' => $duplikat->id,
                    'kode' => $krit->kode,
                    'nama' => $krit->nama,
                    'atribut' => $krit->atribut,
                    'tipe_input' => $krit->tipe_input,
                    'aturan_khusus' => $krit->aturan_khusus,
                    'satuan' => $krit->satuan,
                    'keterangan' => $krit->keterangan,
                    'sumber_penilai' => $krit->sumber_penilai,
                    'bobot' => $krit->bobot,
                    'alasan_bobot' => $krit->alasan_bobot,
                    'pedoman_skor' => $krit->pedoman_skor,
                    'urutan' => $krit->urutan,
                ]);
                $kritMap[$krit->id] = $kritBaru->id;
            }

            if ($sumber->biaya_kriteria_id && isset($kritMap[$sumber->biaya_kriteria_id])) {
                $duplikat->update(['biaya_kriteria_id' => $kritMap[$sumber->biaya_kriteria_id]]);
            }

            foreach ($sumber->alternatif as $alt) {
                $altBaru = Alternatif::create([
                    'sesi_keputusan_id' => $duplikat->id,
                    'kode' => $alt->kode,
                    'nama' => $alt->nama,
                    'masalah_dasar' => $alt->masalah_dasar,
                    'pengguna_utama' => $alt->pengguna_utama,
                    'khusus_admin' => $alt->khusus_admin,
                    'catatan' => $alt->catatan,
                    'biaya_non_sdm' => $alt->biaya_non_sdm,
                    'urutan' => $alt->urutan,
                ]);

                foreach ($alt->nilaiSkor as $ns) {
                    if (isset($kritMap[$ns->kriteria_id])) {
                        NilaiSkor::create([
                            'alternatif_id' => $altBaru->id,
                            'kriteria_id' => $kritMap[$ns->kriteria_id],
                            'nilai' => $ns->nilai,
                            'sumber_penilai' => $ns->sumber_penilai,
                            'alasan' => $ns->alasan,
                        ]);
                    }
                }
            }

            foreach ($sumber->skenarioBobot as $sken) {
                SkenarioBobot::create([
                    'sesi_keputusan_id' => $duplikat->id,
                    'kode' => $sken->kode,
                    'nama' => $sken->nama,
                    'deskripsi' => $sken->deskripsi,
                    'is_bawaan' => false,
                    'bobot_map' => $sken->bobot_map,
                    'urutan' => $sken->urutan,
                ]);
            }

            return $duplikat->fresh();
        });
    }

    private function isiDataWorkbookV3(SesiKeputusan $sesi): void
    {
        // 1. Alternatif (A1-A5)
        $alternatifMap = [];
        foreach ($this->dataAlternatifV3() as $item) {
            $alternatifMap[$item['kode']] = Alternatif::updateOrCreate(
                [
                    'sesi_keputusan_id' => $sesi->id,
                    'kode' => $item['kode'],
                ],
                $item
            );
        }

        // 2. Kriteria (C1-C6) dan Bobot
        $kriteriaMap = [];
        foreach ($this->dataKriteriaV3() as $item) {
            $kriteriaMap[$item['kode']] = Kriteria::updateOrCreate(
                [
                    'sesi_keputusan_id' => $sesi->id,
                    'kode' => $item['kode'],
                ],
                $item
            );
        }

        // 3. Rincian Tugas & Jam (28 baris)
        foreach ($this->dataTugasV3() as $kodeAlt => $daftarTugas) {
            $alt = $alternatifMap[$kodeAlt];
            EstimasiTugas::where('alternatif_id', $alt->id)->delete();

            foreach ($daftarTugas as $idx => [$namaTugas, $jam]) {
                EstimasiTugas::create([
                    'alternatif_id' => $alt->id,
                    'nama_tugas' => $namaTugas,
                    'jam' => $jam,
                    'urutan' => $idx + 1,
                ]);
            }
        }

        // 4. Skor Penilaian (20 sel: A1-A5 x C1, C2, C3, C6)
        foreach ($this->dataSkorV3() as [$kodeAlt, $kodeKrit, $nilai, $sumberPenilai, $alasan]) {
            NilaiSkor::updateOrCreate(
                [
                    'alternatif_id' => $alternatifMap[$kodeAlt]->id,
                    'kriteria_id' => $kriteriaMap[$kodeKrit]->id,
                ],
                [
                    'nilai' => $nilai,
                    'sumber_penilai' => $sumberPenilai,
                    'alasan' => $alasan,
                ]
            );
        }

        // 5. Skenario Bobot untuk Uji Sensitivitas (6 skenario)
        foreach ($this->dataSkenarioV3() as $item) {
            SkenarioBobot::updateOrCreate(
                [
                    'sesi_keputusan_id' => $sesi->id,
                    'kode' => $item['kode'],
                ],
                $item
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dataAlternatifV3(): array
    {
        return [
            [
                'kode' => 'A1',
                'nama' => 'Pengingat jadwal pengambilan',
                'masalah_dasar' => 'Pembeli tidak diingatkan jadwal pengambilan; pesanan "Siap Diambil" otomatis batal 1 jam setelah jam ambil. Pembatalan lain harus lewat chat admin.',
                'pengguna_utama' => 'Pelanggan website',
                'khusus_admin' => false,
                'catatan' => 'Pengingat lewat WhatsApp (aplikasi pihak ketiga): perlu layanan pengiriman dan biaya tambahan.',
                'biaya_non_sdm' => 300000,
                'urutan' => 1,
            ],
            [
                'kode' => 'A2',
                'nama' => 'Notifikasi stok menipis untuk admin',
                'masalah_dasar' => 'Admin baru tahu stok menipis saat ada yang memesan atau saat memeriksa manual.',
                'pengguna_utama' => 'Admin toko',
                'khusus_admin' => true,
                'catatan' => null,
                'biaya_non_sdm' => 0,
                'urutan' => 2,
            ],
            [
                'kode' => 'A3',
                'nama' => 'Harga grosir (rim dan karton)',
                'masalah_dasar' => 'Produk hanya punya harga eceran dan harga diskon, tanpa tingkatan harga grosir.',
                'pengguna_utama' => 'Pelanggan dan admin',
                'khusus_admin' => false,
                'catatan' => null,
                'biaya_non_sdm' => 0,
                'urutan' => 3,
            ],
            [
                'kode' => 'A4',
                'nama' => 'Laporan penjualan otomatis',
                'masalah_dasar' => 'Laporan penjualan masih dibuat manual (buka, filter, ekspor sendiri). Diusulkan: rekap otomatis dan produk terlaris.',
                'pengguna_utama' => 'Admin toko',
                'khusus_admin' => true,
                'catatan' => 'Kemampuan baru, bukan perbaikan laporan lama.',
                'biaya_non_sdm' => 0,
                'urutan' => 4,
            ],
            [
                'kode' => 'A5',
                'nama' => 'Rating dan ulasan produk',
                'masalah_dasar' => 'Pembeli tidak bisa melihat atau memberi penilaian/ulasan, sehingga sulit menilai kualitas produk sebelum booking.',
                'pengguna_utama' => 'Pelanggan website',
                'khusus_admin' => false,
                'catatan' => '[Konfirmasi] usulan baru, belum diputuskan.',
                'biaya_non_sdm' => 0,
                'urutan' => 5,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dataKriteriaV3(): array
    {
        return [
            [
                'kode' => 'C1',
                'nama' => 'Manfaat',
                'atribut' => 'benefit',
                'tipe_input' => 'skor',
                'aturan_khusus' => null,
                'satuan' => 'Skor 1-5',
                'sumber_penilai' => 'Manajer toko (simulasi)',
                'bobot' => 20,
                'alasan_bobot' => 'Fitur harus membawa manfaat nyata bagi operasional dan penjualan, tetapi bukan satu-satunya pertimbangan.',
                'pedoman_skor' => [
                    '1' => 'Hampir tidak membantu admin maupun pelanggan.',
                    '2' => 'Manfaat kecil; pekerjaan tetap sama.',
                    '3' => 'Membantu sebagian pekerjaan admin atau pengalaman pelanggan.',
                    '4' => 'Jelas mengurangi pekerjaan manual atau mempermudah booking.',
                    '5' => 'Berdampak langsung pada operasional dan/atau jumlah booking/omzet.',
                ],
                'urutan' => 1,
            ],
            [
                'kode' => 'C2',
                'nama' => 'Urgensi kebutuhan',
                'atribut' => 'benefit',
                'tipe_input' => 'skor',
                'aturan_khusus' => null,
                'satuan' => 'Skor 1-5',
                'sumber_penilai' => 'Admin dan manajer toko, dasar Data',
                'bobot' => 25,
                'alasan_bobot' => 'Bobot terbesar: toko kecil perlu menyelesaikan masalah yang sudah mengganggu lebih dulu.',
                'pedoman_skor' => [
                    '1' => 'Dapat ditunda lebih dari 1 tahun.',
                    '2' => 'Dapat ditunda 6-12 bulan.',
                    '3' => 'Dibutuhkan dalam 3-6 bulan.',
                    '4' => 'Dibutuhkan dalam 1-3 bulan; kendala sering muncul.',
                    '5' => 'Dibutuhkan segera (<1 bulan); kendala hampir setiap hari.',
                ],
                'urutan' => 2,
            ],
            [
                'kode' => 'C3',
                'nama' => 'Jumlah pengguna terdampak',
                'atribut' => 'benefit',
                'tipe_input' => 'skor',
                'aturan_khusus' => 'c3_admin_satu',
                'satuan' => 'Skor 1-5',
                'sumber_penilai' => 'Otomatis dari Data',
                'bobot' => 15,
                'alasan_bobot' => 'Pelanggan website masih sedikit dan fitur untuk admin tetap bernilai, sehingga bobot tidak dibuat besar.',
                'pedoman_skor' => [
                    '1' => 'Hanya admin toko yang terdampak.',
                    '2' => 'Kurang dari 10% pelanggan.',
                    '3' => '10-30% pelanggan.',
                    '4' => '31-60% pelanggan.',
                    '5' => 'Lebih dari 60% pelanggan.',
                ],
                'urutan' => 3,
            ],
            [
                'kode' => 'C4',
                'nama' => 'Biaya pengembangan',
                'atribut' => 'cost',
                'tipe_input' => 'biaya_otomatis',
                'aturan_khusus' => null,
                'satuan' => 'Rupiah',
                'sumber_penilai' => 'Pengembang: Alternatif (Estimasi)',
                'bobot' => 20,
                'alasan_bobot' => 'Anggaran pengembangan terbatas dan ditanggung langsung pemilik.',
                'pedoman_skor' => null,
                'urutan' => 4,
            ],
            [
                'kode' => 'C5',
                'nama' => 'Waktu pengembangan',
                'atribut' => 'cost',
                'tipe_input' => 'waktu_otomatis',
                'aturan_khusus' => null,
                'satuan' => 'Minggu',
                'sumber_penilai' => 'Pengembang: Alternatif (Estimasi)',
                'bobot' => 10,
                'alasan_bobot' => 'Waktu penting, tetapi tidak ada tenggat peluncuran yang ketat.',
                'pedoman_skor' => null,
                'urutan' => 5,
            ],
            [
                'kode' => 'C6',
                'nama' => 'Risiko teknis',
                'atribut' => 'cost',
                'tipe_input' => 'skor',
                'aturan_khusus' => null,
                'satuan' => 'Skor 1-5 (5 = risiko tertinggi)',
                'sumber_penilai' => 'Pengembang (kelompok)',
                'bobot' => 10,
                'alasan_bobot' => 'Risiko gagal perlu dihindari, tetapi dapat diuji bertahap.',
                'pedoman_skor' => [
                    '1' => 'Sederhana, tanpa perubahan struktur basis data.',
                    '2' => 'Perubahan kecil pada basis data; teknologi dikuasai tim.',
                    '3' => 'Ada tabel/logika baru; perlu pengujian cukup.',
                    '4' => 'Logika kompleks, bergantung modul lain atau layanan pihak ketiga; pengujian ekstensif.',
                    '5' => 'Teknologi baru/belum dikuasai atau sangat rentan gagal.',
                ],
                'urutan' => 6,
            ],
        ];
    }

    /**
     * @return array<string, array<int, array{0: string, 1: float}>>
     */
    private function dataTugasV3(): array
    {
        return [
            'A1' => [
                ['Tabel log pengingat', 5],
                ['Penjadwal pengiriman pengingat (H-1 dan 1 jam sebelum ambil)', 14],
                ['Integrasi layanan WhatsApp pihak ketiga', 16],
                ['Template pesan dan pengaturan waktu oleh admin', 9],
                ['Pengujian dan perbaikan', 16],
            ],
            'A2' => [
                ['Kolom batas minimum stok per produk', 6],
                ['Pengecekan stok terjadwal', 16],
                ['Panel notifikasi di dasbor admin', 20],
                ['Pengaturan batas oleh admin', 10],
                ['Pengujian dan perbaikan', 18],
            ],
            'A3' => [
                ['Tabel harga bertingkat (rim, karton)', 14],
                ['Halaman admin kelola tingkat harga', 24],
                ['Tampilan harga grosir di katalog', 22],
                ['Perhitungan otomatis saat booking', 30],
                ['Pengisian data harga awal', 8],
                ['Pengujian dan perbaikan', 22],
            ],
            'A4' => [
                ['Query agregasi booking selesai', 30],
                ['Halaman laporan harian dan bulanan', 34],
                ['Produk terlaris', 24],
                ['Grafik penjualan', 26],
                ['Ekspor Excel/PDF', 26],
                ['Pengujian dan validasi angka', 30],
            ],
            'A5' => [
                ['Tabel ulasan', 8],
                ['Formulir ulasan (hanya pembeli dengan pesanan selesai)', 22],
                ['Tampilan bintang dan ulasan di halaman produk', 20],
                ['Moderasi komentar oleh admin', 24],
                ['Aturan pencegahan spam', 8],
                ['Pengujian dan perbaikan', 18],
            ],
        ];
    }

    /**
     * @return array<int, array{0: string, 1: string, 2: int, 3: string, 4: string}>
     */
    private function dataSkorV3(): array
    {
        return [
            ['A1', 'C1', 4, 'Manajer toko (simulasi)', 'Mengurangi pesanan hangus karena pembeli lupa jadwal ambil; admin tidak perlu menghubungi satu per satu.'],
            ['A1', 'C2', 4, 'Admin dan manajer toko (simulasi)', 'Auto-batal 14 kali dalam 3 bulan (4.7 per bulan, 8.0% dari pesanan). Pembatalan lain harus lewat chat admin (9 kali), sehingga jadwal ambil sering lepas dari sistem.'],
            ['A1', 'C3', 5, 'Data (otomatis)', 'Pelanggan yang menerima jadwal ambil = 93.8% dari 96 pelanggan (pedoman: >60% = skor 5).'],
            ['A1', 'C6', 4, 'Pengembang (kelompok)', 'Pengingat dikirim lewat WhatsApp (aplikasi pihak ketiga, di luar sistem website), jadi bergantung layanan luar; perlu tabel log dan penjadwal baru.'],

            ['A2', 'C1', 4, 'Manajer toko (simulasi)', 'Mencegah booking melebihi stok dan menghemat pengecekan manual; manfaat jelas tetapi terbatas pada sisi admin.'],
            ['A2', 'C2', 3, 'Admin dan manajer toko (simulasi)', 'Kendala stok 9 kali dalam 3 bulan (3.0 per bulan): 6 pesanan dibatalkan karena stok habis, 3 kali stok menipis terlambat diketahui.'],
            ['A2', 'C3', 1, 'Data (otomatis)', 'Hanya admin toko yang terdampak (pedoman: skor 1).'],
            ['A2', 'C6', 2, 'Pengembang (kelompok)', 'Perubahan kecil: satu kolom batas stok dan pengecekan terjadwal; tidak mengubah alur booking.'],

            ['A3', 'C1', 5, 'Manajer toko (simulasi)', 'Berdampak langsung pada nilai booking: pesanan rim/karton menyumbang 49% omzet pesanan selesai.'],
            ['A3', 'C2', 3, 'Admin dan manajer toko (simulasi)', 'Admin menerima 21 pertanyaan harga grosir dalam 3 bulan (7.0 per bulan); kebutuhan ada tetapi belum menghambat operasional.'],
            ['A3', 'C3', 3, 'Data (otomatis)', 'Pelanggan yang pernah memesan rim/karton = 18.8% (pedoman: 10-30% = skor 3).'],
            ['A3', 'C6', 4, 'Pengembang (kelompok)', 'Mengubah tampilan katalog dan perhitungan booking (alur inti); logika bertingkat perlu pengujian ekstensif.'],

            ['A4', 'C1', 3, 'Manajer toko (simulasi)', 'Membantu keputusan stok dan menghemat waktu rekap, tetapi tidak berdampak langsung pada pelanggan.'],
            ['A4', 'C2', 3, 'Admin dan manajer toko (simulasi)', 'Admin menghabiskan rata-rata 16 jam per bulan untuk rekap manual; rutin tetapi tidak mendesak.'],
            ['A4', 'C3', 1, 'Data (otomatis)', 'Hanya admin toko yang terdampak (pedoman: skor 1).'],
            ['A4', 'C6', 3, 'Pengembang (kelompok)', 'Hanya membaca data booking, tidak mengubah alur; risiko pada akurasi angka dan kelengkapan status booking.'],

            ['A5', 'C1', 3, 'Manajer toko (simulasi)', 'Membantu pembeli menilai produk; dampak ke jumlah booking tidak langsung dan sulit diukur.'],
            ['A5', 'C2', 2, 'Admin dan manajer toko (simulasi)', 'Tidak ada kejadian masalah terukur; kebutuhan bersifat peningkatan pengalaman pembeli.'],
            ['A5', 'C3', 4, 'Data (otomatis)', 'Pelanggan berulang (>=2 pesanan selesai) yang berpotensi menulis dan membaca ulasan = 33.3% (pedoman: 31-60% = skor 4).'],
            ['A5', 'C6', 3, 'Pengembang (kelompok)', 'Tabel dan formulir baru serta moderasi; teknis sederhana, tetapi perlu pencegahan spam.'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dataSkenarioV3(): array
    {
        return [
            [
                'kode' => 'SK1',
                'nama' => 'Sudut pandang manajer toko (responden lama R1)',
                'deskripsi' => 'Skenario bobot simulasi manajer toko dari sheet Uji.',
                'is_bawaan' => true,
                'bobot_map' => ['C1' => 25, 'C2' => 25, 'C3' => 20, 'C4' => 15, 'C5' => 5, 'C6' => 10],
                'urutan' => 1,
            ],
            [
                'kode' => 'SK2',
                'nama' => 'Sudut pandang manajer operasional (R2)',
                'deskripsi' => 'Skenario bobot simulasi manajer operasional dari sheet Uji.',
                'is_bawaan' => true,
                'bobot_map' => ['C1' => 20, 'C2' => 20, 'C3' => 15, 'C4' => 25, 'C5' => 15, 'C6' => 5],
                'urutan' => 2,
            ],
            [
                'kode' => 'SK3',
                'nama' => 'Sudut pandang admin toko (R3)',
                'deskripsi' => 'Skenario bobot simulasi admin toko dari sheet Uji.',
                'is_bawaan' => true,
                'bobot_map' => ['C1' => 15, 'C2' => 30, 'C3' => 10, 'C4' => 20, 'C5' => 10, 'C6' => 15],
                'urutan' => 3,
            ],
            [
                'kode' => 'S1',
                'nama' => 'Biaya dan waktu diprioritaskan',
                'deskripsi' => 'Uji skenario S1 dengan prioritas pada efisiensi biaya dan waktu.',
                'is_bawaan' => true,
                'bobot_map' => ['C1' => 10, 'C2' => 15, 'C3' => 10, 'C4' => 35, 'C5' => 20, 'C6' => 10],
                'urutan' => 4,
            ],
            [
                'kode' => 'S2',
                'nama' => 'Manfaat dan urgensi diprioritaskan',
                'deskripsi' => 'Uji skenario S2 dengan prioritas pada manfaat dan urgensi kebutuhan.',
                'is_bawaan' => true,
                'bobot_map' => ['C1' => 30, 'C2' => 35, 'C3' => 15, 'C4' => 10, 'C5' => 5, 'C6' => 5],
                'urutan' => 5,
            ],
            [
                'kode' => 'S3',
                'nama' => 'Pengguna terdampak dan risiko rendah diprioritaskan',
                'deskripsi' => 'Uji skenario S3 dengan prioritas pada jangkauan pengguna dan risiko rendah.',
                'is_bawaan' => true,
                'bobot_map' => ['C1' => 15, 'C2' => 15, 'C3' => 30, 'C4' => 10, 'C5' => 10, 'C6' => 20],
                'urutan' => 6,
            ],
        ];
    }
}
