<?php

namespace App\Domain\Decision;

use App\Support\FormatIndonesia;

class TopsisEngine
{
    private const TIE_EPSILON = 1e-12;

    public function __construct(
        private readonly DecisionMatrixValidator $validator = new DecisionMatrixValidator(),
    ) {}

    /**
     * Jalankan perhitungan TOPSIS generik untuk N alternatif x M kriteria.
     *
     * @param  array<int, array{kode: string, nama: string, urutan?: int, biaya?: float, waktu?: int|float}>  $alternatif
     * @param  array<int, array{kode: string, nama: string, atribut: string, bobot: float|int}>  $kriteria
     * @param  array<string, array<string, mixed>>  $matriksX  [kode_alt => [kode_krit => nilai]]
     * @return array<string, mixed>
     */
    public function hitung(
        array $alternatif,
        array $kriteria,
        array $matriksX,
        float $anggaranIlustrasi = 0.0
    ): array {
        if (count($alternatif) < 2) {
            return [
                'valid' => false,
                'errors' => ['Minimal dibutuhkan 2 alternatif untuk menjalankan perhitungan TOPSIS.'],
                'warnings' => [],
            ];
        }

        if (count($kriteria) < 1) {
            return [
                'valid' => false,
                'errors' => ['Minimal dibutuhkan 1 kriteria untuk menjalankan perhitungan TOPSIS.'],
                'warnings' => [],
            ];
        }

        $errors = [];
        $warnings = [];

        // 1. Validasi bobot (total = 100, >= 0)
        $bobotList = array_map(static fn (array $k) => $k['bobot'] ?? null, $kriteria);
        $cekBobot = $this->validator->validasiBobot($bobotList, count($kriteria));
        if (! $cekBobot['valid']) {
            $errors[] = $cekBobot['pesan'];
        }
        foreach ($cekBobot['peringatan'] as $warn) {
            $warnings[] = $warn;
        }

        // 2. Validasi setiap kolom kriteria pada matriks X
        $sumSq = [];
        foreach ($kriteria as $krit) {
            $kodeKrit = $krit['kode'];
            $kolom = array_map(
                static fn (array $alt) => $matriksX[$alt['kode']][$kodeKrit] ?? null,
                $alternatif
            );
            $cekKolom = $this->validator->validasiKolomTopsis($kolom, count($alternatif));
            if (! $cekKolom['valid']) {
                $errors[] = "{$kodeKrit}: {$cekKolom['pesan']}";
            } elseif ($cekKolom['status'] === 'PERHATIAN') {
                $warnings[] = "{$kodeKrit}: {$cekKolom['pesan']}";
            }
            $sumSq[$kodeKrit] = $cekKolom['sum_sq'];
        }

        if (! empty($errors)) {
            return [
                'valid' => false,
                'errors' => $errors,
                'warnings' => $warnings,
            ];
        }

        // Urutkan alternatif sesuai kolom urutan (fallback: urutan array masukan)
        $altTerurut = array_values($alternatif);
        foreach ($altTerurut as $idx => &$altItem) {
            $altItem['_urutan_efektif'] = (int) ($altItem['urutan'] ?? ($idx + 1));
            $altItem['_posisi_awal'] = $idx;
        }
        unset($altItem);

        usort($altTerurut, static function (array $a, array $b): int {
            $cmp = $a['_urutan_efektif'] <=> $b['_urutan_efektif'];

            return $cmp !== 0 ? $cmp : ($a['_posisi_awal'] <=> $b['_posisi_awal']);
        });

        // Bobot ternormalisasi w_j = bobot_j / sum(bobot)
        $totalBobot = $cekBobot['total'];
        $bobotW = [];
        foreach ($kriteria as $krit) {
            $bobotW[$krit['kode']] = $totalBobot > 0.0
                ? ((float) $krit['bobot'] / $totalBobot)
                : 0.0;
        }

        // Pembagi normalisasi vektor: sqrt(sum(x_ij^2))
        $divisor = [];
        foreach ($kriteria as $krit) {
            $kodeKrit = $krit['kode'];
            $divisor[$kodeKrit] = sqrt($sumSq[$kodeKrit]);
        }

        // Normalisasi vektor (R) untuk benefit DAN cost, dan Normalisasi Terbobot (Y)
        $matriksR = [];
        $matriksY = [];
        foreach ($altTerurut as $alt) {
            $kodeAlt = $alt['kode'];
            foreach ($kriteria as $krit) {
                $kodeKrit = $krit['kode'];
                $x = (float) $matriksX[$kodeAlt][$kodeKrit];
                $r = $divisor[$kodeKrit] > 0.0 ? ($x / $divisor[$kodeKrit]) : 0.0;
                $y = $bobotW[$kodeKrit] * $r;

                $matriksR[$kodeAlt][$kodeKrit] = $r;
                $matriksY[$kodeAlt][$kodeKrit] = $y;
            }
        }

        // Solusi ideal pada ruang Y (A+, A-) dan ruang R (r+, r-)
        $aPlus = [];
        $aMinus = [];
        $rPlus = [];
        $rMinus = [];

        foreach ($kriteria as $krit) {
            $kodeKrit = $krit['kode'];
            $isBenefit = strtolower((string) $krit['atribut']) === 'benefit';

            $kolomY = array_map(static fn (array $alt) => $matriksY[$alt['kode']][$kodeKrit], $altTerurut);
            $kolomR = array_map(static fn (array $alt) => $matriksR[$alt['kode']][$kodeKrit], $altTerurut);

            if ($isBenefit) {
                $aPlus[$kodeKrit] = max($kolomY);
                $aMinus[$kodeKrit] = min($kolomY);
                $rPlus[$kodeKrit] = max($kolomR);
                $rMinus[$kodeKrit] = min($kolomR);
            } else {
                $aPlus[$kodeKrit] = min($kolomY);
                $aMinus[$kodeKrit] = max($kolomY);
                $rPlus[$kodeKrit] = min($kolomR);
                $rMinus[$kodeKrit] = max($kolomR);
            }
        }

        // Kuadrat selisih, D+, D-, dan V = D- / (D+ + D-)
        $sqDiffPlus = [];
        $sqDiffMinus = [];
        $dPlus = [];
        $dMinus = [];
        $preferensiV = [];

        foreach ($altTerurut as $alt) {
            $kodeAlt = $alt['kode'];
            $sumPos = 0.0;
            $sumNeg = 0.0;

            foreach ($kriteria as $krit) {
                $kodeKrit = $krit['kode'];
                $y = $matriksY[$kodeAlt][$kodeKrit];

                $diffPos = ($y - $aPlus[$kodeKrit]) ** 2;
                $diffNeg = ($y - $aMinus[$kodeKrit]) ** 2;

                $sqDiffPlus[$kodeAlt][$kodeKrit] = $diffPos;
                $sqDiffMinus[$kodeAlt][$kodeKrit] = $diffNeg;
                $sumPos += $diffPos;
                $sumNeg += $diffNeg;
            }

            $sqDiffPlus[$kodeAlt]['total'] = $sumPos;
            $sqDiffMinus[$kodeAlt]['total'] = $sumNeg;

            $dp = sqrt($sumPos);
            $dm = sqrt($sumNeg);
            $dPlus[$kodeAlt] = $dp;
            $dMinus[$kodeAlt] = $dm;

            $penyebut = $dp + $dm;
            $preferensiV[$kodeAlt] = $penyebut > 0.0 ? ($dm / $penyebut) : 0.0;
        }

        // Peringkat (standard competition rank) dan Urutan unik (seri dipecah menurut urutan alternatif)
        $peringkat = [];
        foreach ($altTerurut as $alt) {
            $kodeA = $alt['kode'];
            $vA = $preferensiV[$kodeA];
            $lebihTinggi = 0;
            foreach ($altTerurut as $other) {
                if ($preferensiV[$other['kode']] > $vA + self::TIE_EPSILON) {
                    $lebihTinggi++;
                }
            }
            $peringkat[$kodeA] = $lebihTinggi + 1;
        }

        $altUrutanUnik = $altTerurut;
        usort($altUrutanUnik, static function (array $a, array $b) use ($preferensiV): int {
            $va = $preferensiV[$a['kode']];
            $vb = $preferensiV[$b['kode']];
            if (abs($vb - $va) > self::TIE_EPSILON) {
                return $vb <=> $va;
            }

            $cmpUrutan = $a['_urutan_efektif'] <=> $b['_urutan_efektif'];

            return $cmpUrutan !== 0 ? $cmpUrutan : ($a['_posisi_awal'] <=> $b['_posisi_awal']);
        });

        $urutanUnik = [];
        foreach ($altUrutanUnik as $idx => $alt) {
            $urutanUnik[$alt['kode']] = $idx + 1;
        }

        // Susun tabel Urutan Prioritas dengan biaya kumulatif vs anggaran ilustrasi
        $urutanPrioritas = [];
        $biayaKumulatif = 0.0;
        foreach ($altUrutanUnik as $idx => $alt) {
            $kodeAlt = $alt['kode'];
            $biaya = (float) ($alt['biaya'] ?? ($matriksX[$kodeAlt]['C4'] ?? 0.0));
            $waktu = (float) ($alt['waktu'] ?? ($matriksX[$kodeAlt]['C5'] ?? 0.0));
            $biayaKumulatif += $biaya;

            $urutanPrioritas[] = [
                'peringkat' => $peringkat[$kodeAlt],
                'urutan_unik' => $idx + 1,
                'kode' => $kodeAlt,
                'nama' => $alt['nama'],
                'd_plus' => $dPlus[$kodeAlt],
                'd_minus' => $dMinus[$kodeAlt],
                'v' => $preferensiV[$kodeAlt],
                'biaya' => $biaya,
                'waktu' => $waktu,
                'biaya_kumulatif' => $biayaKumulatif,
                'muat_anggaran' => $biayaKumulatif <= ($anggaranIlustrasi + 1e-9),
            ];
        }

        $rekomendasi = $this->bangunRekomendasi($urutanPrioritas);

        return [
            'valid' => true,
            'errors' => [],
            'warnings' => $warnings,
            'alternatif' => $altTerurut,
            'kriteria' => $kriteria,
            'bobot_w' => $bobotW,
            'matriks_x' => $matriksX,
            'sum_sq' => $sumSq,
            'divisor' => $divisor,
            'matriks_r' => $matriksR,
            'matriks_y' => $matriksY,
            'a_plus' => $aPlus,
            'a_minus' => $aMinus,
            'r_plus' => $rPlus,
            'r_minus' => $rMinus,
            'sq_diff_plus' => $sqDiffPlus,
            'sq_diff_minus' => $sqDiffMinus,
            'd_plus' => $dPlus,
            'd_minus' => $dMinus,
            'v' => $preferensiV,
            'peringkat' => $peringkat,
            'urutan_unik' => $urutanUnik,
            'urutan_prioritas' => $urutanPrioritas,
            'anggaran_ilustrasi' => $anggaranIlustrasi,
            'rekomendasi' => $rekomendasi,
        ];
    }

    /**
     * Bangun kalimat rekomendasi otomatis mengikuti pola sheet Urutan_Prioritas.
     *
     * @param  array<int, array<string, mixed>>  $urutanPrioritas
     */
    private function bangunRekomendasi(array $urutanPrioritas): string
    {
        $jumlah = count($urutanPrioritas);
        if ($jumlah === 0) {
            return '';
        }

        $p1 = $urutanPrioritas[0];
        $vFmt = FormatIndonesia::desimal((float) $p1['v'], 4);
        $kalimat = "Rekomendasi: kembangkan lebih dulu {$p1['kode']} ({$p1['nama']}) dengan nilai V = {$vFmt}";

        if ($jumlah === 2) {
            $p2 = $urutanPrioritas[1];
            $kalimat .= ", diikuti {$p2['kode']}.";
        } elseif ($jumlah >= 3) {
            $p2 = $urutanPrioritas[1];
            $p3 = $urutanPrioritas[2];
            $kalimat .= ", diikuti {$p2['kode']} lalu {$p3['kode']}.";
        } else {
            $kalimat .= '.';
        }

        return $kalimat;
    }
}
