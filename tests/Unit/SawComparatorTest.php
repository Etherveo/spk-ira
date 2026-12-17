<?php

namespace Tests\Unit;

use App\Domain\Decision\SawComparator;
use App\Domain\Decision\TopsisEngine;
use PHPUnit\Framework\TestCase;

class SawComparatorTest extends TestCase
{
    private function loadFixture(): array
    {
        $path = dirname(__DIR__) . '/Fixtures/contoh_ira_5kriteria_expected.json';

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_pembanding_saw_vs_topsis_sesuai_fixture(): void
    {
        $fixture = $this->loadFixture();

        $engine = new TopsisEngine();
        $hasilTopsis = $engine->hitung(
            $fixture['alternatif'],
            $fixture['kriteria'],
            $fixture['matriks_x'],
            0.0
        );

        $saw = new SawComparator();
        $actual = $saw->bandingkan($hasilTopsis);

        $expSaw = $fixture['saw'];
        $this->assertSame($expSaw['jumlah_berbeda'], $actual['jumlah_berbeda']);

        foreach ($actual['perbandingan'] as $row) {
            $kodeA = $row['kode'];
            $this->assertEqualsWithDelta($expSaw['v_saw'][$kodeA], $row['v_saw'], 1e-9);
            $this->assertSame($expSaw['peringkat_saw'][$kodeA], $row['peringkat_saw']);
            $this->assertEqualsWithDelta($fixture['topsis']['v'][$kodeA], $row['v_topsis'], 1e-9);
            $this->assertSame($fixture['topsis']['peringkat'][$kodeA], $row['peringkat_topsis']);
        }
    }
}
