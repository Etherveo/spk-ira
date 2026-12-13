<?php

namespace Tests\Unit;

use App\Domain\Decision\DecisionMatrixValidator;
use PHPUnit\Framework\TestCase;

class ValidasiDataUjiTest extends TestCase
{
    private function loadFixture(): array
    {
        $path = dirname(__DIR__) . '/Fixtures/workbook_v2_expected.json';

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_semua_24_kasus_data_uji_validasi_sesuai_workbook(): void
    {
        $fixture = $this->loadFixture();
        $validator = new DecisionMatrixValidator();
        $uji = $fixture['data_uji_validasi'];

        $totalKasus = 0;

        // A. Uji bobot kriteria (W0-W5: 6 kasus)
        foreach ($uji['bobot'] as $kasus) {
            $totalKasus++;
            $res = $validator->validasiBobot(array_values($kasus['bobot']), 6);
            $this->assertSame(
                $kasus['hasil_diharapkan'],
                $res['status'],
                "Gagal pada kasus bobot {$kasus['kasus']} ({$kasus['masalah']}): {$res['pesan']}"
            );
        }

        // B. Uji nilai penilaian (N0-N13: 14 kasus)
        foreach ($uji['nilai'] as $kasus) {
            $totalKasus++;
            $res = $validator->validasiNilai($kasus['nilai_input'], $kasus['jenis']);
            $this->assertSame(
                $kasus['hasil_diharapkan'],
                $res['status'],
                "Gagal pada kasus nilai {$kasus['kasus']} ({$kasus['masalah']}): {$res['pesan']}"
            );
        }

        // C. Uji khusus TOPSIS satu kolom (T0-T3: 4 kasus, termasuk PERHATIAN)
        foreach ($uji['topsis'] as $kasus) {
            $totalKasus++;
            $res = $validator->validasiKolomTopsis($kasus['nilai_kolom'], 5);
            $this->assertSame(
                $kasus['hasil_diharapkan'],
                $res['status'],
                "Gagal pada kasus TOPSIS {$kasus['kasus']} ({$kasus['masalah']}): {$res['pesan']}"
            );
        }

        $this->assertSame(24, $totalKasus);
    }
}
