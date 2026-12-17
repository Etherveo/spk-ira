<?php

namespace Tests\Unit;

use App\Domain\Decision\TopsisEngine;
use PHPUnit\Framework\TestCase;

class TopsisEngineTest extends TestCase
{
    private function loadFixture(): array
    {
        $path = dirname(__DIR__) . '/Fixtures/contoh_ira_5kriteria_expected.json';

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_hasil_topsis_sesuai_persis_dengan_contoh_ira_lima_kriteria(): void
    {
        $fixture = $this->loadFixture();
        $engine = new TopsisEngine();

        $hasil = $engine->hitung(
            $fixture['alternatif'],
            $fixture['kriteria'],
            $fixture['matriks_x'],
            0.0
        );

        $this->assertTrue($hasil['valid']);
        $this->assertEmpty($hasil['warnings']);

        $exp = $fixture['topsis'];

        foreach ($fixture['kriteria'] as $k) {
            $kodeK = $k['kode'];
            $this->assertEqualsWithDelta($exp['bobot_w'][$kodeK], $hasil['bobot_w'][$kodeK], 1e-9);
            $this->assertEqualsWithDelta($exp['sum_sq'][$kodeK], $hasil['sum_sq'][$kodeK], 1e-9);
            $this->assertEqualsWithDelta($exp['divisor'][$kodeK], $hasil['divisor'][$kodeK], 1e-9);
            $this->assertEqualsWithDelta($exp['a_plus'][$kodeK], $hasil['a_plus'][$kodeK], 1e-9);
            $this->assertEqualsWithDelta($exp['a_minus'][$kodeK], $hasil['a_minus'][$kodeK], 1e-9);
        }

        foreach ($fixture['alternatif'] as $a) {
            $kodeA = $a['kode'];
            foreach ($fixture['kriteria'] as $k) {
                $kodeK = $k['kode'];
                $this->assertEqualsWithDelta($exp['r'][$kodeA][$kodeK], $hasil['matriks_r'][$kodeA][$kodeK], 1e-9);
                $this->assertEqualsWithDelta($exp['y'][$kodeA][$kodeK], $hasil['matriks_y'][$kodeA][$kodeK], 1e-9);
            }

            $this->assertEqualsWithDelta($exp['d_plus'][$kodeA], $hasil['d_plus'][$kodeA], 1e-9);
            $this->assertEqualsWithDelta($exp['d_minus'][$kodeA], $hasil['d_minus'][$kodeA], 1e-9);
            $this->assertEqualsWithDelta($exp['v'][$kodeA], $hasil['v'][$kodeA], 1e-9);
            $this->assertSame($exp['peringkat'][$kodeA], $hasil['peringkat'][$kodeA]);
            $this->assertSame($exp['urutan_unik'][$kodeA], $hasil['urutan_unik'][$kodeA]);
        }

        $kodeUrutan = array_column($hasil['urutan_prioritas'], 'kode');
        $this->assertSame(['A1', 'A2', 'A3', 'A5', 'A4'], $kodeUrutan);
    }

    public function test_pemecahan_seri_v_mengikuti_urutan_alternatif(): void
    {
        $engine = new TopsisEngine();

        $alternatif = [
            ['kode' => 'X2', 'nama' => 'Fitur Kedua', 'urutan' => 2],
            ['kode' => 'X1', 'nama' => 'Fitur Pertama', 'urutan' => 1],
        ];
        $kriteria = [
            ['kode' => 'K1', 'nama' => 'Manfaat', 'atribut' => 'benefit', 'bobot' => 50],
            ['kode' => 'K2', 'nama' => 'Biaya', 'atribut' => 'cost', 'bobot' => 50],
        ];
        $matriksX = [
            'X1' => ['K1' => 4, 'K2' => 2],
            'X2' => ['K1' => 4, 'K2' => 2],
        ];

        $hasil = $engine->hitung($alternatif, $kriteria, $matriksX);

        $this->assertTrue($hasil['valid']);
        $this->assertSame(1, $hasil['peringkat']['X1']);
        $this->assertSame(1, $hasil['peringkat']['X2']);
        $this->assertSame(1, $hasil['urutan_unik']['X1']);
        $this->assertSame(2, $hasil['urutan_unik']['X2']);
        $this->assertSame(['X1', 'X2'], array_column($hasil['urutan_prioritas'], 'kode'));
    }

    public function test_engine_generik_bekerja_untuk_berbagai_dimensi_dan_bobot_nol(): void
    {
        $engine = new TopsisEngine();

        $alternatif = [
            ['kode' => 'P1', 'nama' => 'Paket Satu', 'urutan' => 1],
            ['kode' => 'P2', 'nama' => 'Paket Dua', 'urutan' => 2],
            ['kode' => 'P3', 'nama' => 'Paket Tiga', 'urutan' => 3],
        ];
        $kriteria = [
            ['kode' => 'K1', 'nama' => 'Kualitas', 'atribut' => 'benefit', 'bobot' => 60],
            ['kode' => 'K2', 'nama' => 'Biaya', 'atribut' => 'cost', 'bobot' => 40],
            ['kode' => 'K3', 'nama' => 'Cadangan', 'atribut' => 'benefit', 'bobot' => 0],
            ['kode' => 'K4', 'nama' => 'Waktu', 'atribut' => 'cost', 'bobot' => 0],
        ];
        $matriksX = [
            'P1' => ['K1' => 5, 'K2' => 2, 'K3' => 3, 'K4' => 2],
            'P2' => ['K1' => 3, 'K2' => 4, 'K3' => 4, 'K4' => 3],
            'P3' => ['K1' => 4, 'K2' => 1, 'K3' => 2, 'K4' => 1],
        ];

        $hasil = $engine->hitung($alternatif, $kriteria, $matriksX);

        $this->assertTrue($hasil['valid']);
        $this->assertNotEmpty($hasil['warnings']);
        $this->assertStringContainsString('bobot 0', $hasil['warnings'][0]);
        $this->assertCount(3, $hasil['urutan_prioritas']);
        $this->assertEqualsWithDelta(1.0, array_sum($hasil['bobot_w']), 1e-9);
    }
}
