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
        $path = dirname(__DIR__) . '/Fixtures/contoh_ira_5kriteria_expected.json';

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_30_uji_oat_sesuai_fixture_contoh_ira(): void
    {
        $fixture = $this->loadFixture();
        $engine = new TopsisEngine();
        $hasilDasar = $engine->hitung(
            $fixture['alternatif'],
            $fixture['kriteria'],
            $fixture['matriks_x'],
            0.0
        );

        $sens = new SensitivityAnalyzer();
        $actualOat = $sens->analisisOat($hasilDasar);
        $expOat = $fixture['oat'];

        $this->assertSame($expOat['ringkasan']['jumlah_uji'], $actualOat['ringkasan']['jumlah_uji']);
        $this->assertSame($expOat['ringkasan']['uji_peringkat_1_berubah'], $actualOat['ringkasan']['uji_peringkat_1_berubah']);
        $this->assertSame($expOat['ringkasan']['uji_urutan_berubah'], $actualOat['ringkasan']['uji_urutan_berubah']);
        $this->assertCount(30, $actualOat['baris']);

        foreach ($expOat['baris'] as $idx => $expRow) {
            $actRow = $actualOat['baris'][$idx];
            $this->assertSame($expRow['kriteria'], $actRow['kriteria']);
            $this->assertEqualsWithDelta($expRow['delta'], $actRow['delta'], 1e-9);
            $this->assertSame($expRow['peringkat_1'], $actRow['peringkat_1']);
            $this->assertSame($expRow['jumlah_berubah'], $actRow['jumlah_berubah']);

            foreach ($fixture['alternatif'] as $a) {
                $kodeA = $a['kode'];
                $this->assertEqualsWithDelta($expRow['v'][$kodeA], $actRow['v'][$kodeA], 1e-9);
                $this->assertSame($expRow['peringkat'][$kodeA], $actRow['peringkat'][$kodeA]);
            }
        }
    }

    public function test_rank_reversal_5_blok_sesuai_fixture_dan_penanganan_kurang_dari_3_alternatif(): void
    {
        $fixture = $this->loadFixture();
        $engine = new TopsisEngine();
        $hasilDasar = $engine->hitung(
            $fixture['alternatif'],
            $fixture['kriteria'],
            $fixture['matriks_x'],
            0.0
        );

        $rr = new RankReversalAnalyzer($engine);
        $actual = $rr->analisis($fixture['alternatif'], $fixture['kriteria'], $fixture['matriks_x'], $hasilDasar);

        $this->assertTrue($actual['tersedia']);
        $this->assertCount(5, $actual['blok']);

        foreach ($fixture['rank_reversal'] as $idx => $expBlok) {
            $actRing = $actual['ringkasan'][$idx];
            $actBlok = $actual['blok'][$idx];

            $this->assertSame($expBlok['alternatif_dihapus'], $actRing['alternatif_dihapus']);
            $this->assertSame($expBlok['status'], $actRing['status']);
            $this->assertTrue($actBlok['valid']);

            foreach ($expBlok['v'] as $kodeAlt => $expV) {
                $this->assertEqualsWithDelta($expV, $actBlok['v'][$kodeAlt], 1e-9);
                $this->assertSame($expBlok['peringkat'][$kodeAlt], $actBlok['peringkat'][$kodeAlt]);
            }
        }

        // Kasus < 3 alternatif
        $sub2Alt = array_slice($fixture['alternatif'], 0, 2);
        $subMatriks = ['A1' => $fixture['matriks_x']['A1'], 'A2' => $fixture['matriks_x']['A2']];
        $hasil2 = $engine->hitung($sub2Alt, $fixture['kriteria'], $subMatriks);
        $rr2 = $rr->analisis($sub2Alt, $fixture['kriteria'], $subMatriks, $hasil2);

        $this->assertFalse($rr2['tersedia']);
        $this->assertStringContainsString('minimal 3 alternatif', $rr2['pesan']);
    }
}
