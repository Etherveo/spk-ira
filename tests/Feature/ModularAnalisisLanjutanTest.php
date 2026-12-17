<?php

namespace Tests\Feature;

use App\Models\SesiKeputusan;
use App\Models\SkenarioBobot;
use App\Models\User;
use App\Services\ProvisionSimulasiSession;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModularAnalisisLanjutanTest extends TestCase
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
            'nama' => 'Penguji Analisis Modular',
            'username' => 'penguji_analis',
            'password' => bcrypt('Sandi1234'),
            'jabatan' => 'Pengguna',
        ]);
    }

    public function test_ketiga_halaman_analisis_lanjutan_modular_dan_skenario_kustom_berjalan_normal(): void
    {
        $sesi = app(ProvisionSimulasiSession::class)->buatSesiModularContoh($this->user);

        // 1. Sensitivitas + tambah/hapus skenario bobot kustom
        $this->actingAs($this->user)
            ->get("/modular/{$sesi->id}/analisis/sensitivitas")
            ->assertOk()
            ->assertSee('Ringkasan Uji Ubah Satu Bobot (OAT)')
            ->assertSee('24')
            ->assertSee('A2');

        // Tolak jika total bobot skenario bukan 100
        $this->actingAs($this->user)
            ->from("/modular/{$sesi->id}/analisis/sensitivitas")
            ->post("/modular/{$sesi->id}/analisis/skenario", [
                'kode' => 'SK_SALAH',
                'nama' => 'Skenario Tidak 100',
                'bobot' => ['C1' => 10, 'C2' => 10, 'C3' => 10, 'C4' => 10],
            ])
            ->assertSessionHasErrors(['bobot']);

        // Tambah skenario bobot kustom valid (total = 100)
        $this->actingAs($this->user)
            ->post("/modular/{$sesi->id}/analisis/skenario", [
                'kode' => 'SK_HEMAT',
                'nama' => 'Prioritas Biaya Rendah',
                'deskripsi' => 'Mengutamakan biaya pengembangan paling murah.',
                'bobot' => ['C1' => 15, 'C2' => 15, 'C3' => 50, 'C4' => 20],
            ])
            ->assertRedirect("/modular/{$sesi->id}/analisis/sensitivitas")
            ->assertSessionHas('status');

        $skenario = SkenarioBobot::where('sesi_keputusan_id', $sesi->id)
            ->where('kode', 'SK_HEMAT')
            ->firstOrFail();

        $this->actingAs($this->user)
            ->get("/modular/{$sesi->id}/analisis/sensitivitas")
            ->assertOk()
            ->assertSee('SK_HEMAT')
            ->assertSee('Prioritas Biaya Rendah');

        // Hapus skenario kustom
        $this->actingAs($this->user)
            ->delete("/modular/{$sesi->id}/analisis/skenario/{$skenario->id}")
            ->assertRedirect("/modular/{$sesi->id}/analisis/sensitivitas");
        $this->assertNull($skenario->fresh());

        // 2. Uji Rank Reversal
        $this->actingAs($this->user)
            ->get("/modular/{$sesi->id}/analisis/rank-reversal")
            ->assertOk()
            ->assertSee('Tanpa A1 (Kasir Barcode Cepat)')
            ->assertSee('Tanpa A2 (Rekap Stok Harian Otomatis)')
            ->assertSee('Tanpa A3 (Program Poin Pelanggan)')
            ->assertSee('Tanpa A4 (Katalog Harga Grosir Bertingkat)');

        // 3. Pembandingan SAW
        $this->actingAs($this->user)
            ->get("/modular/{$sesi->id}/analisis/banding-saw")
            ->assertOk()
            ->assertSee('Tabel Perbandingan Skor &amp; Peringkat SAW vs TOPSIS', false)
            ->assertSee('Peringkat SAW dan TOPSIS');
    }

    public function test_halaman_analisis_sesi_modular_belum_lengkap_tidak_error(): void
    {
        $sesiKosong = app(ProvisionSimulasiSession::class)->buatSesiModularKosong($this->user, 'Sesi Draft Kosong');

        $this->actingAs($this->user)
            ->get("/modular/{$sesiKosong->id}/analisis/sensitivitas")
            ->assertOk()
            ->assertSee('Analisis Lanjutan Belum Tersedia');

        $this->actingAs($this->user)
            ->get("/modular/{$sesiKosong->id}/analisis/rank-reversal")
            ->assertOk()
            ->assertSee('Analisis Belum Tersedia');

        $this->actingAs($this->user)
            ->get("/modular/{$sesiKosong->id}/analisis/banding-saw")
            ->assertOk()
            ->assertSee('Pembanding SAW Belum Tersedia');

        // Pastikan sesi studi kasus tidak bisa dibuka lewat rute analisis modular
        $sesiStudi = app(ProvisionSimulasiSession::class)->buatUntukUser($this->user);
        $this->assertSame(SesiKeputusan::MODE_STUDI_KASUS, $sesiStudi->mode);
        $this->actingAs($this->user)
            ->get("/modular/{$sesiStudi->id}/analisis/sensitivitas")
            ->assertNotFound();
    }
}
