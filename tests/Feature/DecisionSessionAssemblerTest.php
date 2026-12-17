<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\SesiKeputusan;
use App\Models\User;
use App\Services\DecisionSessionAssembler;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DecisionSessionAssemblerTest extends TestCase
{
    use RefreshDatabase;

    private function loadFixture(): array
    {
        $path = base_path('tests/Fixtures/workbook_v3_expected.json');

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_assembler_membangun_konteks_sesi_dan_hasil_topsis_sesuai_workbook(): void
    {
        $this->seed(DatabaseSeeder::class);
        $fixture = $this->loadFixture();
        $user = User::firstOrFail();

        $sesi = SesiKeputusan::aktifUntuk($user);
        $this->assertNotNull($sesi);

        $konteks = app(DecisionSessionAssembler::class)->bangunKonteksSesi($sesi);

        $this->assertSame('SEMUA OK', $konteks['validasi']['status_keseluruhan']);
        $this->assertTrue($konteks['validasi']['dapat_hitung']);
        $this->assertNotNull($konteks['hasil_topsis']);
        $this->assertTrue($konteks['hasil_topsis']['valid']);

        $expP1 = $fixture['urutan_prioritas']['baris'][0];
        $this->assertSame($expP1['kode'], $konteks['prioritas_utama']['kode']);
        $this->assertEqualsWithDelta($expP1['v'], $konteks['prioritas_utama']['v'], 1e-9);

        // Semua 6 langkah pada data seed lengkap berstatus selesai
        $this->assertCount(6, $konteks['steps']);
        foreach ($konteks['steps'] as $step) {
            $this->assertSame('selesai', $step['status']);
        }
    }

    public function test_alternatif_baru_tanpa_tugas_membuat_status_belum_lengkap_dan_memblokir_hasil(): void
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::firstOrFail();
        $sesi = SesiKeputusan::aktifUntuk($user);

        // Tambah alternatif A6 tanpa rincian tugas (sesuai penyesuaian Q3)
        Alternatif::create([
            'sesi_keputusan_id' => $sesi->id,
            'kode' => 'A6',
            'nama' => 'Fitur baru uji belum lengkap',
            'khusus_admin' => false,
            'urutan' => 6,
        ]);

        $konteks = app(DecisionSessionAssembler::class)->bangunKonteksSesi($sesi->fresh());

        $this->assertSame('ADA YANG PERIKSA', $konteks['validasi']['status_keseluruhan']);
        $this->assertFalse($konteks['validasi']['dapat_hitung']);
        $this->assertNull($konteks['hasil_topsis']);
        $this->assertNull($konteks['prioritas_utama']);

        $this->assertFalse($konteks['ringkasan_estimasi']['A6']['lengkap']);
        $this->assertSame('belum_lengkap', $konteks['steps'][3]['status']);
        $this->assertSame('belum_lengkap', $konteks['steps'][4]['status']);
    }
}
