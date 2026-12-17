<?php

namespace Tests\Unit;

use App\Domain\Decision\SkalaLabelHelper;
use PHPUnit\Framework\TestCase;

class SkalaLabelHelperTest extends TestCase
{
    public function test_arah_label_benefit_dan_cost_tegas_berkebalikan(): void
    {
        $presets = SkalaLabelHelper::presets();

        // Benefit: skor 5 paling baik, skor 1 paling buruk
        $this->assertSame('benefit', $presets['manfaat']['atribut']);
        $this->assertSame('Sangat Bermanfaat', $presets['manfaat']['opsi'][5]['label']);
        $this->assertSame('Tidak Bermanfaat', $presets['manfaat']['opsi'][1]['label']);

        // Cost: skor 5 paling buruk, skor 1 paling baik
        $this->assertSame('cost', $presets['biaya']['atribut']);
        $this->assertSame('Sangat Mahal', $presets['biaya']['opsi'][5]['label']);
        $this->assertSame('Sangat Murah', $presets['biaya']['opsi'][1]['label']);

        $this->assertSame('cost', $presets['waktu']['atribut']);
        $this->assertSame('Sangat Lama', $presets['waktu']['opsi'][5]['label']);
        $this->assertSame('Sangat Cepat', $presets['waktu']['opsi'][1]['label']);

        $this->assertSame('cost', $presets['risiko']['atribut']);
        $this->assertSame('Sangat Berisiko', $presets['risiko']['opsi'][5]['label']);
        $this->assertSame('Sangat Aman', $presets['risiko']['opsi'][1]['label']);
    }

    public function test_pemetaan_deterministik_basis_angka_biaya_dan_waktu(): void
    {
        $presets = SkalaLabelHelper::presets();
        $opsiBiaya = $presets['biaya']['opsi'];
        $opsiWaktu = $presets['waktu']['opsi'];

        // Uji batas rentang Biaya (Rupiah)
        $this->assertSame(1, SkalaLabelHelper::sarankanSkorDariBasisAngka($opsiBiaya, 2000000));
        $this->assertSame(2, SkalaLabelHelper::sarankanSkorDariBasisAngka($opsiBiaya, 2000001));
        $this->assertSame(2, SkalaLabelHelper::sarankanSkorDariBasisAngka($opsiBiaya, 3300000)); // A1 lama
        $this->assertSame(2, SkalaLabelHelper::sarankanSkorDariBasisAngka($opsiBiaya, 3500000)); // A2 lama
        $this->assertSame(3, SkalaLabelHelper::sarankanSkorDariBasisAngka($opsiBiaya, 5000000)); // A5 lama
        $this->assertSame(3, SkalaLabelHelper::sarankanSkorDariBasisAngka($opsiBiaya, 6000000)); // A3 lama
        $this->assertSame(4, SkalaLabelHelper::sarankanSkorDariBasisAngka($opsiBiaya, 7000000));
        $this->assertSame(5, SkalaLabelHelper::sarankanSkorDariBasisAngka($opsiBiaya, 8500000)); // A4 lama

        // Uji batas rentang Waktu (Minggu)
        $this->assertSame(1, SkalaLabelHelper::sarankanSkorDariBasisAngka($opsiWaktu, 1));
        $this->assertSame(2, SkalaLabelHelper::sarankanSkorDariBasisAngka($opsiWaktu, 2)); // A1 & A2 lama
        $this->assertSame(3, SkalaLabelHelper::sarankanSkorDariBasisAngka($opsiWaktu, 3)); // A3 & A5 lama
        $this->assertSame(4, SkalaLabelHelper::sarankanSkorDariBasisAngka($opsiWaktu, 4)); // A4 lama
        $this->assertSame(5, SkalaLabelHelper::sarankanSkorDariBasisAngka($opsiWaktu, 5));

        // Kriteria tanpa rentang numerik mengembalikan null
        $this->assertFalse(SkalaLabelHelper::punyaRentangNumerik($presets['manfaat']['opsi']));
        $this->assertNull(SkalaLabelHelper::sarankanSkorDariBasisAngka($presets['manfaat']['opsi'], 4));
    }

    public function test_opsi_untuk_kriteria_mengembalikan_urutan_lima_ke_satu(): void
    {
        $presets = SkalaLabelHelper::presets();
        $pedoman = SkalaLabelHelper::bangunPedomanDariInput('cost', 'biaya');
        $opsi = SkalaLabelHelper::opsiUntukKriteria('cost', $pedoman);

        $this->assertSame([5, 4, 3, 2, 1], array_keys($opsi));
        $this->assertTrue(SkalaLabelHelper::punyaRentangNumerik($opsi));
        $this->assertSame($presets['biaya']['opsi'][2]['label'], SkalaLabelHelper::labelUntukNilai($opsi, 2));
    }
}
