<?php

namespace Tests\Unit;

use App\Domain\Decision\SawComparator;
use App\Domain\Decision\TopsisEngine;
use PHPUnit\Framework\TestCase;

class SawComparatorTest extends TestCase
{
    private function loadFixture(): array
    {
        $path = dirname(__DIR__) . '/Fixtures/workbook_v3_expected.json';

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_pembanding_saw_vs_topsis_sesuai_workbook(): void
    {
        $fixture = $this->loadFixture();

        $alternatif = array_map(static fn (array $a) => [
            'kode' => $a['kode'],
            'nama' => $a['nama'],
            'urutan' => $a['urutan'],
        ], $fixture['alternatif']);

        $kriteria = array_map(static fn (array $k) => [
            'kode' => $k['kode'],
            'nama' => $k['nama'],
            'atribut' => $k['atribut'],
            'bobot' => $k['bobot'],
        ], $fixture['kriteria']);

        $engine = new TopsisEngine();
        $hasilTopsis = $engine->hitung($alternatif, $kriteria, $fixture['matriks_keputusan']);

        $saw = new SawComparator();
        $actual = $saw->bandingkan($hasilTopsis);

        $expSaw = $fixture['banding_saw'];

        foreach ($alternatif as $a) {
            $kodeA = $a['kode'];
            foreach ($kriteria as $k) {
                $kodeK = $k['kode'];
                $this->assertEqualsWithDelta(
                    $expSaw['normalisasi'][$kodeA][$kodeK],
                    $actual['normalisasi'][$kodeA][$kodeK],
                    1e-9
                );
            }
        }

        foreach ($expSaw['perbandingan'] as $idx => $expRow) {
            $actRow = $actual['perbandingan'][$idx];
            $this->assertSame($expRow['kode'], $actRow['kode']);
            $this->assertEqualsWithDelta($expRow['v_saw'], $actRow['v_saw'], 1e-9);
            $this->assertSame($expRow['peringkat_saw'], $actRow['peringkat_saw']);
            $this->assertEqualsWithDelta($expRow['v_topsis'], $actRow['v_topsis'], 1e-9);
            $this->assertSame($expRow['peringkat_topsis'], $actRow['peringkat_topsis']);
            $this->assertSame($expRow['selisih_peringkat'], $actRow['selisih_peringkat']);
            $this->assertSame($expRow['keterangan'], $actRow['keterangan']);
        }
    }
}
