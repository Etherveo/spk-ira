<?php

namespace Tests\Unit;

use App\Domain\Decision\TopsisEngine;
use PHPUnit\Framework\TestCase;

class TopsisEngineTest extends TestCase
{
    private function loadFixture(): array
    {
        $path = dirname(__DIR__) . '/Fixtures/workbook_v3_expected.json';

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_hasil_topsis_sesuai_persis_dengan_workbook_v3(): void
    {
        $fixture = $this->loadFixture();
        $engine = new TopsisEngine();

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

        $hasil = $engine->hitung(
            $alternatif,
            $kriteria,
            $fixture['matriks_keputusan'],
            $fixture['urutan_prioritas']['anggaran_ilustrasi']
        );

        $this->assertTrue($hasil['valid']);
        $this->assertEmpty($hasil['warnings']);

        $exp = $fixture['topsis'];

        // Bobot w, sum_sq, divisor, a+, a-, r+, r-
        foreach ($kriteria as $k) {
            $kodeK = $k['kode'];
            $this->assertEqualsWithDelta($exp['bobot_w'][$kodeK], $hasil['bobot_w'][$kodeK], 1e-9);
            $this->assertEqualsWithDelta($exp['sum_sq'][$kodeK], $hasil['sum_sq'][$kodeK], 1e-9);
            $this->assertEqualsWithDelta(
                $exp['divisor'][$kodeK],
                $hasil['divisor'][$kodeK],
                max(1e-9, abs($exp['divisor'][$kodeK]) * 1e-12)
            );
            $this->assertEqualsWithDelta($exp['a_plus'][$kodeK], $hasil['a_plus'][$kodeK], 1e-9);
            $this->assertEqualsWithDelta($exp['a_minus'][$kodeK], $hasil['a_minus'][$kodeK], 1e-9);
            $this->assertEqualsWithDelta($exp['r_plus'][$kodeK], $hasil['r_plus'][$kodeK], 1e-9);
            $this->assertEqualsWithDelta($exp['r_minus'][$kodeK], $hasil['r_minus'][$kodeK], 1e-9);
        }

        // Matriks R, Y, D+, D-, V, Peringkat, Urutan Unik
        foreach ($alternatif as $a) {
            $kodeA = $a['kode'];
            foreach ($kriteria as $k) {
                $kodeK = $k['kode'];
                $this->assertEqualsWithDelta($exp['r'][$kodeA][$kodeK], $hasil['matriks_r'][$kodeA][$kodeK], 1e-9);
                $this->assertEqualsWithDelta($exp['y'][$kodeA][$kodeK], $hasil['matriks_y'][$kodeA][$kodeK], 1e-9);
                $this->assertEqualsWithDelta($exp['sq_diff_plus'][$kodeA][$kodeK], $hasil['sq_diff_plus'][$kodeA][$kodeK], 1e-9);
                $this->assertEqualsWithDelta($exp['sq_diff_minus'][$kodeA][$kodeK], $hasil['sq_diff_minus'][$kodeA][$kodeK], 1e-9);
            }

            $this->assertEqualsWithDelta($exp['d_plus'][$kodeA], $hasil['d_plus'][$kodeA], 1e-9);
            $this->assertEqualsWithDelta($exp['d_minus'][$kodeA], $hasil['d_minus'][$kodeA], 1e-9);
            $this->assertEqualsWithDelta($exp['v'][$kodeA], $hasil['v'][$kodeA], 1e-9);
            $this->assertSame($exp['peringkat'][$kodeA], $hasil['peringkat'][$kodeA]);
            $this->assertSame($exp['urutan_unik'][$kodeA], $hasil['urutan_unik'][$kodeA]);
        }

        // Uji acuan urutan prioritas & biaya kumulatif sesuai fixture workbook
        $kodeUrutan = array_column($hasil['urutan_prioritas'], 'kode');
        $expectedUrutan = array_column($fixture['urutan_prioritas']['baris'], 'kode');
        $this->assertSame($expectedUrutan, $kodeUrutan);

        foreach ($fixture['urutan_prioritas']['baris'] as $idx => $expRow) {
            $actualRow = $hasil['urutan_prioritas'][$idx];
            $this->assertSame($expRow['kode'], $actualRow['kode']);
            $this->assertSame($expRow['peringkat'], $actualRow['peringkat']);
            $this->assertEqualsWithDelta($expRow['biaya_kumulatif'], $actualRow['biaya_kumulatif'], 1e-9);
            $this->assertSame($expRow['muat_anggaran'], $actualRow['muat_anggaran']);
        }
    }

    public function test_pemecahan_seri_v_mengikuti_urutan_alternatif(): void
    {
        $engine = new TopsisEngine();

        $alternatif = [
            ['kode' => 'X2', 'nama' => 'Fitur Kedua', 'urutan' => 2, 'biaya' => 1000, 'waktu' => 1],
            ['kode' => 'X1', 'nama' => 'Fitur Pertama', 'urutan' => 1, 'biaya' => 1000, 'waktu' => 1],
        ];
        $kriteria = [
            ['kode' => 'K1', 'nama' => 'Manfaat', 'atribut' => 'benefit', 'bobot' => 50],
            ['kode' => 'K2', 'nama' => 'Biaya', 'atribut' => 'cost', 'bobot' => 50],
        ];
        $matriksX = [
            'X1' => ['K1' => 4, 'K2' => 1000],
            'X2' => ['K1' => 4, 'K2' => 1000],
        ];

        $hasil = $engine->hitung($alternatif, $kriteria, $matriksX, 5000);

        $this->assertTrue($hasil['valid']);
        $this->assertSame(1, $hasil['peringkat']['X1']);
        $this->assertSame(1, $hasil['peringkat']['X2']);
        $this->assertSame(1, $hasil['urutan_unik']['X1']);
        $this->assertSame(2, $hasil['urutan_unik']['X2']);
        $this->assertSame(['X1', 'X2'], array_column($hasil['urutan_prioritas'], 'kode'));
    }

    public function test_engine_generik_bekerja_untuk_dimensi_non_5x6_dan_bobot_nol(): void
    {
        $engine = new TopsisEngine();

        // Uji dimensi 3 alternatif x 4 kriteria dengan 1 kriteria berbobot 0 (sesuai Q2)
        $alternatif = [
            ['kode' => 'P1', 'nama' => 'Paket Satu', 'urutan' => 1, 'biaya' => 2000000, 'waktu' => 2],
            ['kode' => 'P2', 'nama' => 'Paket Dua', 'urutan' => 2, 'biaya' => 4000000, 'waktu' => 3],
            ['kode' => 'P3', 'nama' => 'Paket Tiga', 'urutan' => 3, 'biaya' => 1500000, 'waktu' => 1],
        ];
        $kriteria = [
            ['kode' => 'K1', 'nama' => 'Kualitas', 'atribut' => 'benefit', 'bobot' => 60],
            ['kode' => 'K2', 'nama' => 'Biaya', 'atribut' => 'cost', 'bobot' => 40],
            ['kode' => 'K3', 'nama' => 'Cadangan', 'atribut' => 'benefit', 'bobot' => 0],
            ['kode' => 'K4', 'nama' => 'Waktu', 'atribut' => 'cost', 'bobot' => 0],
        ];
        $matriksX = [
            'P1' => ['K1' => 5, 'K2' => 2000000, 'K3' => 3, 'K4' => 2],
            'P2' => ['K1' => 3, 'K2' => 4000000, 'K3' => 4, 'K4' => 3],
            'P3' => ['K1' => 4, 'K2' => 1500000, 'K3' => 2, 'K4' => 1],
        ];

        $hasil = $engine->hitung($alternatif, $kriteria, $matriksX, 3000000);

        $this->assertTrue($hasil['valid']);
        $this->assertNotEmpty($hasil['warnings']);
        $this->assertStringContainsString('bobot 0', $hasil['warnings'][0]);
        $this->assertCount(3, $hasil['urutan_prioritas']);
        $this->assertEqualsWithDelta(1.0, array_sum($hasil['bobot_w']), 1e-9);
    }
}
