<?php

namespace Tests\Unit;

use App\Domain\Decision\RankReversalAnalyzer;
use App\Domain\Decision\SawComparator;
use App\Domain\Decision\SensitivityAnalyzer;
use App\Domain\Decision\TopsisEngine;
use App\Models\User;
use App\Services\ProvisionSimulasiSession;
use App\Services\SpkSessionAssembler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContohIraTopsisTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, mixed> */
    private array $fixture;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fixture = json_decode(
            file_get_contents(__DIR__ . '/../Fixtures/contoh_ira_5kriteria_expected.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    public function test_topsis_engine_contoh_ira_lima_kriteria_sesuai_hitung_manual(): void
    {
        $engine = new TopsisEngine();
        $hasil = $engine->hitung(
            $this->fixture['alternatif'],
            $this->fixture['kriteria'],
            $this->fixture['matriks_x'],
            0.0
        );

        $this->assertTrue($hasil['valid']);

        $expected = $this->fixture['topsis'];

        foreach ($expected['divisor'] as $k => $div) {
            $this->assertEqualsWithDelta($div, $hasil['divisor'][$k], 1e-9);
            $this->assertEqualsWithDelta($expected['a_plus'][$k], $hasil['a_plus'][$k], 1e-9);
            $this->assertEqualsWithDelta($expected['a_minus'][$k], $hasil['a_minus'][$k], 1e-9);
        }

        foreach ($expected['v'] as $altKode => $vVal) {
            $this->assertEqualsWithDelta($expected['d_plus'][$altKode], $hasil['d_plus'][$altKode], 1e-9);
            $this->assertEqualsWithDelta($expected['d_minus'][$altKode], $hasil['d_minus'][$altKode], 1e-9);
            $this->assertEqualsWithDelta($vVal, $hasil['v'][$altKode], 1e-9);
            $this->assertSame($expected['peringkat'][$altKode], $hasil['peringkat'][$altKode]);
        }

        $urutan = array_column($hasil['urutan_prioritas'], 'kode');
        $this->assertSame(['A1', 'A2', 'A3', 'A5', 'A4'], $urutan);
    }

    public function test_assembler_contoh_ira_memakai_arah_cost_sungguhan_dan_cocok_persis_dengan_fixture(): void
    {
        $user = User::create([
            'nama' => 'Penguji Opsi 1',
            'username' => 'penguji_opsi1',
            'password' => bcrypt('Sandi1234'),
            'jabatan' => 'Pengguna',
        ]);

        $sesi = app(ProvisionSimulasiSession::class)->buatContohIra($user);
        $konteks = app(SpkSessionAssembler::class)->bangunKonteks($sesi);

        $this->assertFalse($konteks['is_format_lama']);
        $this->assertFalse($konteks['is_format_lama_opsi2']);
        $this->assertTrue($konteks['validasi']['dapat_hitung']);

        $atributHitung = array_column($konteks['kriteria_hitung'], 'atribut');
        $this->assertSame(['benefit', 'benefit', 'cost', 'cost', 'cost'], $atributHitung);

        $hasil = $konteks['hasil_topsis'];
        $expected = $this->fixture['topsis'];

        foreach ($expected['v'] as $altKode => $vVal) {
            $this->assertEqualsWithDelta($vVal, $hasil['v'][$altKode], 1e-9);
            $this->assertEqualsWithDelta($expected['d_plus'][$altKode], $hasil['d_plus'][$altKode], 1e-9);
            $this->assertEqualsWithDelta($expected['d_minus'][$altKode], $hasil['d_minus'][$altKode], 1e-9);
        }

        $this->assertSame(['A1', 'A2', 'A3', 'A5', 'A4'], array_column($hasil['urutan_prioritas'], 'kode'));

        // Verifikasi seluruh label Opsi 1 tersimpan di contoh Ira hasil seeder
        $kritBiaya = collect($konteks['kriteria'])->firstWhere('kode', 'C3');
        $this->assertSame('Sangat Mahal', $kritBiaya['opsi_skala'][5]['label']);
        $this->assertSame('Sangat Murah', $kritBiaya['opsi_skala'][1]['label']);

        $kritWaktu = collect($konteks['kriteria'])->firstWhere('kode', 'C4');
        $this->assertSame('Sangat Lama', $kritWaktu['opsi_skala'][5]['label']);
        $this->assertSame('Sangat Cepat', $kritWaktu['opsi_skala'][1]['label']);

        $kritRisiko = collect($konteks['kriteria'])->firstWhere('kode', 'C5');
        $this->assertNotNull($kritRisiko);
        $this->assertSame('Sangat Berisiko', $kritRisiko['opsi_skala'][5]['label']);
        $this->assertSame('Cukup Berisiko', $kritRisiko['opsi_skala'][4]['label']);
        $this->assertSame('Kurang Aman', $kritRisiko['opsi_skala'][3]['label']);
        $this->assertSame('Aman', $kritRisiko['opsi_skala'][2]['label']);
        $this->assertSame('Sangat Aman', $kritRisiko['opsi_skala'][1]['label']);
    }

    public function test_oat_rank_reversal_dan_saw_contoh_ira_lima_kriteria(): void
    {
        $engine = new TopsisEngine();
        $hasil = $engine->hitung(
            $this->fixture['alternatif'],
            $this->fixture['kriteria'],
            $this->fixture['matriks_x'],
            0.0
        );

        // OAT 30 uji (5 kriteria x 6 delta)
        $oat = (new SensitivityAnalyzer())->analisisOat($hasil);
        $expectedOat = $this->fixture['oat'];
        $this->assertSame($expectedOat['ringkasan']['jumlah_uji'], $oat['ringkasan']['jumlah_uji']);
        $this->assertSame($expectedOat['ringkasan']['uji_peringkat_1_berubah'], $oat['ringkasan']['uji_peringkat_1_berubah']);
        $this->assertSame($expectedOat['ringkasan']['uji_urutan_berubah'], $oat['ringkasan']['uji_urutan_berubah']);

        foreach ($expectedOat['baris'] as $idx => $expRow) {
            $actual = $oat['baris'][$idx];
            $this->assertSame($expRow['kriteria'], $actual['kriteria']);
            $this->assertEqualsWithDelta($expRow['delta'], $actual['delta'], 1e-9);
            $this->assertSame($expRow['peringkat_1'], $actual['peringkat_1']);
            foreach ($expRow['v'] as $altKode => $vVal) {
                $this->assertEqualsWithDelta($vVal, $actual['v'][$altKode], 1e-9);
            }
        }

        // Rank Reversal 5 blok
        $rr = (new RankReversalAnalyzer($engine))->analisis(
            $this->fixture['alternatif'],
            $this->fixture['kriteria'],
            $this->fixture['matriks_x'],
            $hasil
        );
        $this->assertTrue($rr['tersedia']);
        foreach ($this->fixture['rank_reversal'] as $idx => $expBlok) {
            $this->assertSame($expBlok['alternatif_dihapus'], $rr['ringkasan'][$idx]['alternatif_dihapus']);
            $this->assertSame($expBlok['status'], $rr['ringkasan'][$idx]['status']);
            foreach ($expBlok['v'] as $altKode => $vVal) {
                $this->assertEqualsWithDelta($vVal, $rr['blok'][$idx]['v'][$altKode], 1e-9);
            }
        }

        // SAW Comparator
        $saw = (new SawComparator())->bandingkan($hasil);
        foreach ($this->fixture['saw']['v_saw'] as $altKode => $vVal) {
            $this->assertEqualsWithDelta($vVal, $saw['v_saw'][$altKode], 1e-9);
            $this->assertSame($this->fixture['saw']['peringkat_saw'][$altKode], $saw['peringkat_saw'][$altKode]);
        }
        $this->assertSame($this->fixture['saw']['jumlah_berbeda'], $saw['jumlah_berbeda']);
    }
}
