<?php

namespace App\Domain\Decision;

class SensitivityAnalyzer
{
    private const TIE_EPSILON = 1e-12;

    public function __construct(
        private readonly DecisionMatrixValidator $validator = new DecisionMatrixValidator(),
    ) {}

    /**
     * Evaluasi daftar skenario bobot terhadap hasil TOPSIS dasar (memakai r, r+, dan r- yang sama).
     *
     * @param  array<string, mixed>  $hasilDasar  Output dari TopsisEngine::hitung() yang valid
     * @param  array<int, array{kode: string, nama: string, deskripsi?: string|null, bobot_map: array<string, mixed>}>  $skenarioList
     * @return array<int, array<string, mixed>>
     */
    public function analisisSkenario(array $hasilDasar, array $skenarioList): array
    {
        $kriteria = $hasilDasar['kriteria'];
        $alternatif = $hasilDasar['alternatif'];
        $peringkatDasar = $hasilDasar['peringkat'];

        $hasil = [];
        foreach ($skenarioList as $sk) {
            $bobotMap = [];
            $bobotList = [];
            foreach ($kriteria as $krit) {
                $kodeKrit = $krit['kode'];
                $val = $sk['bobot_map'][$kodeKrit] ?? null;
                $bobotMap[$kodeKrit] = $val;
                $bobotList[] = $val;
            }

            $cekBobot = $this->validator->validasiBobot($bobotList, count($kriteria));
            if (! $cekBobot['valid']) {
                $hasil[] = [
                    'kode' => $sk['kode'],
                    'nama' => $sk['nama'],
                    'deskripsi' => $sk['deskripsi'] ?? null,
                    'valid' => false,
                    'pesan' => $cekBobot['pesan'],
                    'bobot_map' => $bobotMap,
                ];
                continue;
            }

            $total = $cekBobot['total'];
            $w = [];
            foreach ($kriteria as $krit) {
                $kodeKrit = $krit['kode'];
                $w[$kodeKrit] = $total > 0.0 ? ((float) $bobotMap[$kodeKrit] / $total) : 0.0;
            }

            $evaluasi = $this->evaluasiDenganBobotTernormalisasi($hasilDasar, $w);
            $perubahan = [];
            $jumlahBerubah = 0;

            foreach ($alternatif as $alt) {
                $kodeAlt = $alt['kode'];
                // Konvensi workbook Sensitivitas: + berarti turun, - berarti naik, 0 tetap
                $deltaRank = $evaluasi['peringkat'][$kodeAlt] - $peringkatDasar[$kodeAlt];
                $perubahan[$kodeAlt] = $deltaRank;
                if ($deltaRank !== 0) {
                    $jumlahBerubah++;
                }
            }

            $hasil[] = [
                'kode' => $sk['kode'],
                'nama' => $sk['nama'],
                'deskripsi' => $sk['deskripsi'] ?? null,
                'valid' => true,
                'pesan' => empty($cekBobot['peringatan']) ? 'OK' : $cekBobot['peringatan'][0],
                'bobot_map' => $bobotMap,
                'w' => $w,
                'd_plus' => $evaluasi['d_plus'],
                'd_minus' => $evaluasi['d_minus'],
                'v' => $evaluasi['v'],
                'peringkat' => $evaluasi['peringkat'],
                'urutan_unik' => $evaluasi['urutan_unik'],
                'peringkat_1' => $evaluasi['peringkat_1'],
                'perubahan' => $perubahan,
                'jumlah_berubah' => $jumlahBerubah,
            ];
        }

        return $hasil;
    }

    /**
     * Uji One-at-a-Time (OAT): ubah satu bobot kriteria per kali dengan delta tertentu,
     * bobot kriteria lain dipertahankan lalu seluruhnya dinormalisasi ulang agar total w = 1.
     *
     * @param  array<string, mixed>  $hasilDasar  Output dari TopsisEngine::hitung() yang valid
     * @param  array<int, float>  $deltas
     * @return array{
     *     baris: array<int, array<string, mixed>>,
     *     ringkasan: array{uji_peringkat_1_berubah: int, uji_urutan_berubah: int, jumlah_uji: int}
     * }
     */
    public function analisisOat(
        array $hasilDasar,
        array $deltas = [-0.50, -0.25, -0.10, 0.10, 0.25, 0.50]
    ): array {
        $kriteria = $hasilDasar['kriteria'];
        $alternatif = $hasilDasar['alternatif'];
        $peringkatDasar = $hasilDasar['peringkat'];

        // Cari kode pemenang dasar (peringkat = 1; atau seri bila ada > 1)
        $pemenangDasar = $this->labelPeringkatSatu($alternatif, $peringkatDasar);

        $bobotAsli = [];
        $totalAsli = 0.0;
        foreach ($kriteria as $krit) {
            $b = (float) $krit['bobot'];
            $bobotAsli[$krit['kode']] = $b;
            $totalAsli += $b;
        }

        $baris = [];
        $ujiPeringkat1Berubah = 0;
        $ujiUrutanBerubah = 0;

        foreach ($kriteria as $kritTarget) {
            $kodeTarget = $kritTarget['kode'];
            $bTarget = $bobotAsli[$kodeTarget];

            foreach ($deltas as $delta) {
                $totalBaru = $totalAsli + ($bTarget * $delta);
                $wBaru = [];
                foreach ($kriteria as $krit) {
                    $kodeK = $krit['kode'];
                    $faktor = ($kodeK === $kodeTarget) ? (1.0 + $delta) : 1.0;
                    $wBaru[$kodeK] = $totalBaru > 0.0
                        ? (($bobotAsli[$kodeK] * $faktor) / $totalBaru)
                        : 0.0;
                }

                $evaluasi = $this->evaluasiDenganBobotTernormalisasi($hasilDasar, $wBaru);

                $jumlahBerubah = 0;
                foreach ($alternatif as $alt) {
                    $kodeAlt = $alt['kode'];
                    if ($evaluasi['peringkat'][$kodeAlt] !== $peringkatDasar[$kodeAlt]) {
                        $jumlahBerubah++;
                    }
                }

                if ($evaluasi['peringkat_1'] !== $pemenangDasar) {
                    $ujiPeringkat1Berubah++;
                }
                if ($jumlahBerubah > 0) {
                    $ujiUrutanBerubah++;
                }

                $baris[] = [
                    'kriteria' => $kodeTarget,
                    'nama_kriteria' => $kritTarget['nama'],
                    'delta' => $delta,
                    'w' => $wBaru,
                    'd_plus' => $evaluasi['d_plus'],
                    'd_minus' => $evaluasi['d_minus'],
                    'v' => $evaluasi['v'],
                    'peringkat' => $evaluasi['peringkat'],
                    'urutan_unik' => $evaluasi['urutan_unik'],
                    'peringkat_1' => $evaluasi['peringkat_1'],
                    'jumlah_berubah' => $jumlahBerubah,
                ];
            }
        }

        return [
            'baris' => $baris,
            'ringkasan' => [
                'uji_peringkat_1_berubah' => $ujiPeringkat1Berubah,
                'uji_urutan_berubah' => $ujiUrutanBerubah,
                'jumlah_uji' => count($baris),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $hasilDasar
     * @param  array<string, float>  $w
     * @return array<string, mixed>
     */
    private function evaluasiDenganBobotTernormalisasi(array $hasilDasar, array $w): array
    {
        $alternatif = $hasilDasar['alternatif'];
        $kriteria = $hasilDasar['kriteria'];
        $matriksR = $hasilDasar['matriks_r'];
        $rPlus = $hasilDasar['r_plus'];
        $rMinus = $hasilDasar['r_minus'];

        $dPlus = [];
        $dMinus = [];
        $v = [];

        foreach ($alternatif as $alt) {
            $kodeAlt = $alt['kode'];
            $sumPos = 0.0;
            $sumNeg = 0.0;

            foreach ($kriteria as $krit) {
                $kodeKrit = $krit['kode'];
                $wk = $w[$kodeKrit];
                $r = $matriksR[$kodeAlt][$kodeKrit];

                $sumPos += ($wk * ($r - $rPlus[$kodeKrit])) ** 2;
                $sumNeg += ($wk * ($r - $rMinus[$kodeKrit])) ** 2;
            }

            $dp = sqrt($sumPos);
            $dm = sqrt($sumNeg);
            $dPlus[$kodeAlt] = $dp;
            $dMinus[$kodeAlt] = $dm;

            $penyebut = $dp + $dm;
            $v[$kodeAlt] = $penyebut > 0.0 ? ($dm / $penyebut) : 0.0;
        }

        $peringkat = [];
        foreach ($alternatif as $alt) {
            $kodeA = $alt['kode'];
            $vA = $v[$kodeA];
            $lebihTinggi = 0;
            foreach ($alternatif as $other) {
                if ($v[$other['kode']] > $vA + self::TIE_EPSILON) {
                    $lebihTinggi++;
                }
            }
            $peringkat[$kodeA] = $lebihTinggi + 1;
        }

        $altUrutan = $alternatif;
        usort($altUrutan, static function (array $a, array $b) use ($v): int {
            $va = $v[$a['kode']];
            $vb = $v[$b['kode']];
            if (abs($vb - $va) > self::TIE_EPSILON) {
                return $vb <=> $va;
            }

            return ($a['_urutan_efektif'] ?? 0) <=> ($b['_urutan_efektif'] ?? 0);
        });

        $urutanUnik = [];
        foreach ($altUrutan as $idx => $alt) {
            $urutanUnik[$alt['kode']] = $idx + 1;
        }

        return [
            'd_plus' => $dPlus,
            'd_minus' => $dMinus,
            'v' => $v,
            'peringkat' => $peringkat,
            'urutan_unik' => $urutanUnik,
            'peringkat_1' => $this->labelPeringkatSatu($alternatif, $peringkat),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $alternatif
     * @param  array<string, int>  $peringkat
     */
    private function labelPeringkatSatu(array $alternatif, array $peringkat): string
    {
        $juara = [];
        foreach ($alternatif as $alt) {
            $kode = $alt['kode'];
            if (($peringkat[$kode] ?? 0) === 1) {
                $juara[] = $kode;
            }
        }

        if (count($juara) === 1) {
            return $juara[0];
        }

        return 'seri';
    }
}
