<?php

namespace Tests\Unit;

use App\Domain\Decision\DecisionMatrixValidator;
use PHPUnit\Framework\TestCase;

class ValidasiDataUjiTest extends TestCase
{
    private function loadFixture(): array
    {
        $path = dirname(__DIR__) . '/Fixtures/workbook_v3_expected.json';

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

    public function test_validasi_kelengkapan_sesi_memuat_9_pemeriksaan_dan_memverifikasi_bobot_ternormalisasi_serta_nilai_v(): void
    {
        $validator = new DecisionMatrixValidator();

        $alternatif = [
            ['kode' => 'A1', 'khusus_admin' => false],
            ['kode' => 'A2', 'khusus_admin' => true],
        ];
        $kriteria = [
            ['kode' => 'C1', 'atribut' => 'benefit', 'tipe_input' => 'skor', 'aturan_khusus' => null, 'bobot' => 40],
            ['kode' => 'C3', 'atribut' => 'benefit', 'tipe_input' => 'skor', 'aturan_khusus' => 'c3_admin_satu', 'bobot' => 30],
            ['kode' => 'C4', 'atribut' => 'cost', 'tipe_input' => 'biaya_otomatis', 'aturan_khusus' => null, 'bobot' => 30],
        ];
        $matriksX = [
            'A1' => ['C1' => 5, 'C3' => 4, 'C4' => 3000000],
            'A2' => ['C1' => 3, 'C3' => 1, 'C4' => 5000000],
        ];
        $ringkasanEstimasi = [
            'A1' => ['lengkap' => true],
            'A2' => ['lengkap' => true],
        ];
        $skenario = [
            ['bobot_map' => ['C1' => 40, 'C3' => 30, 'C4' => 30]],
        ];

        $resValid = $validator->validasiKelengkapanSesi(
            $alternatif,
            $kriteria,
            $matriksX,
            $ringkasanEstimasi,
            $skenario,
            ['valid' => true, 'v' => ['A1' => 0.85, 'A2' => 0.15]]
        );

        $this->assertCount(9, $resValid['items']);
        $this->assertSame('SEMUA OK', $resValid['status_keseluruhan']);
        $this->assertTrue($resValid['dapat_hitung']);
        $this->assertSame('Bobot ternormalisasi berjumlah 1', $resValid['items'][6]['pemeriksaan']);
        $this->assertSame('OK', $resValid['items'][6]['status']);
        $this->assertSame('Nilai V semua alternatif di antara 0 dan 1', $resValid['items'][7]['pemeriksaan']);
        $this->assertSame('OK', $resValid['items'][7]['status']);
        $this->assertSame(9, $resValid['items'][8]['no']);

        // Uji kegagalan #7 saat total bobot != 100
        $kriteriaBobotSalah = $kriteria;
        $kriteriaBobotSalah[0]['bobot'] = 10;
        $resBobotSalah = $validator->validasiKelengkapanSesi(
            $alternatif,
            $kriteriaBobotSalah,
            $matriksX,
            $ringkasanEstimasi,
            $skenario,
            null
        );
        $this->assertFalse($resBobotSalah['dapat_hitung']);
        $this->assertSame('PERIKSA', $resBobotSalah['items'][6]['status']);
        $this->assertSame('PERIKSA', $resBobotSalah['items'][7]['status']);

        // Uji kegagalan #8 saat nilai V di luar [0, 1]
        $resVSalah = $validator->validasiKelengkapanSesi(
            $alternatif,
            $kriteria,
            $matriksX,
            $ringkasanEstimasi,
            $skenario,
            ['valid' => true, 'v' => ['A1' => 1.05, 'A2' => -0.02]]
        );
        $this->assertFalse($resVSalah['dapat_hitung']);
        $this->assertSame('OK', $resVSalah['items'][6]['status']);
        $this->assertSame('PERIKSA', $resVSalah['items'][7]['status']);
        $this->assertSame('ADA YANG PERIKSA', $resVSalah['status_keseluruhan']);
    }
}
