<?php

namespace Tests\Unit;

use App\Domain\Decision\TopsisEngine;
use PHPUnit\Framework\TestCase;

class ModularExampleCalculationTest extends TestCase
{
    public function test_hitung_manual_contoh_modular_cocok_dengan_engine(): void
    {
        $alternatif = [
            ['kode' => 'A1', 'nama' => 'Kasir Barcode Cepat', 'urutan' => 1, 'biaya' => 4500000.0],
            ['kode' => 'A2', 'nama' => 'Rekap Stok Harian Otomatis', 'urutan' => 2, 'biaya' => 3500000.0],
            ['kode' => 'A3', 'nama' => 'Program Poin Pelanggan', 'urutan' => 3, 'biaya' => 6000000.0],
            ['kode' => 'A4', 'nama' => 'Katalog Harga Grosir Bertingkat', 'urutan' => 4, 'biaya' => 5000000.0],
        ];

        $kriteria = [
            ['kode' => 'C1', 'nama' => 'Dampak Penjualan Harian', 'atribut' => 'benefit', 'bobot' => 35.0],
            ['kode' => 'C2', 'nama' => 'Kemudahan Dipakai Kasir', 'atribut' => 'benefit', 'bobot' => 25.0],
            ['kode' => 'C3', 'nama' => 'Biaya Pengembangan', 'atribut' => 'cost', 'bobot' => 25.0],
            ['kode' => 'C4', 'nama' => 'Waktu Pengerjaan', 'atribut' => 'cost', 'bobot' => 15.0],
        ];

        $matriksX = [
            'A1' => ['C1' => 5.0, 'C2' => 4.0, 'C3' => 4500000.0, 'C4' => 3.0],
            'A2' => ['C1' => 4.0, 'C2' => 5.0, 'C3' => 3500000.0, 'C4' => 2.0],
            'A3' => ['C1' => 3.0, 'C2' => 3.0, 'C3' => 6000000.0, 'C4' => 5.0],
            'A4' => ['C1' => 4.0, 'C2' => 4.0, 'C3' => 5000000.0, 'C4' => 4.0],
        ];

        // Hitung manual langkah demi langkah:
        // Pembagi akar jumlah kuadrat kolom:
        $divC1 = sqrt(25 + 16 + 9 + 16); // sqrt(66)
        $divC2 = sqrt(16 + 25 + 9 + 16); // sqrt(66)
        $divC3 = sqrt(4500000 ** 2 + 3500000 ** 2 + 6000000 ** 2 + 5000000 ** 2); // sqrt(93500000000000)
        $divC4 = sqrt(9 + 4 + 25 + 16); // sqrt(54)

        $divs = ['C1' => $divC1, 'C2' => $divC2, 'C3' => $divC3, 'C4' => $divC4];
        $weights = ['C1' => 0.35, 'C2' => 0.25, 'C3' => 0.25, 'C4' => 0.15];

        $manualR = [];
        $manualY = [];
        foreach ($matriksX as $altKode => $cols) {
            foreach ($cols as $kritKode => $val) {
                $r = $val / $divs[$kritKode];
                $manualR[$altKode][$kritKode] = $r;
                $manualY[$altKode][$kritKode] = $weights[$kritKode] * $r;
            }
        }

        $yCol = static fn (string $k): array => array_map(static fn (string $a) => $manualY[$a][$k], ['A1', 'A2', 'A3', 'A4']);

        $manualAPlus = [
            'C1' => max($yCol('C1')),
            'C2' => max($yCol('C2')),
            'C3' => min($yCol('C3')),
            'C4' => min($yCol('C4')),
        ];
        $manualAMinus = [
            'C1' => min($yCol('C1')),
            'C2' => min($yCol('C2')),
            'C3' => max($yCol('C3')),
            'C4' => max($yCol('C4')),
        ];

        $manualV = [];
        $manualDPlus = [];
        $manualDMinus = [];
        foreach (['A1', 'A2', 'A3', 'A4'] as $altKode) {
            $sqP = 0.0;
            $sqM = 0.0;
            foreach (['C1', 'C2', 'C3', 'C4'] as $kritKode) {
                $sqP += ($manualY[$altKode][$kritKode] - $manualAPlus[$kritKode]) ** 2;
                $sqM += ($manualY[$altKode][$kritKode] - $manualAMinus[$kritKode]) ** 2;
            }
            $dp = sqrt($sqP);
            $dm = sqrt($sqM);
            $manualDPlus[$altKode] = $dp;
            $manualDMinus[$altKode] = $dm;
            $manualV[$altKode] = $dm / ($dp + $dm);
        }

        $engine = new TopsisEngine();
        $hasil = $engine->hitung($alternatif, $kriteria, $matriksX, 12000000.0);

        $this->assertTrue($hasil['valid']);

        foreach (['A1', 'A2', 'A3', 'A4'] as $altKode) {
            $this->assertEqualsWithDelta($manualDPlus[$altKode], $hasil['d_plus'][$altKode], 1e-9);
            $this->assertEqualsWithDelta($manualDMinus[$altKode], $hasil['d_minus'][$altKode], 1e-9);
            $this->assertEqualsWithDelta($manualV[$altKode], $hasil['v'][$altKode], 1e-9);

            foreach (['C1', 'C2', 'C3', 'C4'] as $kritKode) {
                $this->assertEqualsWithDelta($manualR[$altKode][$kritKode], $hasil['matriks_r'][$altKode][$kritKode], 1e-9);
                $this->assertEqualsWithDelta($manualY[$altKode][$kritKode], $hasil['matriks_y'][$altKode][$kritKode], 1e-9);
            }
        }

        $urutanKode = array_column($hasil['urutan_prioritas'], 'kode');
        $this->assertSame(['A2', 'A1', 'A4', 'A3'], $urutanKode);
        $this->assertTrue($hasil['urutan_prioritas'][0]['muat_anggaran']);  // 3.5jt <= 12jt
        $this->assertTrue($hasil['urutan_prioritas'][1]['muat_anggaran']);  // 8.0jt <= 12jt
        $this->assertFalse($hasil['urutan_prioritas'][2]['muat_anggaran']); // 13.0jt > 12jt
        $this->assertFalse($hasil['urutan_prioritas'][3]['muat_anggaran']); // 19.0jt > 12jt
    }
}
