<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\SkenarioBobot;
use App\Models\User;
use App\Support\FormatIndonesia;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Tahap6AnalisisLanjutanTest extends TestCase
{
    use RefreshDatabase;

    private function loginDirektur(): User
    {
        $this->seed(DatabaseSeeder::class);
        $user = User::firstOrFail();
        $this->actingAs($user);

        return $user;
    }

    private function loadFixture(): array
    {
        $path = base_path('tests/Fixtures/workbook_v3_expected.json');

        return json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_semua_rute_analisis_tahap_6_memerlukan_autentikasi(): void
    {
        $this->seed(DatabaseSeeder::class);
        $sk = SkenarioBobot::firstOrFail();

        $this->get('/analisis')->assertRedirect('/login');
        $this->get('/analisis/sensitivitas')->assertRedirect('/login');
        $this->post('/analisis/skenario', [])->assertRedirect('/login');
        $this->delete("/analisis/skenario/{$sk->id}")->assertRedirect('/login');
        $this->get('/analisis/rank-reversal')->assertRedirect('/login');
        $this->get('/analisis/banding-saw')->assertRedirect('/login');
    }

    public function test_halaman_sensitivitas_menampilkan_7_skenario_dan_36_baris_oat_sesuai_fixture(): void
    {
        $this->loginDirektur();
        $fixture = $this->loadFixture();

        $resp = $this->get('/analisis/sensitivitas');
        $resp->assertOk();

        // Verifikasi seluruh 7 skenario (Dasar + SK1-SK3 + S1-S3) dari fixture
        foreach ($fixture['sensitivitas']['skenario'] as $skExp) {
            $resp->assertSee($skExp['kode']);
            $resp->assertSee($skExp['peringkat_1']);
            foreach ($skExp['v'] as $vVal) {
                $resp->assertSee(FormatIndonesia::desimal($vVal, 4));
            }
        }

        // Verifikasi ringkasan v3 (0 peringkat 1 berubah, 17 urutan berubah dari 36) dan seluruh 36 baris OAT
        $oatExp = $fixture['sensitivitas']['oat'];
        $this->assertSame(0, $oatExp['ringkasan']['uji_peringkat_1_berubah']);
        $this->assertSame(17, $oatExp['ringkasan']['uji_urutan_berubah']);
        $this->assertSame(36, $oatExp['ringkasan']['jumlah_uji']);
        $resp->assertSee((string) $oatExp['ringkasan']['jumlah_uji']);
        $resp->assertSee((string) $oatExp['ringkasan']['uji_peringkat_1_berubah']);
        $resp->assertSee((string) $oatExp['ringkasan']['uji_urutan_berubah']);
        $this->assertCount(36, $oatExp['baris']);

        foreach ($oatExp['baris'] as $row) {
            foreach ($row['v'] as $vVal) {
                $resp->assertSee(FormatIndonesia::desimal($vVal, 4));
            }
        }
    }

    public function test_crud_skenario_kustom_dan_proteksi_skenario_bawaan(): void
    {
        $this->loginDirektur();

        // Total != 100 ditolak
        $this->post('/analisis/skenario', [
            'kode' => 'SK_GAGAL',
            'nama' => 'Bobot Salah',
            'bobot' => ['C1' => 10, 'C2' => 10, 'C3' => 10, 'C4' => 10, 'C5' => 10, 'C6' => 10],
        ])->assertSessionHasErrors('bobot');

        // Tambah skenario kustom valid (total = 100)
        $this->post('/analisis/skenario', [
            'kode' => 'sk_hemat',
            'nama' => 'Fokus Biaya Hemat',
            'deskripsi' => 'Uji skenario fokus C4.',
            'bobot' => ['C1' => 10, 'C2' => 10, 'C3' => 10, 'C4' => 50, 'C5' => 10, 'C6' => 10],
        ])->assertRedirect('/analisis/sensitivitas')->assertSessionHas('status');

        $custom = SkenarioBobot::where('kode', 'SK_HEMAT')->firstOrFail();
        $this->assertFalse($custom->is_bawaan);

        $this->get('/analisis/sensitivitas')
            ->assertOk()
            ->assertSee('SK_HEMAT')
            ->assertSee('Uji skenario fokus C4.');

        // Hapus skenario bawaan ditolak dengan warning
        $bawaan = SkenarioBobot::where('kode', 'SK1')->firstOrFail();
        $this->delete("/analisis/skenario/{$bawaan->id}")
            ->assertRedirect('/analisis/sensitivitas')
            ->assertSessionHas('warning');
        $this->assertNotNull($bawaan->fresh());

        // Hapus skenario kustom berhasil
        $this->delete("/analisis/skenario/{$custom->id}")
            ->assertRedirect('/analisis/sensitivitas')
            ->assertSessionHas('status');
        $this->assertNull(SkenarioBobot::find($custom->id));
    }

    public function test_halaman_rank_reversal_menampilkan_5_blok_sesuai_fixture_dan_batas_minimal_3_alternatif(): void
    {
        $this->loginDirektur();
        $fixture = $this->loadFixture();

        $resp = $this->get('/analisis/rank-reversal');
        $resp->assertOk()
            ->assertSee('perilaku matematis TOPSIS yang wajar, bukan bug')
            ->assertSee('4 dari 5 uji urutan relatif tetap')
            ->assertSee('Berubah pada: Tanpa A1');

        $rrExp = $fixture['rank_reversal'];
        $this->assertCount(5, $rrExp['blok']);
        $berubahList = collect($rrExp['ringkasan'])
            ->where('status', 'Berubah')
            ->pluck('alternatif_dihapus')
            ->values()
            ->all();
        $this->assertSame(['A1'], $berubahList);

        foreach ($rrExp['ringkasan'] as $ring) {
            $resp->assertSee("Tanpa {$ring['alternatif_dihapus']}");
            $resp->assertSee($ring['status']);
        }

        foreach ($rrExp['blok'] as $blok) {
            foreach ($blok['v'] as $vVal) {
                $resp->assertSee(FormatIndonesia::desimal($vVal, 4));
            }
        }

        // Kurangi hingga tersisa 2 alternatif -> muncul pesan minimal 3 alternatif
        Alternatif::whereIn('kode', ['A3', 'A4', 'A5'])->delete();

        $this->get('/analisis/rank-reversal')
            ->assertOk()
            ->assertSee('Uji rank reversal membutuhkan minimal 3 alternatif.');
    }

    public function test_halaman_banding_saw_menampilkan_skor_dan_peringkat_sesuai_fixture(): void
    {
        $this->loginDirektur();
        $fixture = $this->loadFixture();

        $resp = $this->get('/analisis/banding-saw');
        $resp->assertOk()
            ->assertSee('3 dari 5 alternatif peringkat sama')
            ->assertSee('Berbeda peringkat pada: A2, A3 (2 alternatif bertukar urutan)');

        $sawExp = $fixture['banding_saw'];
        $kodeBerbedaExp = collect($sawExp['perbandingan'])
            ->where('selisih_peringkat', '!=', 0)
            ->pluck('kode')
            ->values()
            ->all();
        $this->assertSame(['A2', 'A3'], $kodeBerbedaExp);
        foreach ($sawExp['perbandingan'] as $row) {
            $resp->assertSee($row['kode']);
            $resp->assertSee(FormatIndonesia::desimal($row['v_saw'], 4));
            $resp->assertSee("#{$row['peringkat_saw']}");
            $resp->assertSee(FormatIndonesia::desimal($row['v_topsis'], 4));
            $resp->assertSee("#{$row['peringkat_topsis']}");
            $resp->assertSee($row['keterangan']);
        }

        foreach ($sawExp['normalisasi'] as $kritMap) {
            foreach ($kritMap as $normVal) {
                $resp->assertSee(FormatIndonesia::desimal($normVal, 4));
            }
        }
    }

    public function test_halaman_analisis_menampilkan_pesan_blokir_saat_data_belum_valid(): void
    {
        $this->loginDirektur();
        Kriteria::where('kode', 'C1')->update(['bobot' => 10]);

        $this->get('/analisis/sensitivitas')
            ->assertOk()
            ->assertSee('Analisis Sensitivitas Belum Dapat Dijalankan')
            ->assertSee('Buka Validasi Data');

        $this->get('/analisis/rank-reversal')
            ->assertOk()
            ->assertSee('Uji Rank Reversal Belum Dapat Dijalankan')
            ->assertSee('Buka Validasi Data');

        $this->get('/analisis/banding-saw')
            ->assertOk()
            ->assertSee('Pembandingan SAW Belum Dapat Dijalankan')
            ->assertSee('Buka Validasi Data');
    }
}
