<?php

namespace App\Domain\Decision;

use InvalidArgumentException;

class CostTimeEstimator
{
    /**
     * Hitung tarif setara UMP per jam dan rasio tarif aktual terhadap UMP.
     *
     * @return array{tarif_setara_ump: float, rasio_ump: float}
     */
    public function hitungReferensiUmp(
        float $tarifPerJam,
        float $umpReferensi,
        int $jamKerjaPerBulan
    ): array {
        if ($jamKerjaPerBulan <= 0) {
            throw new InvalidArgumentException('Jam kerja per bulan harus lebih dari 0.');
        }

        $tarifSetaraUmp = $umpReferensi / $jamKerjaPerBulan;
        $rasioUmp = $tarifSetaraUmp > 0.0 ? ($tarifPerJam / $tarifSetaraUmp) : 0.0;

        return [
            'tarif_setara_ump' => $tarifSetaraUmp,
            'rasio_ump' => $rasioUmp,
        ];
    }

    /**
     * Hitung estimasi biaya (C4) dan waktu (C5) untuk satu alternatif berdasarkan rincian tugas.
     * Rumus workbook:
     * - Biaya SDM = total_jam * tarif_per_jam
     * - Total biaya (C4) = biaya_sdm + biaya_non_sdm
     * - Waktu (C5) = ROUNDUP(total_jam / kapasitas_tim_per_minggu, 0)
     *
     * @param  array<int, float|int>  $daftarJamTugas
     * @return array{
     *     jumlah_tugas: int,
     *     total_jam: float,
     *     lengkap: bool,
     *     biaya_sdm: float,
     *     biaya_non_sdm: float,
     *     total_biaya: float,
     *     waktu_minggu: int
     * }
     */
    public function hitungUntukAlternatif(
        array $daftarJamTugas,
        float $tarifPerJam,
        float $kapasitasTimPerMinggu,
        float $biayaNonSdm = 0.0
    ): array {
        if ($tarifPerJam <= 0.0) {
            throw new InvalidArgumentException('Tarif per jam harus lebih dari 0.');
        }
        if ($kapasitasTimPerMinggu <= 0.0) {
            throw new InvalidArgumentException('Kapasitas tim per minggu harus lebih dari 0.');
        }

        $jumlahTugas = 0;
        $totalJam = 0.0;
        foreach ($daftarJamTugas as $jam) {
            $jamFloat = (float) $jam;
            if ($jamFloat > 0.0) {
                $jumlahTugas++;
                $totalJam += $jamFloat;
            }
        }

        $lengkap = $jumlahTugas > 0 && $totalJam > 0.0;
        $biayaSdm = $totalJam * $tarifPerJam;
        $totalBiaya = $biayaSdm + $biayaNonSdm;

        // ROUNDUP(total_jam / kapasitas, 0): kurangi epsilon kecil agar 45/45 tidak meleset ke 2 akibat floating point
        $waktuMinggu = $totalJam > 0.0
            ? (int) ceil(($totalJam / $kapasitasTimPerMinggu) - 1e-12)
            : 0;

        return [
            'jumlah_tugas' => $jumlahTugas,
            'total_jam' => $totalJam,
            'lengkap' => $lengkap,
            'biaya_sdm' => $biayaSdm,
            'biaya_non_sdm' => $biayaNonSdm,
            'total_biaya' => $totalBiaya,
            'waktu_minggu' => $waktuMinggu,
        ];
    }
}
