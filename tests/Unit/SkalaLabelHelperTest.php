<?php

namespace Tests\Unit;

use App\Domain\Decision\SkalaLabelHelper;
use PHPUnit\Framework\TestCase;

class SkalaLabelHelperTest extends TestCase
{
    public function test_arah_label_opsi_2_konsisten_skor_tertinggi_paling_baik_di_benefit_dan_cost(): void
    {
        $presets = SkalaLabelHelper::presets();

        // Benefit: skor 5 paling baik, skor 1 paling buruk (tanpa kata "Tidak")
        $this->assertSame('benefit', $presets['manfaat']['atribut']);
        $this->assertSame('Sangat Bermanfaat', $presets['manfaat']['opsi'][5]['label']);
        $this->assertSame('Kurang Bermanfaat', $presets['manfaat']['opsi'][1]['label']);

        // Cost arah Opsi 2: skor 5 juga paling baik (murah/cepat/aman), skor 1 paling buruk (mahal/lama/berisiko)
        $this->assertSame('cost', $presets['biaya']['atribut']);
        $this->assertSame('Sangat Murah', $presets['biaya']['opsi'][5]['label']);
        $this->assertSame('Sangat Mahal', $presets['biaya']['opsi'][1]['label']);

        $this->assertSame('cost', $presets['waktu']['atribut']);
        $this->assertSame('Sangat Cepat', $presets['waktu']['opsi'][5]['label']);
        $this->assertSame('Sangat Lama', $presets['waktu']['opsi'][1]['label']);

        $this->assertSame('cost', $presets['risiko']['atribut']);
        $this->assertSame('Sangat Aman', $presets['risiko']['opsi'][5]['label']);
        $this->assertSame('Aman', $presets['risiko']['opsi'][4]['label']);
        $this->assertSame('Kurang Aman', $presets['risiko']['opsi'][3]['label']);
        $this->assertSame('Cukup Berisiko', $presets['risiko']['opsi'][2]['label']);
        $this->assertSame('Sangat Berisiko', $presets['risiko']['opsi'][1]['label']);
        $this->assertSame('Kurang Aman', $presets['risiko']['opsi_3'][2]['label']);
        $this->assertStringContainsString('transaksi', mb_strtolower($presets['risiko']['opsi'][1]['deskripsi']));

        // Tidak ada opsi terbawah memakai kata "Tidak"
        foreach ($presets as $presetKey => $preset) {
            $this->assertStringNotContainsStringIgnoringCase('tidak', $preset['opsi'][1]['label'], "Preset {$presetKey} opsi 5->1");
            $this->assertStringNotContainsStringIgnoringCase('tidak', $preset['opsi_3'][1]['label'], "Preset {$presetKey} opsi 3->1");
        }
    }

    public function test_opsi_untuk_kriteria_mendukung_tiga_dan_lima_opsi_serta_pengaturan_rentang_sesi(): void
    {
        $pedoman5 = SkalaLabelHelper::bangunPedomanDariInput('cost', 'biaya', [], 5);
        $opsi5 = SkalaLabelHelper::opsiUntukKriteria('cost', $pedoman5, 5);
        $this->assertSame([5, 4, 3, 2, 1], array_keys($opsi5));
        $this->assertTrue(SkalaLabelHelper::punyaRentangNumerik($opsi5));
        $this->assertSame('Sangat Murah', $opsi5[5]['label']);
        $this->assertSame('<= Rp 2.000.000', $opsi5[5]['rentang_teks']);

        $pedoman3 = SkalaLabelHelper::bangunPedomanDariInput('cost', 'waktu', [], 3);
        $opsi3 = SkalaLabelHelper::opsiUntukKriteria('cost', $pedoman3, 3);
        $this->assertSame([3, 2, 1], array_keys($opsi3));
        $this->assertSame('Cepat', $opsi3[3]['label']);
        $this->assertSame('<= 2 minggu', $opsi3[3]['rentang_teks']);

        // Ubah pengaturan rentang per sesi dan pastikan rentang berubah dinamis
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
        $this->assertSame('<= Rp 5.000.000', $opsi5Custom[5]['rentang_teks']);
        $this->assertSame('> Rp 20.000.000', $opsi5Custom[1]['rentang_teks']);

        $opsi3Custom = SkalaLabelHelper::opsiUntukKriteria('cost', $pedoman3, 3, $customRentang);
        $this->assertSame('<= 3 minggu', $opsi3Custom[3]['rentang_teks']);
        $this->assertSame('> 6 minggu', $opsi3Custom[1]['rentang_teks']);
    }
}
