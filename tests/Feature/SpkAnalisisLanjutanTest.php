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
            'spk.seed.username' => 'direktur',
            'spk.seed.password' => 'SandiDirektur123!',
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

    public function test_tab_analisis_di_hasil_dan_rute_analisis_menampilkan_oat_saw_dan_rank_reversal(): void
    {
        $sesi = app(ProvisionSimulasiSession::class)->buatContohIra($this->user);

        // Tab Analisis di dalam halaman Hasil
        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/hasil?tab=analisis")
            ->assertOk()
            ->assertSee('1. Uji Perubahan Bobot (Sensitivitas OAT)')
            ->assertSee('2. Pembanding Metode Lain (SAW)')
            ->assertSee('3. Uji Rank Reversal (Hapus Satu Alternatif)')
            ->assertSee('info-analisis-oat')
            ->assertSee('info-analisis-saw')
            ->assertSee('info-analisis-rr')
            ->assertSee('Analogi timbangan:')
            ->assertSee('skenario geseran bobot yang dihitung ulang otomatis dari bobot saat ini')
            ->assertSee('Lihat rincian')
            ->assertSee('30')
            ->assertSee('sama pada 3 dari 5 alternatif')
            ->assertSee('Tanpa Pengingat jadwal pengambilan');

        // Rute analisis langsung juga tetap merender tab Analisis dengan fokus aktif
        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/analisis/sensitivitas")
            ->assertOk()
            ->assertSee('Fokus Aktif')
            ->assertSee('1. Uji Perubahan Bobot (Sensitivitas OAT)');

        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/analisis/rank-reversal")
            ->assertOk()
            ->assertSee('Tanpa Notifikasi stok menipis untuk admin')
            ->assertSee('Tanpa Harga grosir (rim dan karton)')
            ->assertSee('Tanpa Laporan penjualan otomatis')
            ->assertSee('Tanpa Rating dan ulasan produk');

        $this->actingAs($this->user)
            ->get("/sesi/{$sesi->id}/analisis/banding-saw")
            ->assertOk()
            ->assertSee('2. Pembanding Metode Lain (SAW)')
            ->assertSee('Peringkat SAW dan TOPSIS');
    }

    public function test_halaman_analisis_sesi_belum_lengkap_menampilkan_peringatan_tanpa_error(): void
    {
        $sesiKosong = app(ProvisionSimulasiSession::class)->buatSesiKosong($this->user, 'Sesi Draft');

        foreach (['sensitivitas', 'rank-reversal', 'banding-saw'] as $endpoint) {
            $this->actingAs($this->user)
                ->get("/sesi/{$sesiKosong->id}/analisis/{$endpoint}")
                ->assertOk()
                ->assertSee('Hasil TOPSIS Belum Dapat Dihitung');
        }
    }
}
