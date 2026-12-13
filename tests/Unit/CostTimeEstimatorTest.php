<?php

namespace Tests\Unit;

use App\Domain\Decision\CostTimeEstimator;
use PHPUnit\Framework\TestCase;

class CostTimeEstimatorTest extends TestCase
{
    private function loadFixture(): array
    {
        $path = dirname(__DIR__) . '/Fixtures/workbook_v2_expected.json';

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_estimasi_biaya_dan_waktu_sesuai_workbook(): void
    {
        $fixture = $this->loadFixture();
        $estimator = new CostTimeEstimator();

        $param = $fixture['estimasi']['parameter'];
        $ref = $estimator->hitungReferensiUmp(
            $param['tarif_per_jam'],
            $param['ump_referensi'],
            $param['jam_kerja_per_bulan']
        );

        $this->assertEqualsWithDelta($param['tarif_setara_ump'], $ref['tarif_setara_ump'], 1e-9);
        $this->assertEqualsWithDelta($param['rasio_ump'], $ref['rasio_ump'], 1e-9);

        $tugasByAlt = [];
        foreach ($fixture['estimasi']['tugas'] as $t) {
            $tugasByAlt[$t['kode_alternatif']][] = $t['jam'];
        }

        foreach ($fixture['estimasi']['ringkasan'] as $exp) {
            $actual = $estimator->hitungUntukAlternatif(
                $tugasByAlt[$exp['kode']],
                $param['tarif_per_jam'],
                $param['kapasitas_tim_per_minggu'],
                $exp['biaya_non_sdm']
            );

            $this->assertTrue($actual['lengkap']);
            $this->assertEqualsWithDelta($exp['total_jam'], $actual['total_jam'], 1e-9);
            $this->assertEqualsWithDelta($exp['biaya_sdm'], $actual['biaya_sdm'], 1e-9);
            $this->assertEqualsWithDelta($exp['total_biaya_c4'], $actual['total_biaya'], 1e-9);
            $this->assertSame($exp['waktu_c5'], $actual['waktu_minggu']);
        }
    }

    public function test_roundup_batas_dan_alternatif_tanpa_tugas(): void
    {
        $estimator = new CostTimeEstimator();

        // Tepat habis dibagi kapasitas -> tidak naik
        $tepat = $estimator->hitungUntukAlternatif([20, 25], 50000, 45);
        $this->assertSame(1, $tepat['waktu_minggu']);
        $this->assertTrue($tepat['lengkap']);

        // Lebih 1 jam -> ROUNDUP ke 2 minggu
        $lebih = $estimator->hitungUntukAlternatif([20, 26], 50000, 45);
        $this->assertSame(2, $lebih['waktu_minggu']);

        // Alternatif baru tanpa tugas -> lengkap = false (sesuai Q3)
        $kosong = $estimator->hitungUntukAlternatif([], 50000, 45);
        $this->assertFalse($kosong['lengkap']);
        $this->assertSame(0, $kosong['waktu_minggu']);
        $this->assertEquals(0.0, $kosong['total_biaya']);
    }
}
