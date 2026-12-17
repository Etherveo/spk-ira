<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ProvisionSimulasiSession;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpkAnalisisLanjutanTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'spk.seed.direktur_username' => 'direktur',
            'spk.seed.direktur_password' => 'SandiDirektur123!',
            'spk.registration.max_users' => 10,
        ]);

        $this->seed(UserSeeder::class);

        $this->user = User::create([
            'nama' => 'Penguji Analisis',
            'username' => 'penguji_analisis',
            'password' => bcrypt('Sandi1234'),
            'jabatan' => 'Pengguna',
        ]);
    }

    public function test_ketiga_halaman_analisis_lanjutan_untuk_contoh_ira_5_kriteria(): void
    {
        $sesi = app(ProvisionSimulasiSession::class)->buatContohIra($this->user);

        // 1. Sensitivitas OAT otomatis (30 uji = 5 kriteria x 6 delta, tanpa form skenario bobot kustom)
        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/analisis/sensitivitas")
            ->assertOk()
            ->assertSee('Ringkasan Hasil Uji Otomatis (One-at-a-Time)')
            ->assertSee('30')
            ->assertDontSee('Tambah Skenario Bobot Kustom');

        // 2. Uji Rank Reversal 5 blok
        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/analisis/rank-reversal")
            ->assertOk()
            ->assertSee('Tanpa A1 (Pengingat jadwal pengambilan)')
            ->assertSee('Tanpa A2 (Notifikasi stok menipis untuk admin)')
            ->assertSee('Tanpa A3 (Harga grosir (rim dan karton))')
            ->assertSee('Tanpa A4 (Laporan penjualan otomatis)')
            ->assertSee('Tanpa A5 (Rating dan ulasan produk)');

        // 3. Pembanding SAW
        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/analisis/banding-saw")
            ->assertOk()
            ->assertSee('Tabel Perbandingan Skor &amp; Peringkat SAW vs TOPSIS', false)
            ->assertSee('Peringkat SAW dan TOPSIS');
    }

    public function test_halaman_analisis_sesi_belum_lengkap_menampilkan_peringatan_tanpa_error(): void
    {
        $sesiKosong = app(ProvisionSimulasiSession::class)->buatSesiKosong($this->user, 'Sesi Draft');

        $this->actingAs($this->user)
            ->get("/sesi/{$sesiKosong->id}/analisis/sensitivitas")
            ->assertOk()
            ->assertSee('Analisis Sensitivitas Belum Tersedia');

        $this->actingAs($this->user)
            ->get("/sesi/{$sesiKosong->id}/analisis/rank-reversal")
            ->assertOk()
            ->assertSee('Analisis Belum Tersedia');

        $this->actingAs($this->user)
            ->get("/sesi/{$sesiKosong->id}/analisis/banding-saw")
            ->assertOk()
            ->assertSee('Pembanding SAW Belum Tersedia');
    }
}
