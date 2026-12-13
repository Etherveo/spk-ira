<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LoginSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        RateLimiter::clear('direktur|127.0.0.1');
    }

    public function test_throttling_memblokir_setelah_5_percobaan_gagal_dan_terisolasi_per_username_dan_ip(): void
    {
        $user = User::firstOrFail();

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'username' => $user->username,
                'password' => 'kata-sandi-salah',
            ])->assertSessionHasErrors('username');
        }

        // Percobaan ke-6 pada username dan IP yang sama harus diblokir oleh RateLimiter
        $blocked = $this->post('/login', [
            'username' => $user->username,
            'password' => (string) env('SEED_DIREKTUR_PASSWORD', 'password'),
        ]);
        $blocked->assertSessionHasErrors('username');
        $this->assertStringContainsString(
            'Terlalu banyak percobaan masuk.',
            (string) session('errors')->first('username')
        );
        $this->assertGuest();

        // Username lain di IP yang sama tidak ikut terblokir
        $otherUsernameResp = $this->post('/login', [
            'username' => 'pengguna_lain',
            'password' => 'salah',
        ]);
        $otherUsernameResp->assertSessionHasErrors('username');
        $this->assertStringContainsString(
            'Username atau kata sandi tidak sesuai.',
            (string) session('errors')->first('username')
        );
        RateLimiter::clear('pengguna_lain|127.0.0.1');

        // Username yang sama dari IP berbeda tidak ikut terblokir
        $otherIpResp = $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.25'])
            ->post('/login', [
                'username' => $user->username,
                'password' => (string) env('SEED_DIREKTUR_PASSWORD', 'password'),
            ]);
        $otherIpResp->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        RateLimiter::clear($user->username . '|10.10.10.25');
    }

    public function test_login_berhasil_mengatur_ulang_throttle_dan_meregenerasi_id_sesi(): void
    {
        $user = User::firstOrFail();
        $password = (string) env('SEED_DIREKTUR_PASSWORD', 'password');

        // 2 percobaan gagal terlebih dahulu
        for ($i = 1; $i <= 2; $i++) {
            $this->post('/login', [
                'username' => $user->username,
                'password' => 'salah',
            ])->assertSessionHasErrors('username');
        }
        $this->assertSame(2, RateLimiter::attempts($user->username . '|127.0.0.1'));

        $this->get('/login')->assertOk();
        $sessionIdBefore = session()->getId();

        $resp = $this->post('/login', [
            'username' => $user->username,
            'password' => $password,
        ]);
        $resp->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertSame(0, RateLimiter::attempts($user->username . '|127.0.0.1'));
        $this->assertNotSame($sessionIdBefore, session()->getId());
    }

    public function test_logout_wajib_via_post_dengan_csrf_dan_mengakhiri_sesi(): void
    {
        $user = User::firstOrFail();
        $this->actingAs($user);

        // GET /logout ditolak (hanya POST)
        $this->get('/logout')->assertStatus(405);

        // Route logout terdaftar sebagai POST di dalam middleware web (memuat PreventRequestForgery untuk proteksi CSRF)
        $logoutRoute = Route::getRoutes()->getByName('logout');
        $this->assertNotNull($logoutRoute);
        $this->assertContains('POST', $logoutRoute->methods());
        $this->assertContains('web', $logoutRoute->gatherMiddleware());
        $webMiddleware = app(HttpKernel::class)->getMiddlewareGroups()['web'] ?? [];
        $this->assertContains(PreventRequestForgery::class, $webMiddleware);

        // Halaman dashboard merender form POST logout dengan input _token CSRF
        $dashboardHtml = $this->get('/dashboard')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<form[^>]+action="[^"]*\/logout"[^>]+method="POST"/i', $dashboardHtml);
        $this->assertStringContainsString('name="_token"', $dashboardHtml);

        $sessionIdBefore = session()->getId();
        $csrfBefore = session()->token();

        $this->post('/logout')
            ->assertRedirect('/login')
            ->assertSessionHas('status');

        $this->assertGuest();
        $this->assertNotSame($sessionIdBefore, session()->getId());
        $this->assertNotSame($csrfBefore, session()->token());
    }
}
