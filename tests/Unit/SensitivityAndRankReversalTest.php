<?php

namespace Tests\Unit;

use App\Domain\Decision\RankReversalAnalyzer;
use App\Domain\Decision\SensitivityAnalyzer;
use App\Domain\Decision\TopsisEngine;
use PHPUnit\Framework\TestCase;

class SensitivityAndRankReversalTest extends TestCase
{
    private function loadFixture(): array
    {
        $path = dirname(__DIR__) . '/Fixtures/workbook_v3_expected.json';

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    private function buildInputs(array $fixture): array
    {
        $ringkasanEst = [];
        foreach ($fixture['estimasi']['ringkasan'] as $r) {
            $ringkasanEst[$r['kode']] = $r;
        }

        $alternatif = array_map(static fn (array $a) => [
            'kode' => $a['kode'],
            'nama' => $a['nama'],
            'urutan' => $a['urutan'],
            'biaya' => $ringkasanEst[$a['kode']]['total_biaya_c4'],
            'waktu' => $ringkasanEst[$a['kode']]['waktu_c5'],
        ], $fixture['alternatif']);

        $kriteria = array_map(static fn (array $k) => [
            'kode' => $k['kode'],
            'nama' => $k['nama'],
            'atribut' => $k['atribut'],
            'bobot' => $k['bobot'],
        ], $fixture['kriteria']);

        return [$alternatif, $kriteria, $fixture['matriks_keputusan']];
    }

    public function test_skenario_bobot_dan_36_uji_oat_sesuai_workbook(): void
    {
        $fixture = $this->loadFixture();
        [$alternatif, $kriteria, $matriksX] = $this->buildInputs($fixture);

        $engine = new TopsisEngine();
        $hasilDasar = $engine->hitung(
            $alternatif,
            $kriteria,
            $matriksX,
            $fixture['urutan_prioritas']['anggaran_ilustrasi']
        );

        $sens = new SensitivityAnalyzer();

        // 1. Uji semua skenario (Dasar + SK1-SK3 + S1-S3)
        $skenarioInput = array_map(static fn (array $sk) => [
            'kode' => $sk['kode'],
            'nama' => $sk['deskripsi'],
            'deskripsi' => $sk['deskripsi'],
            'bobot_map' => $sk['bobot_map'],
        ], $fixture['sensitivitas']['skenario']);

        $actualSkenario = $sens->analisisSkenario($hasilDasar, $skenarioInput);
        $this->assertCount(7, $actualSkenario);

        foreach ($fixture['sensitivitas']['skenario'] as $idx => $expSk) {
            $act = $actualSkenario[$idx];
            $this->assertTrue($act['valid']);
            $this->assertSame($expSk['kode'], $act['kode']);
            $this->assertSame($expSk['peringkat_1'], $act['peringkat_1']);

            foreach ($alternatif as $a) {
                $kodeA = $a['kode'];
                if ($expSk['d_plus'] !== null) {
                    $this->assertEqualsWithDelta($expSk['d_plus'][$kodeA], $act['d_plus'][$kodeA], 1e-9);
                }
                if ($expSk['d_minus'] !== null) {
                    $this->assertEqualsWithDelta($expSk['d_minus'][$kodeA], $act['d_minus'][$kodeA], 1e-9);
                }
                $this->assertEqualsWithDelta($expSk['v'][$kodeA], $act['v'][$kodeA], 1e-9);
                $this->assertSame($expSk['peringkat'][$kodeA], $act['peringkat'][$kodeA]);

                if ($expSk['perubahan'] !== null) {
                    $this->assertSame($expSk['perubahan'][$kodeA], $act['perubahan'][$kodeA]);
                }
            }

            if ($expSk['jumlah_berubah'] !== null) {
                $this->assertSame($expSk['jumlah_berubah'], $act['jumlah_berubah']);
            }
        }

        // 2. Uji 36 baris OAT
        $actualOat = $sens->analisisOat($hasilDasar);
        $expOat = $fixture['sensitivitas']['oat'];

        $this->assertSame($expOat['ringkasan'], $actualOat['ringkasan']);
        $this->assertCount(36, $actualOat['baris']);

        foreach ($expOat['baris'] as $idx => $expRow) {
            $actRow = $actualOat['baris'][$idx];
            $this->assertSame($expRow['kriteria'], $actRow['kriteria']);
            $this->assertEqualsWithDelta($expRow['delta'], $actRow['delta'], 1e-9);
            $this->assertSame($expRow['peringkat_1'], $actRow['peringkat_1']);
            $this->assertSame($expRow['jumlah_berubah'], $actRow['jumlah_berubah']);

            foreach ($kriteria as $k) {
                $this->assertEqualsWithDelta($expRow['w'][$k['kode']], $actRow['w'][$k['kode']], 1e-9);
            }
            foreach ($alternatif as $a) {
                $kodeA = $a['kode'];
                $this->assertEqualsWithDelta($expRow['v'][$kodeA], $actRow['v'][$kodeA], 1e-9);
                $this->assertSame($expRow['peringkat'][$kodeA], $actRow['peringkat'][$kodeA]);
            }
        }
    }

    public function test_rank_reversal_5_blok_sesuai_workbook_dan_penanganan_alternatif_kurang_dari_3(): void
    {
        $fixture = $this->loadFixture();
        [$alternatif, $kriteria, $matriksX] = $this->buildInputs($fixture);

        $engine = new TopsisEngine();
        $hasilDasar = $engine->hitung($alternatif, $kriteria, $matriksX);

        $rr = new RankReversalAnalyzer($engine);
        $actual = $rr->analisis($alternatif, $kriteria, $matriksX, $hasilDasar);

        $this->assertTrue($actual['tersedia']);

        $expRr = $fixture['rank_reversal'];
        foreach ($expRr['ringkasan'] as $idx => $expRing) {
            $actRing = $actual['ringkasan'][$idx];
            $this->assertSame($expRing['alternatif_dihapus'], $actRing['alternatif_dihapus']);
            $this->assertSame($expRing['peringkat_baru'], $actRing['peringkat_baru']);
            $this->assertSame($expRing['acuan'], $actRing['acuan']);
            $this->assertSame($expRing['status'], $actRing['status']);
        }

        foreach ($expRr['blok'] as $idx => $expBlok) {
            $actBlok = $actual['blok'][$idx];
            $this->assertSame($expBlok['alternatif_dihapus'], $actBlok['alternatif_dihapus']);
            $this->assertTrue($actBlok['valid']);

            foreach ($kriteria as $k) {
                $kodeK = $k['kode'];
                $this->assertEqualsWithDelta($expBlok['r_plus'][$kodeK], $actBlok['r_plus'][$kodeK], 1e-9);
                $this->assertEqualsWithDelta($expBlok['r_minus'][$kodeK], $actBlok['r_minus'][$kodeK], 1e-9);
            }

            foreach ($expBlok['v'] as $kodeAlt => $expV) {
                foreach ($kriteria as $k) {
                    $kodeK = $k['kode'];
                    $this->assertEqualsWithDelta($expBlok['r'][$kodeAlt][$kodeK], $actBlok['r'][$kodeAlt][$kodeK], 1e-9);
                }
                $this->assertEqualsWithDelta($expBlok['d_plus'][$kodeAlt], $actBlok['d_plus'][$kodeAlt], 1e-9);
                $this->assertEqualsWithDelta($expBlok['d_minus'][$kodeAlt], $actBlok['d_minus'][$kodeAlt], 1e-9);
                $this->assertEqualsWithDelta($expV, $actBlok['v'][$kodeAlt], 1e-9);
                $this->assertSame($expBlok['peringkat'][$kodeAlt], $actBlok['peringkat'][$kodeAlt]);
            }
        }

        // Kasus < 3 alternatif
        $sub2Alt = array_slice($alternatif, 0, 2);
        $subMatriks = ['A1' => $matriksX['A1'], 'A2' => $matriksX['A2']];
        $hasil2 = $engine->hitung($sub2Alt, $kriteria, $subMatriks);
        $rr2 = $rr->analisis($sub2Alt, $kriteria, $subMatriks, $hasil2);

        $this->assertFalse($rr2['tersedia']);
        $this->assertStringContainsString('minimal 3 alternatif', $rr2['pesan']);
    }
}
