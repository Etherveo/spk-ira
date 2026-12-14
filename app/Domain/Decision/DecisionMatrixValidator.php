<?php

namespace App\Domain\Decision;

class DecisionMatrixValidator
{
    private const EPSILON = 1e-6;

    /**
     * Validasi daftar bobot kriteria (kasus W0-W5 di Data_Uji_Validasi).
     * Aturan: harus terisi semua, numerik, >= 0, dan total tepat 100.
     *
     * @param  array<int|string, mixed>  $bobotList
     * @return array{status: string, valid: bool, pesan: string, peringatan: array<int, string>, total: float}
     */
    public function validasiBobot(array $bobotList, int $jumlahKriteria): array
    {
        if ($jumlahKriteria <= 0) {
            return [
                'status' => 'DITOLAK',
                'valid' => false,
                'pesan' => 'DITOLAK: belum ada kriteria yang didefinisikan.',
                'peringatan' => [],
                'total' => 0.0,
            ];
        }

        $angka = [];
        foreach ($bobotList as $val) {
            if (! $this->isNumericStrict($val)) {
                return [
                    'status' => 'DITOLAK',
                    'valid' => false,
                    'pesan' => 'DITOLAK: bobot kosong/bukan angka',
                    'peringatan' => [],
                    'total' => $this->sumNumericOnly($bobotList),
                ];
            }
            $angka[] = (float) $val;
        }

        if (count($angka) < $jumlahKriteria) {
            return [
                'status' => 'DITOLAK',
                'valid' => false,
                'pesan' => 'DITOLAK: bobot kosong/bukan angka',
                'peringatan' => [],
                'total' => array_sum($angka),
            ];
        }

        $total = array_sum($angka);

        foreach ($angka as $val) {
            if ($val < 0.0) {
                return [
                    'status' => 'DITOLAK',
                    'valid' => false,
                    'pesan' => 'DITOLAK: bobot negatif',
                    'peringatan' => [],
                    'total' => $total,
                ];
            }
        }

        if (abs($total - 100.0) > self::EPSILON) {
            return [
                'status' => 'DITOLAK',
                'valid' => false,
                'pesan' => 'DITOLAK: total != 100',
                'peringatan' => [],
                'total' => $total,
            ];
        }

        $peringatan = [];
        foreach ($angka as $idx => $val) {
            if (abs($val) <= 1e-9) {
                $peringatan[] = 'PERHATIAN: terdapat kriteria dengan bobot 0 sehingga tidak mempengaruhi peringkat.';
                break;
            }
        }

        return [
            'status' => 'VALID',
            'valid' => true,
            'pesan' => 'VALID',
            'peringatan' => $peringatan,
            'total' => $total,
        ];
    }

    /**
     * Validasi satu nilai masukan penilaian (kasus N0-N13 di Data_Uji_Validasi).
     *
     * @return array{status: string, valid: bool, pesan: string}
     */
    public function validasiNilai(mixed $nilai, string $jenis): array
    {
        if ($nilai === null || (is_string($nilai) && trim($nilai) === '')) {
            return [
                'status' => 'DITOLAK',
                'valid' => false,
                'pesan' => 'DITOLAK: nilai kosong',
            ];
        }

        if (! $this->isNumericStrict($nilai)) {
            return [
                'status' => 'DITOLAK',
                'valid' => false,
                'pesan' => 'DITOLAK: bukan angka',
            ];
        }

        $num = (float) $nilai;
        $jenisNorm = strtolower(trim($jenis));

        if ($jenisNorm === 'skor') {
            if ($num < 1.0 || $num > 5.0) {
                return [
                    'status' => 'DITOLAK',
                    'valid' => false,
                    'pesan' => 'DITOLAK: di luar skala 1-5',
                ];
            }

            if (abs($num - floor($num)) > 1e-9) {
                return [
                    'status' => 'DITOLAK',
                    'valid' => false,
                    'pesan' => 'DITOLAK: bukan bilangan bulat',
                ];
            }

            return [
                'status' => 'VALID',
                'valid' => true,
                'pesan' => 'VALID',
            ];
        }

        if ($jenisNorm === 'c3 admin') {
            if (abs($num - 1.0) > 1e-9) {
                return [
                    'status' => 'DITOLAK',
                    'valid' => false,
                    'pesan' => 'DITOLAK: C3 fitur admin harus 1',
                ];
            }

            return [
                'status' => 'VALID',
                'valid' => true,
                'pesan' => 'VALID',
            ];
        }

        if ($num <= 0.0) {
            return [
                'status' => 'DITOLAK',
                'valid' => false,
                'pesan' => 'DITOLAK: harus > 0',
            ];
        }

        return [
            'status' => 'VALID',
            'valid' => true,
            'pesan' => 'VALID',
        ];
    }

    /**
     * Validasi satu kolom matriks keputusan TOPSIS (kasus T0-T3 di Data_Uji_Validasi).
     *
     * @param  array<int|string, mixed>  $nilaiKolom
     * @return array{status: string, valid: bool, pesan: string, sum_sq: float}
     */
    public function validasiKolomTopsis(array $nilaiKolom, int $jumlahAlternatif): array
    {
        if ($jumlahAlternatif <= 0) {
            return [
                'status' => 'DITOLAK',
                'valid' => false,
                'pesan' => 'DITOLAK: belum ada alternatif.',
                'sum_sq' => 0.0,
            ];
        }

        $angka = [];
        foreach ($nilaiKolom as $val) {
            if (! $this->isNumericStrict($val)) {
                return [
                    'status' => 'DITOLAK',
                    'valid' => false,
                    'pesan' => 'DITOLAK: ada nilai kosong/bukan angka',
                    'sum_sq' => $this->sumSqNumericOnly($nilaiKolom),
                ];
            }
            $angka[] = (float) $val;
        }

        if (count($angka) < $jumlahAlternatif) {
            return [
                'status' => 'DITOLAK',
                'valid' => false,
                'pesan' => 'DITOLAK: ada nilai kosong/bukan angka',
                'sum_sq' => $this->sumSqNumericOnly($angka),
            ];
        }

        $sumSq = 0.0;
        foreach ($angka as $x) {
            $sumSq += $x * $x;
        }

        if ($sumSq <= 0.0) {
            return [
                'status' => 'DITOLAK',
                'valid' => false,
                'pesan' => 'DITOLAK: kolom nol semua (pembagi nol)',
                'sum_sq' => 0.0,
            ];
        }

        if (count($angka) > 1 && abs(max($angka) - min($angka)) <= 1e-12) {
            return [
                'status' => 'PERHATIAN',
                'valid' => true,
                'pesan' => 'PERHATIAN: semua alternatif sama, kriteria tidak membedakan',
                'sum_sq' => $sumSq,
            ];
        }

        return [
            'status' => 'VALID',
            'valid' => true,
            'pesan' => 'VALID',
            'sum_sq' => $sumSq,
        ];
    }

    /**
     * Susun checklist pemeriksaan lengkap sesuai sheet Validasi untuk tampilan UI.
     *
     * @param  array<int, array<string, mixed>>  $alternatif
     * @param  array<int, array<string, mixed>>  $kriteria
     * @param  array<string, array<string, mixed>>  $matriksX
     * @param  array<string, array<string, mixed>>  $ringkasanEstimasi
     * @param  array<int, array<string, mixed>>  $skenarioList
     * @param  array<string, mixed>|null  $hasilTopsis
     * @return array{status_keseluruhan: string, dapat_hitung: bool, items: array<int, array<string, mixed>>}
     */
    public function validasiKelengkapanSesi(
        array $alternatif,
        array $kriteria,
        array $matriksX,
        array $ringkasanEstimasi = [],
        array $skenarioList = [],
        ?array $hasilTopsis = null
    ): array {
        $items = [];
        $dapatHitung = true;
        $adaPeriksa = false;
        $adaPerhatian = false;

        // 1. Total bobot = 100, semua angka, tidak negatif
        $bobotList = array_map(static fn (array $k) => $k['bobot'] ?? null, $kriteria);
        $cekBobot = $this->validasiBobot($bobotList, count($kriteria));
        if (! $cekBobot['valid']) {
            $dapatHitung = false;
            $adaPeriksa = true;
            $statusBobot = 'PERIKSA';
            $ketBobot = $cekBobot['pesan'];
        } elseif (! empty($cekBobot['peringatan'])) {
            $adaPerhatian = true;
            $statusBobot = 'PERHATIAN';
            $ketBobot = $cekBobot['peringatan'][0];
        } else {
            $statusBobot = 'OK';
            $ketBobot = 'Total bobot = 100 dan semua bernilai valid.';
        }
        $items[] = [
            'no' => 1,
            'pemeriksaan' => 'Total bobot = 100, semua angka, tidak negatif',
            'status' => $statusBobot,
            'keterangan' => $ketBobot,
            'rute' => 'kriteria-bobot.index',
        ];

        // 2. Skor kriteria bertipe skor lengkap, bulat, 1-5
        $skorValid = count($alternatif) > 0;
        $c3AdminValid = true;
        $estimasiValid = count($alternatif) > 0;
        $atributValid = count($kriteria) > 0;

        foreach ($kriteria as $krit) {
            $atribut = strtolower((string) ($krit['atribut'] ?? ''));
            if (! in_array($atribut, ['benefit', 'cost'], true)) {
                $atributValid = false;
            }
        }

        foreach ($alternatif as $alt) {
            $kodeAlt = $alt['kode'];
            $khususAdmin = (bool) ($alt['khusus_admin'] ?? false);

            if (isset($ringkasanEstimasi[$kodeAlt])) {
                if (! ($ringkasanEstimasi[$kodeAlt]['lengkap'] ?? false)) {
                    $estimasiValid = false;
                }
            }

            foreach ($kriteria as $krit) {
                $kodeKrit = $krit['kode'];
                $tipe = $krit['tipe_input'] ?? 'numerik';
                $val = $matriksX[$kodeAlt][$kodeKrit] ?? null;

                if ($tipe === 'skor') {
                    $res = $this->validasiNilai($val, 'Skor');
                    if (! $res['valid']) {
                        $skorValid = false;
                    }
                    if (($krit['aturan_khusus'] ?? null) === 'c3_admin_satu' && $khususAdmin) {
                        $resAdmin = $this->validasiNilai($val, 'C3 admin');
                        if (! $resAdmin['valid']) {
                            $c3AdminValid = false;
                        }
                    }
                } elseif (in_array($tipe, ['biaya_otomatis', 'waktu_otomatis', 'numerik'], true)) {
                    $resNum = $this->validasiNilai($val, 'Biaya');
                    if (! $resNum['valid']) {
                        $estimasiValid = false;
                    }
                }
            }
        }

        if (! $skorValid) {
            $dapatHitung = false;
            $adaPeriksa = true;
        }
        $items[] = [
            'no' => 2,
            'pemeriksaan' => 'Skor kriteria bertipe skor semua alternatif lengkap, bulat, rentang 1-5',
            'status' => $skorValid ? 'OK' : 'PERIKSA',
            'keterangan' => $skorValid ? 'Seluruh skor kriteria terisi lengkap.' : 'Masih ada skor yang kosong atau tidak sesuai skala 1-5.',
            'rute' => 'skor.index',
        ];

        if (! $c3AdminValid) {
            $dapatHitung = false;
            $adaPeriksa = true;
        }
        $items[] = [
            'no' => 3,
            'pemeriksaan' => 'Kriteria C3 untuk fitur khusus admin = 1',
            'status' => $c3AdminValid ? 'OK' : 'PERIKSA',
            'keterangan' => $c3AdminValid ? 'Aturan C3 = 1 untuk fitur khusus admin terpenuhi.' : 'Ada fitur khusus admin dengan skor C3 selain 1.',
            'rute' => 'skor.index',
        ];

        if (! $estimasiValid) {
            $dapatHitung = false;
            $adaPeriksa = true;
        }
        $items[] = [
            'no' => 4,
            'pemeriksaan' => 'Biaya (C4) dan waktu (C5) lengkap, punya minimal 1 tugas > 0 jam, dan nilai > 0',
            'status' => $estimasiValid ? 'OK' : 'PERIKSA',
            'keterangan' => $estimasiValid ? 'Semua alternatif memiliki estimasi biaya dan waktu valid.' : 'Ada alternatif yang belum memiliki rincian tugas > 0 jam atau nilainya <= 0.',
            'rute' => 'estimasi.index',
        ];

        if (! $atributValid) {
            $dapatHitung = false;
            $adaPeriksa = true;
        }
        $items[] = [
            'no' => 5,
            'pemeriksaan' => 'Atribut tiap kriteria berisi Benefit atau Cost',
            'status' => $atributValid ? 'OK' : 'PERIKSA',
            'keterangan' => $atributValid ? 'Semua atribut kriteria valid.' : 'Ada kriteria dengan atribut tidak valid.',
            'rute' => 'kriteria-bobot.index',
        ];

        // 6. Tiap kolom matriks memiliki sum_sq > 0 (tidak ada pembagi nol)
        $kolomValid = count($alternatif) >= 2 && count($kriteria) >= 1;
        $kolomSeragam = [];
        foreach ($kriteria as $krit) {
            $kodeKrit = $krit['kode'];
            $kolom = array_map(
                static fn (array $alt) => $matriksX[$alt['kode']][$kodeKrit] ?? null,
                $alternatif
            );
            $cekKolom = $this->validasiKolomTopsis($kolom, count($alternatif));
            if (! $cekKolom['valid']) {
                $kolomValid = false;
            } elseif ($cekKolom['status'] === 'PERHATIAN') {
                $kolomSeragam[] = $kodeKrit;
            }
        }

        if (! $kolomValid) {
            $dapatHitung = false;
            $adaPeriksa = true;
            $statusKolom = 'PERIKSA';
            $ketKolom = count($alternatif) < 2
                ? 'Minimal dibutuhkan 2 alternatif untuk perhitungan TOPSIS.'
                : 'Terdapat kolom kriteria dengan nilai kosong atau pembagi nol.';
        } elseif (! empty($kolomSeragam)) {
            $adaPerhatian = true;
            $statusKolom = 'PERHATIAN';
            $ketKolom = 'Semua alternatif bernilai sama pada kriteria: ' . implode(', ', $kolomSeragam) . '.';
        } else {
            $statusKolom = 'OK';
            $ketKolom = 'Semua kolom memiliki pembagi normalisasi > 0.';
        }
        $items[] = [
            'no' => 6,
            'pemeriksaan' => 'Tiap kolom matriks memiliki Sigma x^2 > 0 (tidak ada pembagi nol)',
            'status' => $statusKolom,
            'keterangan' => $ketKolom,
            'rute' => 'skor.index',
        ];

        // 7. Bobot ternormalisasi berjumlah 1 (ROUND(SUM(w_j), 6) = 1)
        $bobotTernormalisasiValid = false;
        if ($cekBobot['valid'] && $cekBobot['total'] > 0.0) {
            $jumlahW = 0.0;
            foreach ($bobotList as $val) {
                $jumlahW += ((float) $val) / $cekBobot['total'];
            }
            if (abs(round($jumlahW, 6) - 1.0) <= self::EPSILON) {
                $bobotTernormalisasiValid = true;
            }
        }
        if (! $bobotTernormalisasiValid) {
            $dapatHitung = false;
            $adaPeriksa = true;
        }
        $items[] = [
            'no' => 7,
            'pemeriksaan' => 'Bobot ternormalisasi berjumlah 1',
            'status' => $bobotTernormalisasiValid ? 'OK' : 'PERIKSA',
            'keterangan' => $bobotTernormalisasiValid
                ? 'Jumlah bobot ternormalisasi = 1,000000.'
                : 'Bobot ternormalisasi belum berjumlah 1 karena bobot kriteria belum valid.',
            'rute' => 'kriteria-bobot.index',
        ];

        // 8. Nilai V semua alternatif di antara 0 dan 1
        if ($hasilTopsis === null) {
            $adaPeriksa = true;
            $statusNilaiV = 'PERIKSA';
            $ketNilaiV = 'Nilai V belum dapat diverifikasi karena perhitungan TOPSIS belum berjalan.';
        } else {
            $nilaiVValid = ($hasilTopsis['valid'] ?? false)
                && count($hasilTopsis['v'] ?? []) === count($alternatif)
                && count($alternatif) > 0;

            if ($nilaiVValid) {
                foreach ($hasilTopsis['v'] as $valV) {
                    if (! $this->isNumericStrict($valV) || ! is_finite((float) $valV)) {
                        $nilaiVValid = false;
                        break;
                    }
                    $fV = (float) $valV;
                    if ($fV < -1e-12 || $fV > 1.0 + 1e-12) {
                        $nilaiVValid = false;
                        break;
                    }
                }
            }

            if (! $nilaiVValid) {
                $dapatHitung = false;
                $adaPeriksa = true;
                $statusNilaiV = 'PERIKSA';
                $ketNilaiV = 'Ditemukan nilai preferensi V di luar rentang 0 sampai 1 atau perhitungan TOPSIS gagal.';
            } else {
                $statusNilaiV = 'OK';
                $ketNilaiV = 'Seluruh nilai preferensi V berada pada rentang 0 sampai 1.';
            }
        }
        $items[] = [
            'no' => 8,
            'pemeriksaan' => 'Nilai V semua alternatif di antara 0 dan 1',
            'status' => $statusNilaiV,
            'keterangan' => $ketNilaiV,
            'rute' => 'hasil.index',
        ];

        // 9. Skenario sensitivitas total = 100 (baris 17 / pemeriksaan #12 workbook v3; pemeriksaan #9-#11 butuh log sheet Data Fase 2)
        $skenarioValid = true;
        foreach ($skenarioList as $sk) {
            $map = $sk['bobot_map'] ?? [];
            $vals = [];
            foreach ($kriteria as $krit) {
                $vals[] = $map[$krit['kode']] ?? null;
            }
            $cekSk = $this->validasiBobot($vals, count($kriteria));
            if (! $cekSk['valid']) {
                $skenarioValid = false;
                break;
            }
        }
        if (! $skenarioValid) {
            $adaPeriksa = true;
        }
        $items[] = [
            'no' => 9,
            'pemeriksaan' => 'Semua baris skenario sensitivitas: total bobot = 100',
            'status' => $skenarioValid ? 'OK' : 'PERIKSA',
            'keterangan' => $skenarioValid ? 'Seluruh skenario bobot berjumlah 100.' : 'Ada skenario bobot sensitivitas yang totalnya tidak 100.',
            'rute' => 'analisis.sensitivitas',
        ];

        $statusKeseluruhan = $adaPeriksa
            ? 'ADA YANG PERIKSA'
            : ($adaPerhatian ? 'OK DENGAN PERHATIAN' : 'SEMUA OK');

        return [
            'status_keseluruhan' => $statusKeseluruhan,
            'dapat_hitung' => $dapatHitung,
            'items' => $items,
        ];
    }

    private function isNumericStrict(mixed $val): bool
    {
        if (is_bool($val) || $val === null) {
            return false;
        }
        if (is_string($val)) {
            $trimmed = trim($val);
            if ($trimmed === '') {
                return false;
            }

            return is_numeric($trimmed);
        }

        return is_int($val) || is_float($val);
    }

    /**
     * @param  array<int|string, mixed>  $values
     */
    private function sumNumericOnly(array $values): float
    {
        $sum = 0.0;
        foreach ($values as $v) {
            if ($this->isNumericStrict($v)) {
                $sum += (float) $v;
            }
        }

        return $sum;
    }

    /**
     * @param  array<int|string, mixed>  $values
     */
    private function sumSqNumericOnly(array $values): float
    {
        $sumSq = 0.0;
        foreach ($values as $v) {
            if ($this->isNumericStrict($v)) {
                $f = (float) $v;
                $sumSq += $f * $f;
            }
        }

        return $sumSq;
    }
}
