<?php

namespace Tests\Feature;

use App\Models\Alternatif;
use App\Models\SesiKeputusan;
use App\Models\User;
use App\Support\FormatIndonesia;
use Database\Seeders\UserSeeder;
use Database\Seeders\WorkbookSimulasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RegistrationAndWelcomeTest extends TestCase
{
    use RefreshDatabase;

    private array $fixture = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'spk.seed.direktur_username' => 'direktur',
            'spk.seed.direktur_password' => 'SandiDirektur123!',
            'spk.registration.max_users' => 10,
        ]);

        $this->seed([
            UserSeeder::class,
            WorkbookSimulasiSeeder::class,
        ]);

        $this->fixture = json_decode(
            file_get_contents(base_path('tests/Fixtures/workbook_v3_expected.json')),
            true,
            512,
            JSON_THROW_ON_ERROR
        );
    }

    public function test_halaman_login_dan_daftar_memiliki_eye_toggle_aksesibel(): void
    {
        $loginHtml = $this->get('/login')->assertOk()->getContent();
        $this->assertStringContainsString('data-password-toggle', $loginHtml);
        $this->assertStringContainsString('type="button"', $loginHtml);
        $this->assertStringContainsString('aria-pressed="false"', $loginHtml);
        $this->assertStringContainsString('aria-controls="password"', $loginHtml);
        $this->assertStringContainsString('Tampilkan kata sandi', $loginHtml);
        $this->assertStringContainsString(route('register'), $loginHtml);

        $daftarHtml = $this->get('/daftar')->assertOk()->getContent();
        $this->assertStringContainsString('1 / 10 akun', $daftarHtml);
        $this->assertStringContainsString('aria-controls="password"', $daftarHtml);
        $this->assertStringContainsString('aria-controls="password_confirmation"', $daftarHtml);
    }

    public function test_registrasi_berhasil_membuat_akun_regenerasi_sesi_dan_masuk_halaman_panduan(): void
    {
        $response = $this->post('/daftar', [
            'username' => 'Penilai_Baru',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
        ]);

        $response->assertRedirect('/selamat-datang');
        $this->assertAuthenticated();

        $user = User::where('username', 'penilai_baru')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->welcome_seen_at);
        $this->assertSame(0, SesiKeputusan::where('user_id', $user->id)->count());

        $this->actingAs($user)
            ->get('/selamat-datang')
            ->assertOk()
            ->assertSee('Muat Contoh Studi Kasus Ira Stationery');

        $user->refresh();
        $this->assertNotNull($user->welcome_seen_at);
    }

    public function test_validasi_username_dan_kebijakan_kata_sandi(): void
    {
        $this->from('/daftar')
            ->post('/daftar', [
                'username' => 'direktur',
                'password' => 'pendek',
                'password_confirmation' => 'tidak-cocok',
            ])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors(['username', 'password']);

        $this->from('/daftar')
            ->post('/daftar', [
                'username' => 'user_angka_kurang',
                'password' => 'tanpaangkaa',
                'password_confirmation' => 'tanpaangkaa',
            ])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors(['password']);

        $this->assertGuest();
    }

    public function test_kuota_maksimal_sepuluh_akun_menolak_pendaftar_kesebelas(): void
    {
        for ($i = 2; $i <= 10; $i++) {
            User::create([
                'nama' => "user{$i}",
                'username' => "user{$i}",
                'password' => bcrypt('Sandi1234'),
                'jabatan' => 'Pengguna',
            ]);
        }

        $this->assertSame(10, User::count());

        $this->get('/daftar')
            ->assertOk()
            ->assertSee('Kuota Pendaftaran Penuh')
            ->assertSee('10 / 10 akun');

        $this->from('/daftar')
            ->post('/daftar', [
                'username' => 'user11',
                'password' => 'Sandi1234',
                'password_confirmation' => 'Sandi1234',
            ])
            ->assertRedirect('/daftar')
            ->assertSessionHasErrors(['username']);

        $this->assertSame(10, User::count());
        $this->assertNull(User::where('username', 'user11')->first());
    }

    public function test_throttle_pendaftaran_per_ip_berfungsi(): void
    {
        RateLimiter::clear('register|127.0.0.1');

        // Paksa kegagalan kuota agar hit rate limiter terakumulasi per IP tanpa mengubah batas 10
        config(['spk.registration.max_users' => 1]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/daftar', [
                'username' => "gagal{$i}",
                'password' => 'Sandi1234',
                'password_confirmation' => 'Sandi1234',
            ])->assertSessionHasErrors(['username']);
        }

        $response = $this->post('/daftar', [
            'username' => 'gagal_keenam',
            'password' => 'Sandi1234',
            'password_confirmation' => 'Sandi1234',
        ]);

        $response->assertSessionHasErrors(['username']);
        $errors = session('errors')->get('username');
        $this->assertStringContainsString('Terlalu banyak percobaan pendaftaran', $errors[0]);
    }

    public function test_akun_baru_dashboard_kosong_muat_studi_kasus_dan_reset_terisolasi(): void
    {
        $direktur = User::where('username', 'direktur')->firstOrFail();
        $sesiDirektur = SesiKeputusan::aktifUntuk($direktur, SesiKeputusan::MODE_STUDI_KASUS);
        $this->assertNotNull($sesiDirektur);

        $baru = User::create([
            'nama' => 'teman_uji',
            'username' => 'teman_uji',
            'password' => bcrypt('Sandi1234'),
            'jabatan' => 'Pengguna',
        ]);

        // Dashboard sebelum memuat studi kasus menampilkan empty state
        $this->actingAs($baru)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Belum Ada Sesi Studi Kasus pada Akun Anda')
            ->assertSee('Muat Contoh Studi Kasus Ira Stationery');

        // Muat contoh studi kasus
        $this->actingAs($baru)
            ->post('/selamat-datang/muat-studi-kasus')
            ->assertRedirect('/dashboard');

        $sesiBaru = SesiKeputusan::aktifUntuk($baru, SesiKeputusan::MODE_STUDI_KASUS);
        $this->assertNotNull($sesiBaru);
        $this->assertNotSame($sesiDirektur->id, $sesiBaru->id);

        // Hasil /hasil untuk akun baru sama persis dengan workbook v3
        $hasilResponse = $this->actingAs($baru)->get('/hasil')->assertOk();
        foreach ($this->fixture['urutan_prioritas']['baris'] as $baris) {
            $hasilResponse->assertSee($baris['kode']);
            $hasilResponse->assertSee(FormatIndonesia::desimal($baris['v'], 4));
        }

        // Ubah nama alternatif A1 di akun baru, pastikan akun direktur tidak berubah
        $altBaruA1 = Alternatif::where('sesi_keputusan_id', $sesiBaru->id)
            ->where('kode', 'A1')
            ->firstOrFail();
        $altBaruA1->update(['nama' => 'Fitur Diubah Sementara']);

        $altDirekturA1 = Alternatif::where('sesi_keputusan_id', $sesiDirektur->id)
            ->where('kode', 'A1')
            ->firstOrFail();
        $this->assertNotSame('Fitur Diubah Sementara', $altDirekturA1->nama);

        // Reset data simulasi akun baru mengembalikan nama A1 tanpa menyentuh direktur
        $this->actingAs($baru)
            ->post('/sesi/reset-simulasi')
            ->assertRedirect('/dashboard');

        $altBaruA1SetelahReset = Alternatif::where('sesi_keputusan_id', $sesiBaru->id)
            ->where('kode', 'A1')
            ->firstOrFail();
        $this->assertSame($altDirekturA1->nama, $altBaruA1SetelahReset->nama);
    }
}
