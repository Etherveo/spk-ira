<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\EstimasiTugas;
use App\Models\Kriteria;
use App\Models\NilaiSkor;
use App\Models\SesiKeputusan;
use App\Models\SkenarioBobot;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class Tahap1FondasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_mengisi_data_simulasi_lengkap_sesuai_workbook(): void
    {
        $this->seed(DatabaseSeeder::class);

        // 1 akun pengambil keputusan (dari config/env)
        $this->assertEquals(1, User::count());
        $user = User::firstOrFail();
        $this->assertSame(config('spk.seed.username'), $user->username);

        // 1 sesi keputusan aktif berlabel simulasi milik direktur
        $sesi = SesiKeputusan::aktifUntuk($user);
        $this->assertNotNull($sesi);
        $this->assertSame($user->id, $sesi->user_id);
        $this->assertTrue($sesi->is_simulasi);
        $this->assertEquals(50000.0, $sesi->tarif_per_jam);
        $this->assertEquals(45.0, $sesi->kapasitas_tim_per_minggu);
        $this->assertEquals(15000000.0, $sesi->anggaran_ilustrasi);

        // 5 alternatif (A1-A5)
        $alternatif = Alternatif::orderBy('urutan')->get();
        $this->assertSame(['A1', 'A2', 'A3', 'A4', 'A5'], $alternatif->pluck('kode')->all());
        $this->assertTrue($alternatif->firstWhere('kode', 'A2')->khusus_admin);
        $this->assertTrue($alternatif->firstWhere('kode', 'A4')->khusus_admin);
        $this->assertFalse($alternatif->firstWhere('kode', 'A1')->khusus_admin);

        // 6 kriteria (C1-C6) dengan total bobot = 100
        $kriteria = Kriteria::orderBy('urutan')->get();
        $this->assertSame(['C1', 'C2', 'C3', 'C4', 'C5', 'C6'], $kriteria->pluck('kode')->all());
        $this->assertEquals(100.0, $kriteria->sum('bobot'));
        $this->assertSame('c3_admin_satu', $kriteria->firstWhere('kode', 'C3')->aturan_khusus);

        // 28 tugas estimasi dengan total jam tepat per alternatif
        $this->assertEquals(28, EstimasiTugas::count());
        $expectedJam = ['A1' => 60.0, 'A2' => 70.0, 'A3' => 120.0, 'A4' => 170.0, 'A5' => 100.0];
        foreach ($expectedJam as $kode => $jam) {
            $alt = $alternatif->firstWhere('kode', $kode);
            $this->assertEquals($jam, $alt->estimasiTugas()->sum('jam'));
        }

        // 20 skor penilaian (5 alternatif x 4 kriteria bertipe skor)
        $this->assertEquals(20, NilaiSkor::count());

        // 6 skenario sensitivitas, masing-masing total bobot = 100
        $skenario = SkenarioBobot::orderBy('urutan')->get();
        $this->assertSame(['SK1', 'SK2', 'SK3', 'S1', 'S2', 'S3'], $skenario->pluck('kode')->all());
        foreach ($skenario as $item) {
            $this->assertEquals(100, array_sum($item->bobot_map));
        }
    }

    public function test_login_tidak_membocorkan_kredensial_dan_autentikasi_berfungsi(): void
    {
        $this->seed(DatabaseSeeder::class);

        $username = config('spk.seed.username');
        $password = config('spk.seed.password');

        // Tamu diarahkan ke login
        $this->get('/dashboard')->assertRedirect('/login');

        // Halaman login pada non-local tidak menampilkan petunjuk .env maupun kredensial
        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Petunjuk Lingkungan Lokal')
            ->assertDontSee('Akun Seeder Pengujian')
            ->assertDontSee('SEED_DIREKTUR_PASSWORD');

        // Saat password seed bernilai unik, tidak boleh muncul di UI meskipun saat APP_ENV=local
        config(['spk.seed.username' => 'direktur_rahasia_01', 'spk.seed.password' => 'kunci_rahasia_999']);
        app()->detectEnvironment(fn () => 'local');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Petunjuk Lingkungan Lokal')
            ->assertDontSee('direktur_rahasia_01')
            ->assertDontSee('kunci_rahasia_999');

        app()->detectEnvironment(fn () => 'testing');

        // Login gagal
        $this->post('/login', [
            'username' => $username,
            'password' => 'kata-sandi-salah',
        ])->assertSessionHasErrors('username');

        // Login berhasil
        $this->post('/login', [
            'username' => $username,
            'password' => $password,
        ])->assertRedirect('/dashboard');

        // Dashboard menampilkan data simulasi workbook
        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('DATA SIMULASI')
            ->assertSee('Pengingat jadwal pengambilan')
            ->assertSee('Rating dan ulasan produk');

        // Logout berhasil
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_user_seeder_gagal_dengan_pesan_jelas_bila_password_env_kosong(): void
    {
        config(['spk.seed.password' => null]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('SEED_DIREKTUR_USERNAME dan SEED_DIREKTUR_PASSWORD wajib diisi');

        (new UserSeeder())->run();
    }
}
