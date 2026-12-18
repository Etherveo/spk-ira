<?php

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;
use XMLWriter;
use ZipArchive;

/**
 * Menghasilkan berkas Excel (.xlsx) valid dengan formula TOPSIS saling terhubung
 * memakai ZipArchive dan XMLWriter bawaan PHP tanpa ekstensi GD.
 */
class TopsisExcelExporter
{
    private const STYLE_NORMAL = 0;

    private const STYLE_TITLE = 1;

    private const STYLE_SECTION = 2;

    private const STYLE_HEADER = 3;

    private const STYLE_TEXT = 4;

    private const STYLE_INT = 5;

    private const STYLE_DEC4 = 6;

    private const STYLE_EDIT_INT = 7;

    private const STYLE_SUMMARY_DEC4 = 8;

    private const STYLE_SUMMARY_INT = 9;

    private const STYLE_GENERAL_NUM = 10;

    private const STYLE_EDIT_NUM = 11;

    /**
     * Hasilkan konten biner berkas .xlsx dari konteks SpkSessionAssembler.
     *
     * @param  array<string, mixed>  $konteks
     */
    public function generate(array $konteks): string
    {
        $hasil = $konteks['hasil_topsis'] ?? null;
        if (! is_array($hasil) || ! ($hasil['valid'] ?? false)) {
            throw new InvalidArgumentException('Hasil TOPSIS belum lengkap atau belum valid untuk diekspor ke Excel.');
        }

        $tmpPath = tempnam(sys_get_temp_dir(), 'spk_xlsx_');
        if ($tmpPath === false) {
            throw new RuntimeException('Gagal membuat berkas sementara untuk export Excel.');
        }

        $zip = new ZipArchive;
        $openResult = $zip->open($tmpPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        if ($openResult !== true) {
            @unlink($tmpPath);
            throw new RuntimeException('Gagal membuka arsip ZIP untuk export Excel.');
        }

        try {
            $hasil['selisih_tipis'] = $konteks['selisih_tipis'] ?? [];
            [$sheet1Xml, $resRowByKode] = $this->buildSheetHitung($konteks, $hasil);
            $sheet2Xml = $this->buildSheetRingkasan($konteks, $hasil, $resRowByKode);

            $zip->addFromString('[Content_Types].xml', $this->buildContentTypesXml());
            $zip->addFromString('_rels/.rels', $this->buildRootRelsXml());
            $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
            $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRelsXml());
            $zip->addFromString('xl/styles.xml', $this->buildStylesXml());
            $zip->addFromString('xl/worksheets/sheet1.xml', $sheet1Xml);
            $zip->addFromString('xl/worksheets/sheet2.xml', $sheet2Xml);
            $zip->close();

            $binary = file_get_contents($tmpPath);
            if ($binary === false) {
                throw new RuntimeException('Gagal membaca kembali berkas Excel hasil generate.');
            }

            return $binary;
        } finally {
            if (is_file($tmpPath)) {
                @unlink($tmpPath);
            }
        }
    }

    /**
     * Sheet 1: Perhitungan lengkap TOPSIS berformula saling terhubung (X -> SumSq/Pembagi -> R -> Y -> A+/A- -> D+/D- -> V -> Peringkat).
     *
     * @param  array<string, mixed>  $konteks
     * @param  array<string, mixed>  $hasil
     * @return array{0: string, 1: array<string, int>}
     */
    private function buildSheetHitung(array $konteks, array $hasil): array
    {
        $sesi = $konteks['sesi'];
        $alternatif = $konteks['alternatif'];
        $kriteria = $konteks['kriteria'];
        $kriteriaHitung = $konteks['kriteria_hitung'];
        $isFormatLama = (bool) ($konteks['is_format_lama'] ?? false);

        $nAlt = count($alternatif);
        $mKrit = count($kriteria);

        $critStartCol = 3;
        $critEndCol = 2 + $mKrit;
        $totalCol = 3 + $mKrit;
        $maxCol = max(6, $totalCol);

        $kritHitungMap = [];
        foreach ($kriteriaHitung as $kh) {
            $kritHitungMap[(string) $kh['kode']] = $kh;
        }

        $totalBobot = 0.0;
        foreach ($kriteria as $krit) {
            $totalBobot += (float) $krit['bobot'];
        }

        $rows = [];
        $r = 1;

        // Judul & keterangan format arah skor
        $rows[$r++] = [
            1 => $this->textCell('SPK PRIORITAS TOPSIS - PERHITUNGAN LENGKAP BERFORMULA', self::STYLE_TITLE),
        ];
        $rows[$r++] = [
            1 => $this->textCell(
                'Sesi: ' . $sesi->nama . ($sesi->tujuan ? ' | Tujuan: ' . $sesi->tujuan : ''),
                self::STYLE_NORMAL
            ),
        ];
        $isFormatLamaOpsi2 = (bool) ($konteks['is_format_lama_opsi2'] ?? false);
        $catatanArah = $isFormatLamaOpsi2
            ? 'Catatan Format Lama (Opsi 2): kriteria Cost pada sesi ini tersimpan dalam format skor lama (skor tinggi = beban ringan), sehingga Arah Hitung menjaga benefit agar tidak terbalik ganda.'
            : 'Catatan Arah Hitung (Opsi 1): Benefit memakai A+ = MAX dan A- = MIN (skor 5 paling baik); Cost memakai A+ = MIN dan A- = MAX (skor 5 paling buruk, skor 1 paling baik).';
        $rows[$r++] = [
            1 => $this->textCell($catatanArah, self::STYLE_NORMAL),
        ];
        $r++;

        // Bagian 1: Parameter Kriteria dan Bobot
        $rows[$r++] = $this->sectionRow('1. PARAMETER KRITERIA DAN BOBOT (UBAH BOBOT PADA SEL KUNING)', $maxCol);
        $rowHeader1 = $r++;
        $rows[$rowHeader1] = [
            1 => $this->textCell('Parameter', self::STYLE_HEADER),
            2 => $this->textCell('Keterangan', self::STYLE_HEADER),
        ];
        foreach ($kriteria as $idx => $krit) {
            $rows[$rowHeader1][$critStartCol + $idx] = $this->textCell((string) $krit['kode'], self::STYLE_HEADER);
        }
        $rows[$rowHeader1][$totalCol] = $this->textCell('Total', self::STYLE_HEADER);

        $rowNamaKrit = $r++;
        $rows[$rowNamaKrit] = [
            1 => $this->textCell('Nama', self::STYLE_TEXT),
            2 => $this->textCell('Nama Kriteria', self::STYLE_TEXT),
        ];
        foreach ($kriteria as $idx => $krit) {
            $rows[$rowNamaKrit][$critStartCol + $idx] = $this->textCell((string) $krit['nama'], self::STYLE_TEXT);
        }
        $rows[$rowNamaKrit][$totalCol] = $this->textCell('-', self::STYLE_TEXT);

        $rowSifatKonsep = $r++;
        $rows[$rowSifatKonsep] = [
            1 => $this->textCell('Sifat Konsep', self::STYLE_TEXT),
            2 => $this->textCell('Makna kriteria (Benefit / Cost)', self::STYLE_TEXT),
        ];
        foreach ($kriteria as $idx => $krit) {
            $rows[$rowSifatKonsep][$critStartCol + $idx] = $this->textCell(
                $krit['atribut'] === 'benefit' ? 'Benefit' : 'Cost',
                self::STYLE_TEXT
            );
        }
        $rows[$rowSifatKonsep][$totalCol] = $this->textCell('-', self::STYLE_TEXT);

        $rowArahHitung = $r++;
        $rows[$rowArahHitung] = [
            1 => $this->textCell('Arah Hitung', self::STYLE_TEXT),
            2 => $this->textCell('Arah solusi ideal TOPSIS (benefit/cost)', self::STYLE_TEXT),
        ];
        foreach ($kriteria as $idx => $krit) {
            $kodeK = (string) $krit['kode'];
            $arah = (string) ($kritHitungMap[$kodeK]['atribut'] ?? 'benefit');
            $rows[$rowArahHitung][$critStartCol + $idx] = $this->textCell($arah, self::STYLE_TEXT);
        }
        $rows[$rowArahHitung][$totalCol] = $this->textCell('-', self::STYLE_TEXT);

        $rowBobot = $r++;
        $rows[$rowBobot] = [
            1 => $this->textCell('Bobot', self::STYLE_TEXT),
            2 => $this->textCell('Bobot input kriteria (total 100)', self::STYLE_TEXT),
        ];
        foreach ($kriteria as $idx => $krit) {
            $rows[$rowBobot][$critStartCol + $idx] = $this->numCell((float) $krit['bobot'], self::STYLE_EDIT_NUM);
        }
        $bobotRange = $this->colLetter($critStartCol) . $rowBobot . ':' . $this->colLetter($critEndCol) . $rowBobot;
        $rows[$rowBobot][$totalCol] = $this->formulaCell("SUM({$bobotRange})", $totalBobot, self::STYLE_SUMMARY_DEC4);

        $rowBobotW = $r++;
        $rows[$rowBobotW] = [
            1 => $this->textCell('Bobot (w)', self::STYLE_TEXT),
            2 => $this->textCell('Bobot ternormalisasi (Bobot / Total)', self::STYLE_TEXT),
        ];
        $absTotalBobot = $this->absRef($totalCol, $rowBobot);
        foreach ($kriteria as $idx => $krit) {
            $col = $critStartCol + $idx;
            $kodeK = (string) $krit['kode'];
            $cellBobot = $this->cellRef($col, $rowBobot);
            $wVal = (float) ($hasil['bobot_w'][$kodeK] ?? 0.0);
            $rows[$rowBobotW][$col] = $this->formulaCell(
                "IF({$absTotalBobot}=0,0,{$cellBobot}/{$absTotalBobot})",
                $wVal,
                self::STYLE_DEC4
            );
        }
        $wRange = $this->colLetter($critStartCol) . $rowBobotW . ':' . $this->colLetter($critEndCol) . $rowBobotW;
        $rows[$rowBobotW][$totalCol] = $this->formulaCell("SUM({$wRange})", array_sum($hasil['bobot_w'] ?? []), self::STYLE_SUMMARY_DEC4);

        $r++;

        // Bagian 2: Matriks Keputusan (X)
        $rows[$r++] = $this->sectionRow('2. MATRIKS KEPUTUSAN (X) - UBAH SKOR PADA SEL KUNING UNTUK SIMULASI ULANG', $critEndCol);
        $rowHeader2 = $r++;
        $rows[$rowHeader2] = [
            1 => $this->textCell('Kode', self::STYLE_HEADER),
            2 => $this->textCell('Nama Alternatif', self::STYLE_HEADER),
        ];
        foreach ($kriteria as $idx => $krit) {
            $rows[$rowHeader2][$critStartCol + $idx] = $this->textCell((string) $krit['kode'], self::STYLE_HEADER);
        }

        $xRowByKode = [];
        $xStartRow = $r;
        foreach ($alternatif as $alt) {
            $kodeAlt = (string) $alt['kode'];
            $xRowByKode[$kodeAlt] = $r;
            $rows[$r] = [
                1 => $this->textCell($kodeAlt, self::STYLE_TEXT),
                2 => $this->textCell((string) $alt['nama'], self::STYLE_TEXT),
            ];
            foreach ($kriteria as $idx => $krit) {
                $kodeK = (string) $krit['kode'];
                $val = (float) ($hasil['matriks_x'][$kodeAlt][$kodeK] ?? 0.0);
                $rows[$r][$critStartCol + $idx] = $this->numCell($val, self::STYLE_EDIT_INT);
            }
            $r++;
        }
        $xEndRow = $r - 1;

        $rowSumSq = $r++;
        $rows[$rowSumSq] = [
            1 => $this->textCell('SumSq', self::STYLE_SUMMARY_INT),
            2 => $this->textCell('Jumlah Kuadrat Kolom (Sigma X^2)', self::STYLE_TEXT),
        ];
        foreach ($kriteria as $idx => $krit) {
            $col = $critStartCol + $idx;
            $colLet = $this->colLetter($col);
            $kodeK = (string) $krit['kode'];
            $sumSqVal = (float) ($hasil['sum_sq'][$kodeK] ?? 0.0);
            $rows[$rowSumSq][$col] = $this->formulaCell(
                "SUMSQ({$colLet}{$xStartRow}:{$colLet}{$xEndRow})",
                $sumSqVal,
                self::STYLE_SUMMARY_DEC4
            );
        }

        $rowDivisor = $r++;
        $rows[$rowDivisor] = [
            1 => $this->textCell('Pembagi', self::STYLE_SUMMARY_INT),
            2 => $this->textCell('Pembagi Akar Kuadrat (SQRT(SumSq))', self::STYLE_TEXT),
        ];
        foreach ($kriteria as $idx => $krit) {
            $col = $critStartCol + $idx;
            $kodeK = (string) $krit['kode'];
            $divVal = (float) ($hasil['divisor'][$kodeK] ?? 0.0);
            $rows[$rowDivisor][$col] = $this->formulaCell(
                'SQRT(' . $this->cellRef($col, $rowSumSq) . ')',
                $divVal,
                self::STYLE_SUMMARY_DEC4
            );
        }

        $r++;

        // Bagian 3: Matriks Ternormalisasi (R)
        $rows[$r++] = $this->sectionRow('3. MATRIKS TERNORMALISASI (R = X / Pembagi)', $critEndCol);
        $rowHeader3 = $r++;
        $rows[$rowHeader3] = [
            1 => $this->textCell('Kode', self::STYLE_HEADER),
            2 => $this->textCell('Nama Alternatif', self::STYLE_HEADER),
        ];
        foreach ($kriteria as $idx => $krit) {
            $rows[$rowHeader3][$critStartCol + $idx] = $this->textCell((string) $krit['kode'], self::STYLE_HEADER);
        }

        $rRowByKode = [];
        foreach ($alternatif as $alt) {
            $kodeAlt = (string) $alt['kode'];
            $rRowByKode[$kodeAlt] = $r;
            $xRow = $xRowByKode[$kodeAlt];
            $rows[$r] = [
                1 => $this->textCell($kodeAlt, self::STYLE_TEXT),
                2 => $this->textCell((string) $alt['nama'], self::STYLE_TEXT),
            ];
            foreach ($kriteria as $idx => $krit) {
                $col = $critStartCol + $idx;
                $kodeK = (string) $krit['kode'];
                $divAbs = $this->absRowRef($col, $rowDivisor);
                $xCell = $this->cellRef($col, $xRow);
                $rVal = (float) ($hasil['matriks_r'][$kodeAlt][$kodeK] ?? 0.0);
                $rows[$r][$col] = $this->formulaCell(
                    "IF({$divAbs}=0,0,{$xCell}/{$divAbs})",
                    $rVal,
                    self::STYLE_DEC4
                );
            }
            $r++;
        }

        $r++;

        // Bagian 4: Matriks Terbobot (Y) dan Solusi Ideal (A+, A-)
        $rows[$r++] = $this->sectionRow('4. MATRIKS TERBOBOT (Y = R * w) DAN SOLUSI IDEAL', $critEndCol);
        $rowHeader4 = $r++;
        $rows[$rowHeader4] = [
            1 => $this->textCell('Kode', self::STYLE_HEADER),
            2 => $this->textCell('Nama Alternatif', self::STYLE_HEADER),
        ];
        foreach ($kriteria as $idx => $krit) {
            $rows[$rowHeader4][$critStartCol + $idx] = $this->textCell((string) $krit['kode'], self::STYLE_HEADER);
        }

        $yRowByKode = [];
        $yStartRow = $r;
        foreach ($alternatif as $alt) {
            $kodeAlt = (string) $alt['kode'];
            $yRowByKode[$kodeAlt] = $r;
            $rRow = $rRowByKode[$kodeAlt];
            $rows[$r] = [
                1 => $this->textCell($kodeAlt, self::STYLE_TEXT),
                2 => $this->textCell((string) $alt['nama'], self::STYLE_TEXT),
            ];
            foreach ($kriteria as $idx => $krit) {
                $col = $critStartCol + $idx;
                $kodeK = (string) $krit['kode'];
                $rCell = $this->cellRef($col, $rRow);
                $wAbs = $this->absRowRef($col, $rowBobotW);
                $yVal = (float) ($hasil['matriks_y'][$kodeAlt][$kodeK] ?? 0.0);
                $rows[$r][$col] = $this->formulaCell("{$rCell}*{$wAbs}", $yVal, self::STYLE_DEC4);
            }
            $r++;
        }
        $yEndRow = $r - 1;

        $rowAPlus = $r++;
        $rows[$rowAPlus] = [
            1 => $this->textCell('A+', self::STYLE_SUMMARY_INT),
            2 => $this->textCell('Solusi Ideal Positif (A+)', self::STYLE_TEXT),
        ];
        foreach ($kriteria as $idx => $krit) {
            $col = $critStartCol + $idx;
            $colLet = $this->colLetter($col);
            $kodeK = (string) $krit['kode'];
            $arahAbs = $this->absRowRef($col, $rowArahHitung);
            $yRange = "{$colLet}{$yStartRow}:{$colLet}{$yEndRow}";
            $aPlusVal = (float) ($hasil['a_plus'][$kodeK] ?? 0.0);
            $rows[$rowAPlus][$col] = $this->formulaCell(
                "IF({$arahAbs}=\"benefit\",MAX({$yRange}),MIN({$yRange}))",
                $aPlusVal,
                self::STYLE_SUMMARY_DEC4
            );
        }

        $rowAMinus = $r++;
        $rows[$rowAMinus] = [
            1 => $this->textCell('A-', self::STYLE_SUMMARY_INT),
            2 => $this->textCell('Solusi Ideal Negatif (A-)', self::STYLE_TEXT),
        ];
        foreach ($kriteria as $idx => $krit) {
            $col = $critStartCol + $idx;
            $colLet = $this->colLetter($col);
            $kodeK = (string) $krit['kode'];
            $arahAbs = $this->absRowRef($col, $rowArahHitung);
            $yRange = "{$colLet}{$yStartRow}:{$colLet}{$yEndRow}";
            $aMinusVal = (float) ($hasil['a_minus'][$kodeK] ?? 0.0);
            $rows[$rowAMinus][$col] = $this->formulaCell(
                "IF({$arahAbs}=\"benefit\",MIN({$yRange}),MAX({$yRange}))",
                $aMinusVal,
                self::STYLE_SUMMARY_DEC4
            );
        }

        $r++;

        // Bagian 5: Jarak Ideal (D+, D-), Nilai Preferensi (V), dan Peringkat
        $rows[$r++] = $this->sectionRow('5. JARAK SOLUSI IDEAL (D+, D-), NILAI PREFERENSI (V), DAN PERINGKAT', 6);
        $rowHeader5 = $r++;
        $rows[$rowHeader5] = [
            1 => $this->textCell('Kode', self::STYLE_HEADER),
            2 => $this->textCell('Nama Alternatif', self::STYLE_HEADER),
            3 => $this->textCell('Jarak Positif (D+)', self::STYLE_HEADER),
            4 => $this->textCell('Jarak Negatif (D-)', self::STYLE_HEADER),
            5 => $this->textCell('Nilai Preferensi (V)', self::STYLE_HEADER),
            6 => $this->textCell('Peringkat', self::STYLE_HEADER),
        ];

        $resStartRow = $r;
        $resEndRow = $r + $nAlt - 1;
        $resRowByKode = [];

        foreach ($alternatif as $alt) {
            $kodeAlt = (string) $alt['kode'];
            $resRowByKode[$kodeAlt] = $r;
            $yRow = $yRowByKode[$kodeAlt];

            $termsPlus = [];
            $termsMinus = [];
            foreach ($kriteria as $idx => $krit) {
                $col = $critStartCol + $idx;
                $yCell = $this->cellRef($col, $yRow);
                $aPlusAbs = $this->absRowRef($col, $rowAPlus);
                $aMinusAbs = $this->absRowRef($col, $rowAMinus);
                $termsPlus[] = "({$yCell}-{$aPlusAbs})^2";
                $termsMinus[] = "({$yCell}-{$aMinusAbs})^2";
            }

            $dPlusFormula = 'SQRT(' . implode('+', $termsPlus) . ')';
            $dMinusFormula = 'SQRT(' . implode('+', $termsMinus) . ')';

            $dPlusCell = $this->cellRef(3, $r);
            $dMinusCell = $this->cellRef(4, $r);
            $vCell = $this->cellRef(5, $r);
            $vRangeAbs = '$E$' . $resStartRow . ':$E$' . $resEndRow;

            $dPlusVal = (float) ($hasil['d_plus'][$kodeAlt] ?? 0.0);
            $dMinusVal = (float) ($hasil['d_minus'][$kodeAlt] ?? 0.0);
            $vVal = (float) ($hasil['v'][$kodeAlt] ?? 0.0);
            $rankVal = (int) ($hasil['peringkat'][$kodeAlt] ?? 1);

            $rows[$r] = [
                1 => $this->textCell($kodeAlt, self::STYLE_TEXT),
                2 => $this->textCell((string) $alt['nama'], self::STYLE_TEXT),
                3 => $this->formulaCell($dPlusFormula, $dPlusVal, self::STYLE_DEC4),
                4 => $this->formulaCell($dMinusFormula, $dMinusVal, self::STYLE_DEC4),
                5 => $this->formulaCell("IF(({$dPlusCell}+{$dMinusCell})=0,0,{$dMinusCell}/({$dPlusCell}+{$dMinusCell}))", $vVal, self::STYLE_SUMMARY_DEC4),
                6 => $this->formulaCell("RANK({$vCell},{$vRangeAbs},0)+COUNTIF(\$E\${$resStartRow}:{$vCell},{$vCell})-1", $rankVal, self::STYLE_SUMMARY_INT),
            ];
            $r++;
        }

        $colWidths = [
            1 => 14.0,
            2 => 36.0,
        ];
        for ($c = 3; $c <= $maxCol; $c++) {
            $colWidths[$c] = 18.0;
        }

        return [$this->renderWorksheetXml($rows, $colWidths), $resRowByKode];
    }

    /**
     * Sheet 2: Ringkasan sesi, pedoman label per kriteria, matriks skor berlabel, & peringkat terurut.
     *
     * @param  array<string, mixed>  $konteks
     * @param  array<string, mixed>  $hasil
     * @param  array<string, int>  $resRowByKode
     */
    private function buildSheetRingkasan(array $konteks, array $hasil, array $resRowByKode): string
    {
        $sesi = $konteks['sesi'];
        $alternatif = $konteks['alternatif'];
        $kriteria = $konteks['kriteria'];
        $matriksX = $konteks['matriks_x'];
        $selisihTipis = $konteks['selisih_tipis'] ?? [];
        $mKrit = count($kriteria);
        $maxCol = max(5, 2 + $mKrit);

        $rows = [];
        $r = 1;

        $rows[$r++] = [1 => $this->textCell('RINGKASAN SESI, LABEL SKOR, DAN HASIL PRIORITAS TOPSIS', self::STYLE_TITLE)];
        $rows[$r++] = [1 => $this->textCell('Nama Sesi: ' . $sesi->nama, self::STYLE_NORMAL)];
        $rows[$r++] = [1 => $this->textCell('Tujuan: ' . ($sesi->tujuan ?: '-'), self::STYLE_NORMAL)];
        $rows[$r++] = [1 => $this->textCell('Tanggal Export: ' . now()->format('d/m/Y H:i'), self::STYLE_NORMAL)];
        $r++;

        // Bagian A: Kriteria, Sifat, Bobot, & Opsi Label
        $rows[$r++] = $this->sectionRow('A. KRITERIA, SIFAT, BOBOT, DAN OPSI LABEL SKOR', 5);
        $rows[$r++] = [
            1 => $this->textCell('Kode', self::STYLE_HEADER),
            2 => $this->textCell('Nama Kriteria', self::STYLE_HEADER),
            3 => $this->textCell('Sifat', self::STYLE_HEADER),
            4 => $this->textCell('Bobot', self::STYLE_HEADER),
            5 => $this->textCell('Opsi Label Skor', self::STYLE_HEADER),
        ];

        foreach ($kriteria as $krit) {
            $opsiParts = [];
            foreach ($krit['opsi_skala'] as $angka => $opt) {
                $teks = $angka . ' ' . $opt['label'];
                if (! empty($opt['rentang_teks'])) {
                    $teks .= ' (' . $opt['rentang_teks'] . ')';
                }
                $opsiParts[] = $teks;
            }
            $rows[$r++] = [
                1 => $this->textCell((string) $krit['kode'], self::STYLE_TEXT),
                2 => $this->textCell((string) $krit['nama'], self::STYLE_TEXT),
                3 => $this->textCell($krit['atribut'] === 'benefit' ? 'Benefit (Makin Besar Makin Baik)' : 'Cost (Makin Besar Makin Buruk)', self::STYLE_TEXT),
                4 => $this->numCell((float) $krit['bobot'], self::STYLE_GENERAL_NUM),
                5 => $this->textCell(implode(' | ', $opsiParts), self::STYLE_TEXT),
            ];
        }
        $r++;

        // Bagian B: Matriks Skor Berlabel
        $rows[$r++] = $this->sectionRow('B. MATRIKS SKOR PENILAIAN BERLABEL', 2 + $mKrit);
        $hdrMat = [
            1 => $this->textCell('Kode', self::STYLE_HEADER),
            2 => $this->textCell('Nama Alternatif', self::STYLE_HEADER),
        ];
        foreach ($kriteria as $idx => $krit) {
            $hdrMat[3 + $idx] = $this->textCell($krit['kode'] . ' - ' . $krit['nama'], self::STYLE_HEADER);
        }
        $rows[$r++] = $hdrMat;

        foreach ($alternatif as $alt) {
            $kodeAlt = (string) $alt['kode'];
            $rowMat = [
                1 => $this->textCell($kodeAlt, self::STYLE_TEXT),
                2 => $this->textCell((string) $alt['nama'], self::STYLE_TEXT),
            ];
            foreach ($kriteria as $idx => $krit) {
                $kodeK = (string) $krit['kode'];
                $skor = $matriksX[$kodeAlt][$kodeK] ?? null;
                $label = $skor !== null ? ($krit['opsi_skala'][(int) $skor]['label'] ?? '') : '-';
                $teks = $skor !== null ? ($skor . ' - ' . $label) : '-';
                $rowMat[3 + $idx] = $this->textCell($teks, self::STYLE_TEXT);
            }
            $rows[$r++] = $rowMat;
        }
        $r++;

        // Bagian C: Ringkasan Hasil Peringkat (terhubung ke Sheet 1)
        $rows[$r++] = $this->sectionRow('C. URUTAN PRIORITAS HASIL TOPSIS', 4);
        $rows[$r++] = [
            1 => $this->textCell('Peringkat', self::STYLE_HEADER),
            2 => $this->textCell('Alternatif', self::STYLE_HEADER),
            3 => $this->textCell('Nilai Preferensi (V)', self::STYLE_HEADER),
            4 => $this->textCell('Referensi Rumus Sheet 1', self::STYLE_HEADER),
        ];

        foreach ($hasil['urutan_prioritas'] ?? [] as $item) {
            $kodeAlt = (string) $item['kode'];
            $srcRow = $resRowByKode[$kodeAlt] ?? null;
            if ($srcRow !== null) {
                $rows[$r++] = [
                    1 => $this->formulaCell("'TOPSIS_Hitung'!F{$srcRow}", (int) $item['peringkat'], self::STYLE_SUMMARY_INT),
                    2 => $this->textCell($kodeAlt . ' - ' . $item['nama'], self::STYLE_TEXT),
                    3 => $this->formulaCell("'TOPSIS_Hitung'!E{$srcRow}", (float) $item['v'], self::STYLE_SUMMARY_DEC4),
                    4 => $this->textCell("TOPSIS_Hitung!E{$srcRow} & F{$srcRow}", self::STYLE_TEXT),
                ];
            }
        }

        if (! empty($selisihTipis)) {
            $r++;
            $rows[$r++] = $this->sectionRow('D. CATATAN SELISIH TIPIS ANTAR PERINGKAT (< 0,05)', 4);
            foreach ($selisihTipis as $gap) {
                $rows[$r++] = [
                    1 => $this->textCell("#{$gap['peringkat_atas']} vs #{$gap['peringkat_bawah']}", self::STYLE_TEXT),
                    2 => $this->textCell("{$gap['atas']} vs {$gap['bawah']}", self::STYLE_TEXT),
                    3 => $this->numCell((float) $gap['selisih'], self::STYLE_DEC4),
                    4 => $this->textCell('Selisih tipis; sensitif terhadap perubahan bobot.', self::STYLE_TEXT),
                ];
            }
        }

        $colWidths = [
            1 => 14.0,
            2 => 34.0,
            3 => 24.0,
            4 => 22.0,
            5 => 48.0,
        ];
        for ($c = 6; $c <= $maxCol; $c++) {
            $colWidths[$c] = 24.0;
        }

        return $this->renderWorksheetXml($rows, $colWidths);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sectionRow(string $title, int $spanCols): array
    {
        $row = [1 => $this->textCell($title, self::STYLE_SECTION)];
        for ($c = 2; $c <= $spanCols; $c++) {
            $row[$c] = $this->textCell('', self::STYLE_SECTION);
        }

        return $row;
    }

    /**
     * @return array{type: string, value: string, style: int}
     */
    private function textCell(string $value, int $style): array
    {
        return ['type' => 'str', 'value' => $value, 'style' => $style];
    }

    /**
     * @return array{type: string, value: float|int, style: int}
     */
    private function numCell(float|int $value, int $style): array
    {
        return ['type' => 'num', 'value' => $value, 'style' => $style];
    }

    /**
     * @return array{type: string, formula: string, value: float|int, style: int}
     */
    private function formulaCell(string $formula, float|int $cachedValue, int $style): array
    {
        return ['type' => 'formula', 'formula' => $formula, 'value' => $cachedValue, 'style' => $style];
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = intdiv($index - 1, 26);
        }

        return $letter;
    }

    private function cellRef(int $col, int $row): string
    {
        return $this->colLetter($col) . $row;
    }

    private function absRef(int $col, int $row): string
    {
        return '$' . $this->colLetter($col) . '$' . $row;
    }

    private function absRowRef(int $col, int $row): string
    {
        return $this->colLetter($col) . '$' . $row;
    }

    /**
     * @param  array<int, array<int, array<string, mixed>>>  $rows
     * @param  array<int, float>  $colWidths
     */
    private function renderWorksheetXml(array $rows, array $colWidths): string
    {
        $w = new XMLWriter;
        $w->openMemory();
        $w->startDocument('1.0', 'UTF-8', 'yes');
        $w->startElement('worksheet');
        $w->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        $w->startElement('sheetViews');
        $w->startElement('sheetView');
        $w->writeAttribute('workbookViewId', '0');
        $w->endElement();
        $w->endElement();

        if (! empty($colWidths)) {
            $w->startElement('cols');
            ksort($colWidths);
            foreach ($colWidths as $colIdx => $width) {
                $w->startElement('col');
                $w->writeAttribute('min', (string) $colIdx);
                $w->writeAttribute('max', (string) $colIdx);
                $w->writeAttribute('width', number_format($width, 2, '.', ''));
                $w->writeAttribute('customWidth', '1');
                $w->endElement();
            }
            $w->endElement();
        }

        $w->startElement('sheetData');
        ksort($rows);
        foreach ($rows as $rowIdx => $cols) {
            $w->startElement('row');
            $w->writeAttribute('r', (string) $rowIdx);

            ksort($cols);
            foreach ($cols as $colIdx => $cell) {
                $ref = $this->cellRef($colIdx, $rowIdx);
                $w->startElement('c');
                $w->writeAttribute('r', $ref);
                $w->writeAttribute('s', (string) ($cell['style'] ?? 0));

                if ($cell['type'] === 'str') {
                    $w->writeAttribute('t', 'inlineStr');
                    $w->startElement('is');
                    $w->startElement('t');
                    $valStr = (string) $cell['value'];
                    if ($valStr !== trim($valStr)) {
                        $w->writeAttribute('xml:space', 'preserve');
                    }
                    $w->text($valStr);
                    $w->endElement();
                    $w->endElement();
                } elseif ($cell['type'] === 'num') {
                    $w->writeElement('v', $this->formatXmlNumber($cell['value']));
                } elseif ($cell['type'] === 'formula') {
                    $w->writeElement('f', (string) $cell['formula']);
                    $w->writeElement('v', $this->formatXmlNumber($cell['value']));
                }

                $w->endElement();
            }

            $w->endElement();
        }
        $w->endElement();

        $w->endElement();

        return $w->outputMemory();
    }

    private function formatXmlNumber(float|int $value): string
    {
        if (is_int($value)) {
            return (string) $value;
        }

        $formatted = sprintf('%.12F', $value);
        $trimmed = rtrim(rtrim($formatted, '0'), '.');

        return $trimmed === '' || $trimmed === '-0' ? '0' : $trimmed;
    }

    private function buildContentTypesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML;
    }

    private function buildRootRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
    }

    private function buildWorkbookXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets>
        <sheet name="TOPSIS_Hitung" sheetId="1" r:id="rId1"/>
        <sheet name="Ringkasan_Label" sheetId="2" r:id="rId2"/>
    </sheets>
    <calcPr calcId="191029" fullCalcOnLoad="1"/>
</workbook>
XML;
    }

    private function buildWorkbookRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>
    <Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;
    }

    private function buildStylesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <numFmts count="1">
        <numFmt numFmtId="164" formatCode="0.0000"/>
    </numFmts>
    <fonts count="4">
        <font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>
        <font><b/><sz val="13"/><color rgb="FF1E3A8A"/><name val="Calibri"/></font>
        <font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
        <font><b/><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>
    </fonts>
    <fills count="6">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="gray125"/></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FF1E3A8A"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFFEF9C3"/></patternFill></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>
    </fills>
    <borders count="2">
        <border><left/><right/><top/><bottom/><diagonal/></border>
        <border>
            <left style="thin"><color rgb="FFCBD5E1"/></left>
            <right style="thin"><color rgb="FFCBD5E1"/></right>
            <top style="thin"><color rgb="FFCBD5E1"/></top>
            <bottom style="thin"><color rgb="FFCBD5E1"/></bottom>
            <diagonal/>
        </border>
    </borders>
    <cellStyleXfs count="1">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
    </cellStyleXfs>
    <cellXfs count="12">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
        <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>
        <xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
        <xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
        <xf numFmtId="1" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="1" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="164" fontId="3" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="1" fontId="3" fillId="5" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
        <xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
    </cellXfs>
</styleSheet>
XML;
    }
}
