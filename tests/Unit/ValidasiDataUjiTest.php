<?php

namespace Tests\Unit;

use App\Domain\Decision\DecisionMatrixValidator;
use App\Domain\Decision\SpkMatrixValidator;
use PHPUnit\Framework\TestCase;

class ValidasiDataUjiTest extends TestCase
{
    public function test_validasi_bobot_dan_kolom_topsis(): void
    {
        $validator = new DecisionMatrixValidator();

        $this->assertSame('VALID', $validator->validasiBobot([25, 30, 25, 10, 10], 5)['status']);
        $this->assertSame('DITOLAK', $validator->validasiBobot([30, 30, 20, 10, 5], 5)['status']);
        $this->assertSame('DITOLAK', $validator->validasiBobot([-10, 40, 30, 20, 20], 5)['status']);
        $this->assertSame('DITOLAK', $validator->validasiBobot([25, null, 25, 25, 25], 5)['status']);

        // Bobot 0 diperbolehkan dengan status VALID namun menyertakan pesan PERHATIAN
        $bobotDenganNol = $validator->validasiBobot([40, 30, 30, 0, 0], 5);
        $this->assertSame('VALID', $bobotDenganNol['status']);
        $this->assertNotEmpty($bobotDenganNol['peringatan']);

        // Kolom TOPSIS: nol semua ditolak, nilai seragam > 0 mendapat PERHATIAN
        $this->assertSame('DITOLAK', $validator->validasiKolomTopsis([0, 0, 0, 0, 0], 5)['status']);
        $this->assertSame('PERHATIAN', $validator->validasiKolomTopsis([3, 3, 3, 3, 3], 5)['status']);
        $this->assertSame('VALID', $validator->validasiKolomTopsis([4, 3, 5, 2, 1], 5)['status']);
    }

    public function test_spk_matrix_validator_menolak_skor_di_luar_1_sampai_5_dan_memberi_peringatan_kolom_seragam(): void
    {
        $spkValidator = new SpkMatrixValidator();

        $alternatif = [
            ['id' => 1, 'kode' => 'A1', 'nama' => 'Opsi 1', 'urutan' => 1],
            ['id' => 2, 'kode' => 'A2', 'nama' => 'Opsi 2', 'urutan' => 2],
        ];
        $kriteria = [
            ['id' => 1, 'kode' => 'C1', 'nama' => 'Manfaat', 'atribut' => 'benefit', 'bobot' => 60],
            ['id' => 2, 'kode' => 'C2', 'nama' => 'Biaya', 'atribut' => 'cost', 'bobot' => 40],
        ];

        // Desimal/negatif/kosong ditolak per sel karena wajib skor dropdown 1..5
        $cekSalah = $spkValidator->validasi($alternatif, $kriteria, [
            'A1' => ['C1' => 3.5, 'C2' => null],
            'A2' => ['C1' => 4, 'C2' => 6],
        ]);
        $this->assertFalse($cekSalah['dapat_hitung']);
        $this->assertArrayHasKey('A1', $cekSalah['cell_errors']);
        $this->assertArrayHasKey('C1', $cekSalah['cell_errors']['A1']);
        $this->assertArrayHasKey('C2', $cekSalah['cell_errors']['A1']);
        $this->assertArrayHasKey('C2', $cekSalah['cell_errors']['A2']);

        // Kolom C2 seragam (sama-sama 3) tetap dapat dihitung dengan status PERHATIAN
        $cekSeragam = $spkValidator->validasi($alternatif, $kriteria, [
            'A1' => ['C1' => 5, 'C2' => 3],
            'A2' => ['C1' => 2, 'C2' => 3],
        ]);
        $this->assertTrue($cekSeragam['dapat_hitung']);
        $this->assertSame('OK DENGAN PERHATIAN', $cekSeragam['status_keseluruhan']);
        $this->assertArrayHasKey('C2', $cekSeragam['column_warnings']);
    }
}
