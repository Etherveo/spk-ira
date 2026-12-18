<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\NilaiSkor;
use App\Models\SesiKeputusan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class Tahap1FondasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_mengisi_contoh_ira_lima_kriteria_dan_idempoten(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertEquals(1, User::count());
        $user = User::firstOrFail();
        $this->assertSame(config('spk.seed.username'), $user->username);

        $sesi = SesiKeputusan::where('user_id', $user->id)->first();
        $this->assertNotNull($sesi);
        $this->assertTrue($sesi->is_simulasi);

        $alternatif = Alternatif::orderBy('urutan')->get();
        $this->assertSame(['A1', 'A2', 'A3', 'A4', 'A5'], $alternatif->pluck('kode')->all());

        $kriteria = Kriteria::orderBy('urutan')->get();
        $this->assertSame(['C1', 'C2', 'C3', 'C4', 'C5'], $kriteria->pluck('kode')->all());
        $this->assertEquals(100.0, $kriteria->sum('bobot'));
        $this->assertEquals(25, (int) $kriteria->firstWhere('kode', 'C1')->bobot);
        $this->assertEquals(30, (int) $kriteria->firstWhere('kode', 'C2')->bobot);
        $this->assertEquals(25, (int) $kriteria->firstWhere('kode', 'C3')->bobot);
        $this->assertEquals(10, (int) $kriteria->firstWhere('kode', 'C4')->bobot);
        $this->assertEquals(10, (int) $kriteria->firstWhere('kode', 'C5')->bobot);

        // 25 sel skor label arah Opsi 1 (5 alternatif x 5 kriteria) tanpa basis_angka
        $this->assertEquals(25, NilaiSkor::count());
        $c3 = $kriteria->firstWhere('kode', 'C3');
        $a1 = $alternatif->firstWhere('kode', 'A1');
        $skorA1C3 = NilaiSkor::where('alternatif_id', $a1->id)->where('kriteria_id', $c3->id)->firstOrFail();
        $this->assertEquals(2.0, $skorA1C3->nilai);
        $this->assertNull($skorA1C3->basis_angka);
        $this->assertNull($c3->satuan);
        $this->assertNull($c3->keterangan);
    }

    public function test_login_tidak_membocorkan_kredensial_dan_autentikasi_berfungsi(): void
    {
        $this->seed(DatabaseSeeder::class);

        $username = config('spk.seed.username');
        $password = config('spk.seed.password');

        $this->get('/dashboard')->assertRedirect('/login');

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Petunjuk Lingkungan Lokal')
            ->assertDontSee('SEED_DIREKTUR_PASSWORD');

        config(['spk.seed.username' => 'direktur_rahasia_01', 'spk.seed.password' => 'kunci_rahasia_999']);
        app()->detectEnvironment(fn () => 'local');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Petunjuk Lingkungan Lokal')
            ->assertDontSee('direktur_rahasia_01')
            ->assertDontSee('kunci_rahasia_999');

        app()->detectEnvironment(fn () => 'testing');

        $this->post('/login', [
            'username' => $username,
            'password' => 'kata-sandi-salah',
        ])->assertSessionHasErrors('username');

        $this->post('/login', [
            'username' => $username,
            'password' => $password,
        ])->assertRedirect('/dashboard');

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Prioritas Pengembangan Fitur Website Ira Stationery')
            ->assertSee('Teratas: Pengingat jadwal pengambilan · skor 0,82');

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
