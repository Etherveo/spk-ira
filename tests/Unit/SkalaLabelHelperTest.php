<?php

namespace Tests\Unit;

use App\Domain\Decision\SkalaLabelHelper;
use PHPUnit\Framework\TestCase;

class SkalaLabelHelperTest extends TestCase
{
    public function test_arah_label_opsi_1_benefit_tertinggi_baik_cost_terendah_baik(): void
    {
        $presets = SkalaLabelHelper::presets();

        // Benefit: skor 5 paling baik, skor 1 paling buruk (tanpa kata "Tidak")
        $this->assertSame('benefit', $presets['manfaat']['atribut']);
        $this->assertSame('Sangat Bermanfaat', $presets['manfaat']['opsi'][5]['label']);
        $this->assertSame('Kurang Bermanfaat', $presets['manfaat']['opsi'][1]['label']);

        // Cost arah Opsi 1: skor 5 paling buruk (mahal/lama/berisiko/berat), skor 1 paling baik (murah/cepat/aman/ringan)
        $this->assertSame('cost', $presets['biaya']['atribut']);
        $this->assertSame('Sangat Mahal', $presets['biaya']['opsi'][5]['label']);
        $this->assertSame('Mahal', $presets['biaya']['opsi'][4]['label']);
        $this->assertSame('Cukup Mahal', $presets['biaya']['opsi'][3]['label']);
        $this->assertSame('Murah', $presets['biaya']['opsi'][2]['label']);
        $this->assertSame('Sangat Murah', $presets['biaya']['opsi'][1]['label']);
        $this->assertSame('Mahal', $presets['biaya']['opsi_3'][3]['label']);
        $this->assertSame('Cukup Mahal', $presets['biaya']['opsi_3'][2]['label']);
        $this->assertSame('Murah', $presets['biaya']['opsi_3'][1]['label']);

        $this->assertSame('cost', $presets['waktu']['atribut']);
        $this->assertSame('Sangat Lama', $presets['waktu']['opsi'][5]['label']);
        $this->assertSame('Lama', $presets['waktu']['opsi'][4]['label']);
        $this->assertSame('Cukup Lama', $presets['waktu']['opsi'][3]['label']);
        $this->assertSame('Cepat', $presets['waktu']['opsi'][2]['label']);
        $this->assertSame('Sangat Cepat', $presets['waktu']['opsi'][1]['label']);
        $this->assertSame('Lama', $presets['waktu']['opsi_3'][3]['label']);
        $this->assertSame('Cukup Lama', $presets['waktu']['opsi_3'][2]['label']);
        $this->assertSame('Cepat', $presets['waktu']['opsi_3'][1]['label']);

        $this->assertSame('cost', $presets['risiko']['atribut']);
        $this->assertSame('Sangat Berisiko', $presets['risiko']['opsi'][5]['label']);
        $this->assertSame('Cukup Berisiko', $presets['risiko']['opsi'][4]['label']);
        $this->assertSame('Kurang Aman', $presets['risiko']['opsi'][3]['label']);
        $this->assertSame('Aman', $presets['risiko']['opsi'][2]['label']);
        $this->assertSame('Sangat Aman', $presets['risiko']['opsi'][1]['label']);
        $this->assertSame('Sangat Berisiko', $presets['risiko']['opsi_3'][3]['label']);
        $this->assertSame('Kurang Aman', $presets['risiko']['opsi_3'][2]['label']);
        $this->assertSame('Aman', $presets['risiko']['opsi_3'][1]['label']);
        $this->assertStringContainsString('transaksi', mb_strtolower($presets['risiko']['opsi'][5]['deskripsi']));

        $this->assertSame('Sangat Berat', $presets['cost_umum']['opsi'][5]['label']);
        $this->assertSame('Sangat Ringan', $presets['cost_umum']['opsi'][1]['label']);
        $this->assertSame('Berat', $presets['cost_umum']['opsi_3'][3]['label']);
        $this->assertSame('Ringan', $presets['cost_umum']['opsi_3'][1]['label']);

        // Tidak ada opsi terbawah memakai kata "Tidak"
        foreach ($presets as $presetKey => $preset) {
            $this->assertStringNotContainsStringIgnoringCase('tidak', $preset['opsi'][1]['label'], "Preset {$presetKey} opsi 5->1");
            $this->assertStringNotContainsStringIgnoringCase('tidak', $preset['opsi_3'][1]['label'], "Preset {$presetKey} opsi 3->1");
        }
    }

    public function test_opsi_untuk_kriteria_mendukung_tiga_dan_lima_opsi_serta_rentang_terbalik_opsi_1(): void
    {
        $pedoman5 = SkalaLabelHelper::bangunPedomanDariInput('cost', 'biaya', [], 5);
        $this->assertSame('opsi_1', $pedoman5['_arah'] ?? null);

        $opsi5 = SkalaLabelHelper::opsiUntukKriteria('cost', $pedoman5, 5);
        $this->assertSame([5, 4, 3, 2, 1], array_keys($opsi5));
        $this->assertTrue(SkalaLabelHelper::punyaRentangNumerik($opsi5));
        $this->assertSame('Sangat Mahal', $opsi5[5]['label']);
        $this->assertSame('> Rp 8.000.000', $opsi5[5]['rentang_teks']);
        $this->assertSame('Sangat Murah', $opsi5[1]['label']);
        $this->assertSame('<= Rp 2.000.000', $opsi5[1]['rentang_teks']);

        $pedoman3 = SkalaLabelHelper::bangunPedomanDariInput('cost', 'waktu', [], 3);
        $opsi3 = SkalaLabelHelper::opsiUntukKriteria('cost', $pedoman3, 3);
        $this->assertSame([3, 2, 1], array_keys($opsi3));
        $this->assertSame('Lama', $opsi3[3]['label']);
        $this->assertSame('> 4 minggu', $opsi3[3]['rentang_teks']);
        $this->assertSame('Cepat', $opsi3[1]['label']);
        $this->assertSame('<= 2 minggu', $opsi3[1]['rentang_teks']);

        // Ubah pengaturan rentang per sesi dan pastikan rentang Opsi 1 bergeser dinamis
        $customRentang = [
            'biaya' => [
                'opsi_5' => [5000000, 10000000, 15000000, 20000000],
                'opsi_3' => [7000000, 14000000],
            ],
            'waktu' => [
                'opsi_5' => [2, 4, 6, 8],
                'opsi_3' => [3, 6],
            ],
        ];
        $opsi5Custom = SkalaLabelHelper::opsiUntukKriteria('cost', $pedoman5, 5, $customRentang);
        $this->assertSame('> Rp 20.000.000', $opsi5Custom[5]['rentang_teks']);
        $this->assertSame('<= Rp 5.000.000', $opsi5Custom[1]['rentang_teks']);

        $opsi3Custom = SkalaLabelHelper::opsiUntukKriteria('cost', $pedoman3, 3, $customRentang);
        $this->assertSame('> 6 minggu', $opsi3Custom[3]['rentang_teks']);
        $this->assertSame('<= 3 minggu', $opsi3Custom[1]['rentang_teks']);
    }
}
