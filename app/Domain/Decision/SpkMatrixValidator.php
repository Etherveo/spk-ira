<?php

namespace App\Domain\Decision;

class SpkMatrixValidator
{
    private const WEIGHT_EPSILON = 1e-4;

    public function __construct(
        private readonly DecisionMatrixValidator $matrixValidator = new DecisionMatrixValidator(),
    ) {}

    /**
     * Validasi kelengkapan dan aturan matriks SPK TOPSIS berlabel skor 1..N (3 atau 5 opsi).
     *
     * @param  array<int, array{id: int, kode: string, nama: string, urutan?: int}>  $alternatif
     * @param  array<int, array{id: int, kode: string, nama: string, atribut: string, jumlah_opsi?: int, bobot: float|int}>  $kriteria
     * @param  array<string, array<string, mixed>>  $matriksX  [kode_alt => [kode_krit => int|float|null]]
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
                'kode' => 'SPK-ALT',
                'label' => 'Jumlah Alternatif Minimal 2',
                'status' => 'PERLU PERBAIKAN',
                'detail' => $msg,
            ];
        } else {
            $items[] = [
                'kode' => 'SPK-ALT',
                'label' => 'Jumlah Alternatif Minimal 2',
                'status' => 'VALID',
                'detail' => count($alternatif) . ' alternatif siap dibandingkan.',
            ];
        }

        // 2. Minimal 2 kriteria
        if (count($kriteria) < 2) {
            $msg = 'Minimal dibutuhkan 2 kriteria penilaian sebelum menghitung prioritas.';
            $errors[] = $msg;
            $items[] = [
                'kode' => 'SPK-KRIT',
                'label' => 'Jumlah Kriteria Minimal 2',
                'status' => 'PERLU PERBAIKAN',
                'detail' => $msg,
            ];
        } else {
            $items[] = [
                'kode' => 'SPK-KRIT',
                'label' => 'Jumlah Kriteria Minimal 2',
                'status' => 'VALID',
                'detail' => count($kriteria) . ' kriteria penilaian terdefinisi.',
            ];
        }

        // 3. Total bobot = 100 dan deteksi bobot 0
        $bobotList = array_map(static fn (array $k) => $k['bobot'] ?? null, $kriteria);
        $cekBobot = $this->matrixValidator->validasiBobot($bobotList, count($kriteria));
        $totalBobot = (float) $cekBobot['total'];

        if (count($kriteria) >= 2 && abs($totalBobot - 100.0) > self::WEIGHT_EPSILON) {
            $msg = 'Total bobot kriteria saat ini ' . number_format($totalBobot, 2, ',', '.') . ' dan harus tepat 100 sebelum hasil dihitung.';
            $errors[] = $msg;
            $items[] = [
                'kode' => 'SPK-BOBOT',
                'label' => 'Total Bobot Kriteria = 100',
                'status' => 'PERLU PERBAIKAN',
                'detail' => $msg,
            ];
        } elseif (! $cekBobot['valid'] && count($kriteria) > 0) {
            $errors[] = $cekBobot['pesan'];
            $items[] = [
                'kode' => 'SPK-BOBOT',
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
                    'kode' => 'SPK-BOBOT',
                    'label' => 'Total Bobot Kriteria = 100',
                    'status' => 'PERHATIAN',
                    'detail' => $warnMsg,
                ];
            } else {
                $items[] = [
                    'kode' => 'SPK-BOBOT',
                    'label' => 'Total Bobot Kriteria = 100',
                    'status' => 'VALID',
                    'detail' => 'Total bobot tepat 100 dan seluruh kriteria memiliki bobot positif.',
                ];
            }
        }

        // 4. Validasi seluruh sel matriks wajib memilih skor label bulat 1..jumlah_opsi
        $jumlahSelSalah = 0;
        if (! empty($alternatif) && ! empty($kriteria)) {
            foreach ($kriteria as $krit) {
                $kodeKrit = $krit['kode'];
                $namaKrit = $krit['nama'];
                $maxOpsi = ((int) ($krit['jumlah_opsi'] ?? 5)) === 3 ? 3 : 5;
                $nilaiKolom = [];
                $kolomValid = true;

                foreach ($alternatif as $alt) {
                    $kodeAlt = $alt['kode'];
                    $raw = $matriksX[$kodeAlt][$kodeKrit] ?? null;

                    if ($raw === null || (is_string($raw) && trim($raw) === '')) {
                        $cellErrors[$kodeAlt][$kodeKrit] = "Skor {$kodeAlt} pada {$kodeKrit} ({$namaKrit}) belum dipilih.";
                        $kolomValid = false;
                        $jumlahSelSalah++;
                        continue;
                    }

                    if (! is_numeric($raw)) {
                        $cellErrors[$kodeAlt][$kodeKrit] = "Skor {$kodeAlt} pada {$kodeKrit} ({$namaKrit}) harus berupa pilihan 1 sampai {$maxOpsi}.";
                        $kolomValid = false;
                        $jumlahSelSalah++;
                        continue;
                    }

                    $num = (float) $raw;
                    if (! is_finite($num) || abs($num - round($num)) > 1e-9 || (int) round($num) < 1 || (int) round($num) > $maxOpsi) {
                        $cellErrors[$kodeAlt][$kodeKrit] = "Skor {$kodeAlt} pada {$kodeKrit} ({$namaKrit}) harus bilangan bulat 1 sampai {$maxOpsi} sesuai label dropdown.";
                        $kolomValid = false;
                        $jumlahSelSalah++;
                        continue;
                    }

                    $nilaiKolom[] = (int) round($num);
                }

                if ($kolomValid && count($alternatif) >= 2 && (max($nilaiKolom) === min($nilaiKolom))) {
                    $colWarn = "Seluruh alternatif memiliki skor sama ({$nilaiKolom[0]}) pada kriteria {$kodeKrit} ({$namaKrit}), sehingga kriteria ini tidak membedakan pilihan.";
                    $columnWarnings[$kodeKrit] = $colWarn;
                    $warnings[] = $colWarn;
                }
            }
        }

        if ($jumlahSelSalah > 0) {
            $errors[] = "Terdapat {$jumlahSelSalah} sel skor yang belum dipilih atau di luar rentang opsi kriteria.";
        }

        if (! empty($alternatif) && ! empty($kriteria)) {
            if ($jumlahSelSalah > 0) {
                $items[] = [
                    'kode' => 'SPK-SKOR',
                    'label' => 'Kelengkapan Skor Penilaian',
                    'status' => 'PERLU PERBAIKAN',
                    'detail' => "Masih ada {$jumlahSelSalah} sel skor yang harus dipilih.",
                ];
            } elseif (! empty($columnWarnings)) {
                $items[] = [
                    'kode' => 'SPK-SKOR',
                    'label' => 'Kelengkapan Skor Penilaian',
                    'status' => 'PERHATIAN',
                    'detail' => implode(' ', array_values($columnWarnings)),
                ];
            } else {
                $items[] = [
                    'kode' => 'SPK-SKOR',
                    'label' => 'Kelengkapan Skor Penilaian',
                    'status' => 'VALID',
                    'detail' => 'Seluruh sel matriks sudah terisi skor label.',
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
