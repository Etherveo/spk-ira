<?php

namespace App\Domain\Decision;

class SawComparator
{
    private const TIE_EPSILON = 1e-12;

    /**
     * Hitung pembanding Simple Additive Weighting (SAW) memakai data dan bobot yang sama
     * dengan TOPSIS, lalu bandingkan skor V dan peringkat keduanya.
     * Rumus SAW:
     * - Normalisasi benefit: r_ij = x_ij / max(x_j)
     * - Normalisasi cost: r_ij = min(x_j) / x_ij
     * - Nilai SAW: V_SAW_i = sum(w_j * r_ij)
     *
     * @param  array<string, mixed>  $hasilTopsis  Output valid dari TopsisEngine::hitung()
     * @return array<string, mixed>
     */
    public function bandingkan(array $hasilTopsis): array
    {
        $alternatif = $hasilTopsis['alternatif'];
        $kriteria = $hasilTopsis['kriteria'];
        $matriksX = $hasilTopsis['matriks_x'];
        $bobotW = $hasilTopsis['bobot_w'];
        $vTopsis = $hasilTopsis['v'];
        $peringkatTopsis = $hasilTopsis['peringkat'];

        $normalisasi = [];
        $peringatan = [];

        foreach ($kriteria as $krit) {
            $kodeKrit = $krit['kode'];
            $isBenefit = strtolower((string) $krit['atribut']) === 'benefit';

            $kolom = array_map(
                static fn (array $alt) => (float) $matriksX[$alt['kode']][$kodeKrit],
                $alternatif
            );
            $maxVal = max($kolom);
            $minVal = min($kolom);

            if (! $isBenefit && $minVal <= 0.0) {
                $peringatan[] = "Kriteria cost {$kodeKrit} memiliki nilai <= 0 sehingga pembagi SAW disesuaikan menjadi 0.";
            }

            foreach ($alternatif as $alt) {
                $kodeAlt = $alt['kode'];
                $x = (float) $matriksX[$kodeAlt][$kodeKrit];

                if ($isBenefit) {
                    $r = $maxVal > 0.0 ? ($x / $maxVal) : 0.0;
                } else {
                    $r = ($x > 0.0 && $minVal > 0.0) ? ($minVal / $x) : 0.0;
                }

                $normalisasi[$kodeAlt][$kodeKrit] = $r;
            }
        }

        $vSaw = [];
        foreach ($alternatif as $alt) {
            $kodeAlt = $alt['kode'];
            $total = 0.0;
            foreach ($kriteria as $krit) {
                $kodeKrit = $krit['kode'];
                $total += $bobotW[$kodeKrit] * $normalisasi[$kodeAlt][$kodeKrit];
            }
            $vSaw[$kodeAlt] = $total;
        }

        $peringkatSaw = [];
        foreach ($alternatif as $alt) {
            $kodeA = $alt['kode'];
            $vA = $vSaw[$kodeA];
            $lebihTinggi = 0;
            foreach ($alternatif as $other) {
                if ($vSaw[$other['kode']] > $vA + self::TIE_EPSILON) {
                    $lebihTinggi++;
                }
            }
            $peringkatSaw[$kodeA] = $lebihTinggi + 1;
        }

        $perbandingan = [];
        $jumlahBerbeda = 0;
        foreach ($alternatif as $alt) {
            $kodeAlt = $alt['kode'];
            $rSaw = $peringkatSaw[$kodeAlt];
            $rTopsis = $peringkatTopsis[$kodeAlt];
            $selisih = $rTopsis - $rSaw;
            $sama = $selisih === 0;
            if (! $sama) {
                $jumlahBerbeda++;
            }

            $perbandingan[] = [
                'kode' => $kodeAlt,
                'nama' => $alt['nama'],
                'v_saw' => $vSaw[$kodeAlt],
                'peringkat_saw' => $rSaw,
                'v_topsis' => $vTopsis[$kodeAlt],
                'peringkat_topsis' => $rTopsis,
                'selisih_peringkat' => $selisih,
                'keterangan' => $sama ? 'Peringkat sama' : 'Peringkat berbeda',
            ];
        }

        return [
            'normalisasi' => $normalisasi,
            'v_saw' => $vSaw,
            'peringkat_saw' => $peringkatSaw,
            'perbandingan' => $perbandingan,
            'jumlah_berbeda' => $jumlahBerbeda,
            'warnings' => $peringatan,
        ];
    }
}
