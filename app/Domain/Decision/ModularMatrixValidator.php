<?php

namespace App\Domain\Decision;

class ModularMatrixValidator
{
    private const WEIGHT_EPSILON = 1e-4;

    public function __construct(
        private readonly DecisionMatrixValidator $matrixValidator = new DecisionMatrixValidator(),
    ) {}

    /**
     * Validasi seluruh syarat sesi TOPSIS modular (jumlah alternatif/kriteria, bobot, sel matriks).
     *
     * @param  array<int, array{id: int, kode: string, nama: string, urutan?: int}>  $alternatif
     * @param  array<int, array{id: int, kode: string, nama: string, atribut: string, satuan?: string|null, bobot: float|int}>  $kriteria
     * @param  array<string, array<string, mixed>>  $matriksX  [kode_alt => [kode_krit => mixed]]
     * @return array{
     *     dapat_hitung: bool,
     *     status_keseluruhan: string,
     *     errors: array<int, string>,
     *     warnings: array<int, string>,
     *     cell_errors: array<string, array<string, string>>,
     *     column_errors: array<string, string>,
     *     column_warnings: array<string, string>,
     *     total_bobot: float,
     *     items: array<int, array{kode: string, label: string, status: string, detail: string}>
     * }
     */
    public function validasi(array $alternatif, array $kriteria, array $matriksX): array
    {
        $errors = [];
        $warnings = [];
        $cellErrors = [];
        $columnErrors = [];
        $columnWarnings = [];
        $items = [];

        // 1. Minimal 2 alternatif
        if (count($alternatif) < 2) {
            $msg = 'Minimal dibutuhkan 2 alternatif agar prioritas dapat dibandingkan.';
            $errors[] = $msg;
            $items[] = [
                'kode' => 'M-ALT',
                'label' => 'Jumlah Alternatif Minimal 2',
                'status' => 'PERLU PERBAIKAN',
                'detail' => $msg,
            ];
        } else {
            $items[] = [
                'kode' => 'M-ALT',
                'label' => 'Jumlah Alternatif Minimal 2',
                'status' => 'VALID',
                'detail' => count($alternatif) . ' alternatif siap dibandingkan.',
            ];
        }

        // 2. Minimal 2 kriteria
        if (count($kriteria) < 2) {
            $msg = 'Minimal dibutuhkan 2 kriteria penilaian untuk sesi TOPSIS modular.';
            $errors[] = $msg;
            $items[] = [
                'kode' => 'M-KRIT',
                'label' => 'Jumlah Kriteria Minimal 2',
                'status' => 'PERLU PERBAIKAN',
                'detail' => $msg,
            ];
        } else {
            $items[] = [
                'kode' => 'M-KRIT',
                'label' => 'Jumlah Kriteria Minimal 2',
                'status' => 'VALID',
                'detail' => count($kriteria) . ' kriteria penilaian terdefinisi.',
            ];
        }

        // 3. Validasi bobot total = 100 dan deteksi bobot 0
        $bobotList = array_map(static fn (array $k) => $k['bobot'] ?? null, $kriteria);
        $cekBobot = $this->matrixValidator->validasiBobot($bobotList, count($kriteria));
        $totalBobot = (float) $cekBobot['total'];

        if (count($kriteria) >= 2 && abs($totalBobot - 100.0) > self::WEIGHT_EPSILON) {
            $msg = 'Total bobot kriteria saat ini ' . number_format($totalBobot, 2, ',', '.') . ' dan belum tepat 100. Perbaiki atau pakai tombol normalisasi otomatis.';
            $errors[] = $msg;
            $items[] = [
                'kode' => 'M-BOBOT',
                'label' => 'Total Bobot Kriteria = 100',
                'status' => 'PERLU PERBAIKAN',
                'detail' => $msg,
            ];
        } elseif (! $cekBobot['valid'] && count($kriteria) > 0) {
            $errors[] = $cekBobot['pesan'];
            $items[] = [
                'kode' => 'M-BOBOT',
                'label' => 'Total Bobot Kriteria = 100',
                'status' => 'PERLU PERBAIKAN',
                'detail' => $cekBobot['pesan'],
            ];
        } elseif (count($kriteria) >= 2) {
            $bobotNol = array_values(array_filter($kriteria, static fn (array $k): bool => abs((float) $k['bobot']) <= 1e-9));
            if (! empty($bobotNol)) {
                $daftarNol = implode(', ', array_map(static fn (array $k): string => "{$k['kode']} ({$k['nama']})", $bobotNol));
                $warnMsg = "Kriteria berikut berbobot 0 sehingga tidak berpengaruh pada peringkat: {$daftarNol}.";
                $warnings[] = $warnMsg;
                $items[] = [
                    'kode' => 'M-BOBOT',
                    'label' => 'Total Bobot Kriteria = 100',
                    'status' => 'PERHATIAN',
                    'detail' => $warnMsg,
                ];
            } else {
                $items[] = [
                    'kode' => 'M-BOBOT',
                    'label' => 'Total Bobot Kriteria = 100',
                    'status' => 'VALID',
                    'detail' => 'Total bobot tepat 100 dan seluruh kriteria memiliki bobot positif.',
                ];
            }
        }

        // 4. Validasi seluruh sel matriks nilai & setiap kolom kriteria
        $jumlahSelKosongAtauSalah = 0;
        if (! empty($alternatif) && ! empty($kriteria)) {
            foreach ($kriteria as $krit) {
                $kodeKrit = $krit['kode'];
                $namaKrit = $krit['nama'];
                $nilaiKolom = [];
                $kolomValid = true;

                foreach ($alternatif as $alt) {
                    $kodeAlt = $alt['kode'];
                    $raw = $matriksX[$kodeAlt][$kodeKrit] ?? null;

                    if ($raw === null || (is_string($raw) && trim($raw) === '')) {
                        $cellErrors[$kodeAlt][$kodeKrit] = "Nilai {$kodeAlt} pada {$kodeKrit} ({$namaKrit}) masih kosong.";
                        $kolomValid = false;
                        $jumlahSelKosongAtauSalah++;
                        continue;
                    }

                    if (! is_numeric($raw)) {
                        $cellErrors[$kodeAlt][$kodeKrit] = "Nilai {$kodeAlt} pada {$kodeKrit} ({$namaKrit}) harus berupa angka.";
                        $kolomValid = false;
                        $jumlahSelKosongAtauSalah++;
                        continue;
                    }

                    $num = (float) $raw;
                    if (! is_finite($num) || $num < 0.0) {
                        $cellErrors[$kodeAlt][$kodeKrit] = "Nilai {$kodeAlt} pada {$kodeKrit} ({$namaKrit}) tidak boleh negatif.";
                        $kolomValid = false;
                        $jumlahSelKosongAtauSalah++;
                        continue;
                    }

                    $nilaiKolom[] = $num;
                }

                if ($kolomValid && count($alternatif) >= 2) {
                    $sumSq = 0.0;
                    foreach ($nilaiKolom as $n) {
                        $sumSq += $n * $n;
                    }

                    if ($sumSq <= 1e-12) {
                        $colMsg = "Seluruh alternatif bernilai 0 pada kriteria {$kodeKrit} ({$namaKrit}), sehingga pembagi normalisasi TOPSIS menjadi 0.";
                        $columnErrors[$kodeKrit] = $colMsg;
                        $errors[] = $colMsg;
                    } elseif ((max($nilaiKolom) - min($nilaiKolom)) <= 1e-12) {
                        $colWarn = "Seluruh nilai pada kriteria {$kodeKrit} ({$namaKrit}) sama persis sehingga kriteria ini tidak membedakan alternatif.";
                        $columnWarnings[$kodeKrit] = $colWarn;
                        $warnings[] = $colWarn;
                    }
                }
            }
        }

        if ($jumlahSelKosongAtauSalah > 0) {
            $errors[] = "Terdapat {$jumlahSelKosongAtauSalah} sel nilai yang masih kosong, bukan angka, atau negatif.";
        }

        if (! empty($alternatif) && ! empty($kriteria)) {
            if ($jumlahSelKosongAtauSalah > 0 || ! empty($columnErrors)) {
                $items[] = [
                    'kode' => 'M-NILAI',
                    'label' => 'Kelengkapan & Pembagi Matriks Nilai',
                    'status' => 'PERLU PERBAIKAN',
                    'detail' => ! empty($columnErrors)
                        ? implode(' ', array_values($columnErrors))
                        : "Masih ada {$jumlahSelKosongAtauSalah} sel nilai yang perlu dilengkapi atau diperbaiki.",
                ];
            } elseif (! empty($columnWarnings)) {
                $items[] = [
                    'kode' => 'M-NILAI',
                    'label' => 'Kelengkapan & Pembagi Matriks Nilai',
                    'status' => 'PERHATIAN',
                    'detail' => implode(' ', array_values($columnWarnings)),
                ];
            } else {
                $items[] = [
                    'kode' => 'M-NILAI',
                    'label' => 'Kelengkapan & Pembagi Matriks Nilai',
                    'status' => 'VALID',
                    'detail' => 'Seluruh sel matriks terisi angka non-negatif dan semua kolom dapat dinormalisasi.',
                ];
            }
        }

        $dapatHitung = empty($errors);
        $statusKeseluruhan = ! $dapatHitung
            ? 'PERLU PERBAIKAN'
            : (! empty($warnings) ? 'OK DENGAN PERHATIAN' : 'SEMUA OK');

        return [
            'dapat_hitung' => $dapatHitung,
            'status_keseluruhan' => $statusKeseluruhan,
            'errors' => array_values(array_unique($errors)),
            'warnings' => array_values(array_unique($warnings)),
            'cell_errors' => $cellErrors,
            'column_errors' => $columnErrors,
            'column_warnings' => $columnWarnings,
            'total_bobot' => $totalBobot,
            'items' => $items,
        ];
    }
}
