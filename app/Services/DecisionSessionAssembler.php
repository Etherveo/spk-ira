<?php

namespace App\Services;

use App\Domain\Decision\CostTimeEstimator;
use App\Domain\Decision\DecisionMatrixValidator;
use App\Domain\Decision\TopsisEngine;
use App\Models\SesiKeputusan;

use Illuminate\Support\Facades\Route;

class DecisionSessionAssembler
{
    public function __construct(
        private readonly CostTimeEstimator $estimator = new CostTimeEstimator(),
        private readonly DecisionMatrixValidator $validator = new DecisionMatrixValidator(),
        private readonly TopsisEngine $topsisEngine = new TopsisEngine(),
    ) {}

    /**
     * Susun konteks lengkap satu sesi keputusan dari Eloquent lalu jalankan pure domain services.
     *
     * @return array<string, mixed>
     */
    public function bangunKonteksSesi(?SesiKeputusan $sesi): array
    {
        if (! $sesi) {
            return [
                'sesi' => null,
                'alternatif' => [],
                'kriteria' => [],
                'skenario_bobot' => [],
                'referensi_ump' => ['tarif_setara_ump' => 0.0, 'rasio_ump' => 0.0],
                'ringkasan_estimasi' => [],
                'matriks_x' => [],
                'validasi' => [
                    'status_keseluruhan' => 'ADA YANG PERIKSA',
                    'dapat_hitung' => false,
                    'items' => [],
                ],
                'hasil_topsis' => null,
                'prioritas_utama' => null,
                'steps' => $this->bangunStepperKosong(),
            ];
        }

        $sesi->loadMissing([
            'alternatif.estimasiTugas',
            'alternatif.nilaiSkor',
            'kriteria',
            'skenarioBobot',
        ]);

        $referensiUmp = $this->estimator->hitungReferensiUmp(
            (float) $sesi->tarif_per_jam,
            (float) $sesi->ump_referensi,
            (int) $sesi->jam_kerja_per_bulan
        );

        $alternatifArray = [];
        $ringkasanEstimasi = [];
        $skorLookup = [];

        foreach ($sesi->alternatif as $alt) {
            $jamTugas = $alt->estimasiTugas
                ->pluck('jam')
                ->map(static fn ($j): float => (float) $j)
                ->all();

            $est = $this->estimator->hitungUntukAlternatif(
                $jamTugas,
                (float) $sesi->tarif_per_jam,
                (float) $sesi->kapasitas_tim_per_minggu,
                (float) $alt->biaya_non_sdm
            );

            $ringkasanEstimasi[$alt->kode] = $est;

            $alternatifArray[] = [
                'id' => $alt->id,
                'kode' => $alt->kode,
                'nama' => $alt->nama,
                'masalah_dasar' => $alt->masalah_dasar,
                'pengguna_utama' => $alt->pengguna_utama,
                'khusus_admin' => (bool) $alt->khusus_admin,
                'catatan' => $alt->catatan,
                'biaya_non_sdm' => (float) $alt->biaya_non_sdm,
                'urutan' => (int) $alt->urutan,
                'biaya' => $est['total_biaya'],
                'waktu' => $est['waktu_minggu'],
                'total_jam' => $est['total_jam'],
                'jumlah_tugas' => $est['jumlah_tugas'],
                'estimasi_lengkap' => $est['lengkap'],
            ];

            foreach ($alt->nilaiSkor as $skor) {
                $skorLookup[$alt->id][$skor->kriteria_id] = $skor->nilai;
            }
        }

        $kriteriaArray = [];
        foreach ($sesi->kriteria as $krit) {
            $kriteriaArray[] = [
                'id' => $krit->id,
                'kode' => $krit->kode,
                'nama' => $krit->nama,
                'atribut' => $krit->atribut,
                'tipe_input' => $krit->tipe_input,
                'aturan_khusus' => $krit->aturan_khusus,
                'satuan' => $krit->satuan,
                'sumber_penilai' => $krit->sumber_penilai,
                'bobot' => (float) $krit->bobot,
                'alasan_bobot' => $krit->alasan_bobot,
                'pedoman_skor' => $krit->pedoman_skor,
                'urutan' => (int) $krit->urutan,
            ];
        }

        $matriksX = [];
        foreach ($sesi->alternatif as $alt) {
            $est = $ringkasanEstimasi[$alt->kode];
            foreach ($sesi->kriteria as $krit) {
                if ($krit->tipe_input === 'biaya_otomatis') {
                    $matriksX[$alt->kode][$krit->kode] = $est['lengkap'] ? $est['total_biaya'] : null;
                } elseif ($krit->tipe_input === 'waktu_otomatis') {
                    $matriksX[$alt->kode][$krit->kode] = $est['lengkap'] ? $est['waktu_minggu'] : null;
                } else {
                    $matriksX[$alt->kode][$krit->kode] = $skorLookup[$alt->id][$krit->id] ?? null;
                }
            }
        }

        $skenarioArray = [];
        foreach ($sesi->skenarioBobot as $sk) {
            $skenarioArray[] = [
                'id' => $sk->id,
                'kode' => $sk->kode,
                'nama' => $sk->nama,
                'deskripsi' => $sk->deskripsi,
                'is_bawaan' => (bool) $sk->is_bawaan,
                'bobot_map' => $sk->bobot_map ?? [],
                'urutan' => (int) $sk->urutan,
            ];
        }

        $validasiAwal = $this->validator->validasiKelengkapanSesi(
            $alternatifArray,
            $kriteriaArray,
            $matriksX,
            $ringkasanEstimasi,
            $skenarioArray
        );

        $hasilTopsis = null;
        if ($validasiAwal['dapat_hitung']) {
            $hasil = $this->topsisEngine->hitung(
                $alternatifArray,
                $kriteriaArray,
                $matriksX,
                (float) $sesi->anggaran_ilustrasi
            );
            if ($hasil['valid']) {
                $hasilTopsis = $hasil;
            }
        }

        $validasi = $this->validator->validasiKelengkapanSesi(
            $alternatifArray,
            $kriteriaArray,
            $matriksX,
            $ringkasanEstimasi,
            $skenarioArray,
            $hasilTopsis
        );

        $prioritasUtama = $hasilTopsis['urutan_prioritas'][0] ?? null;
        $steps = $this->bangunSteps($alternatifArray, $validasi, $hasilTopsis);

        return [
            'sesi' => $sesi,
            'alternatif' => $alternatifArray,
            'kriteria' => $kriteriaArray,
            'skenario_bobot' => $skenarioArray,
            'referensi_ump' => $referensiUmp,
            'ringkasan_estimasi' => $ringkasanEstimasi,
            'matriks_x' => $matriksX,
            'validasi' => $validasi,
            'hasil_topsis' => $hasilTopsis,
            'prioritas_utama' => $prioritasUtama,
            'steps' => $steps,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $alternatif
     * @param  array{status_keseluruhan: string, dapat_hitung: bool, items: array<int, array<string, mixed>>}  $validasi
     * @param  array<string, mixed>|null  $hasilTopsis
     * @return array<int, array<string, mixed>>
     */
    private function bangunSteps(array $alternatif, array $validasi, ?array $hasilTopsis): array
    {
        $itemsByNo = [];
        foreach ($validasi['items'] as $item) {
            $itemsByNo[$item['no']] = $item['status'];
        }

        $step1Status = count($alternatif) >= 2 ? 'selesai' : 'belum_lengkap';

        $item1 = $itemsByNo[1] ?? 'PERIKSA';
        $item5 = $itemsByNo[5] ?? 'PERIKSA';
        $item7 = $itemsByNo[7] ?? 'PERIKSA';
        if ($item1 === 'OK' && $item5 === 'OK' && $item7 === 'OK') {
            $step2Status = 'selesai';
        } elseif ($item1 === 'PERHATIAN' && $item5 === 'OK' && $item7 === 'OK') {
            $step2Status = 'perhatian';
        } else {
            $step2Status = 'belum_lengkap';
        }

        $item2 = $itemsByNo[2] ?? 'PERIKSA';
        $item3 = $itemsByNo[3] ?? 'PERIKSA';
        $step3Status = ($item2 === 'OK' && $item3 === 'OK') ? 'selesai' : 'belum_lengkap';

        $item4 = $itemsByNo[4] ?? 'PERIKSA';
        $step4Status = $item4 === 'OK' ? 'selesai' : 'belum_lengkap';

        $topsisValid = $hasilTopsis !== null && ($hasilTopsis['valid'] ?? false);
        $item8 = $itemsByNo[8] ?? 'PERIKSA';
        $step5Status = ($topsisValid && $item8 === 'OK') ? 'selesai' : 'belum_lengkap';

        $item9 = $itemsByNo[9] ?? 'PERIKSA';
        $step6Status = ($topsisValid && $item9 === 'OK') ? 'selesai' : 'belum_lengkap';

        return [
            [
                'nomor' => 1,
                'label' => 'Alternatif',
                'status' => $step1Status,
                'href' => Route::has('alternatif.index') ? route('alternatif.index') : null,
                'keterangan_status' => null,
            ],
            [
                'nomor' => 2,
                'label' => 'Kriteria & Bobot',
                'status' => $step2Status,
                'href' => Route::has('kriteria-bobot.index') ? route('kriteria-bobot.index') : null,
                'keterangan_status' => null,
            ],
            [
                'nomor' => 3,
                'label' => 'Input Skor',
                'status' => $step3Status,
                'href' => Route::has('skor.index') ? route('skor.index') : null,
                'keterangan_status' => null,
            ],
            [
                'nomor' => 4,
                'label' => 'Biaya & Waktu',
                'status' => $step4Status,
                'href' => Route::has('estimasi.index') ? route('estimasi.index') : null,
                'keterangan_status' => null,
            ],
            [
                'nomor' => 5,
                'label' => 'Hasil & Prioritas',
                'status' => $step5Status,
                'href' => Route::has('hasil.index') ? route('hasil.index') : null,
                'keterangan_status' => null,
            ],
            [
                'nomor' => 6,
                'label' => 'Analisis Lanjutan',
                'status' => $step6Status,
                'href' => Route::has('analisis.sensitivitas') ? route('analisis.sensitivitas') : null,
                'keterangan_status' => null,
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function bangunStepperKosong(): array
    {
        return [
            ['nomor' => 1, 'label' => 'Alternatif', 'status' => 'belum_lengkap', 'href' => null, 'keterangan_status' => 'Segera hadir'],
            ['nomor' => 2, 'label' => 'Kriteria & Bobot', 'status' => 'belum_lengkap', 'href' => null, 'keterangan_status' => 'Segera hadir'],
            ['nomor' => 3, 'label' => 'Input Skor', 'status' => 'belum_lengkap', 'href' => null, 'keterangan_status' => 'Segera hadir'],
            ['nomor' => 4, 'label' => 'Biaya & Waktu', 'status' => 'belum_lengkap', 'href' => null, 'keterangan_status' => 'Segera hadir'],
            ['nomor' => 5, 'label' => 'Hasil & Prioritas', 'status' => 'belum_lengkap', 'href' => null, 'keterangan_status' => 'Segera hadir'],
            ['nomor' => 6, 'label' => 'Analisis Lanjutan', 'status' => 'belum_lengkap', 'href' => null, 'keterangan_status' => 'Segera hadir'],
        ];
    }
}
