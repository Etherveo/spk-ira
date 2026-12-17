<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class AuditLogAndErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    private string $tempLogDir;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'spk.seed.direktur_username' => 'direktur',
            'spk.seed.direktur_password' => 'SandiDirektur123!',
            'spk.registration.max_users' => 10,
        ]);

        $this->seed(UserSeeder::class);

        $this->tempLogDir = storage_path('logs/test-audit-' . uniqid());
        File::ensureDirectoryExists($this->tempLogDir);

        config([
            'logging.channels.audit.path' => $this->tempLogDir . '/audit.log',
            'logging.channels.daily.path' => $this->tempLogDir . '/laravel.log',
        ]);

        Log::forgetChannel('audit');
        Log::forgetChannel('daily');
    }

    protected function tearDown(): void
    {
        Log::forgetChannel('audit');
        Log::forgetChannel('daily');
        File::deleteDirectory($this->tempLogDir);

        parent::tearDown();
    }

    public function test_audit_log_mencatat_peristiwa_autentikasi_tanpa_kata_sandi(): void
    {
        $rahasia = 'RahasiaSuperAman99!';

        $this->post('/daftar', [
            'username' => 'pengaudit',
            'password' => $rahasia,
            'password_confirmation' => $rahasia,
        ])->assertRedirect('/selamat-datang');

        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', [
            'username' => 'pengaudit',
            'password' => 'SandiSalah123',
        ]);

        $this->post('/login', [
            'username' => 'pengaudit',
            'password' => $rahasia,
        ])->assertRedirect('/dashboard');

        $auditFile = $this->tempLogDir . '/audit-' . now()->format('Y-m-d') . '.log';
        $this->assertFileExists($auditFile);

        $isiLog = File::get($auditFile);
        $this->assertStringContainsString('AUDIT register.success', $isiLog);
        $this->assertStringContainsString('AUDIT logout', $isiLog);
        $this->assertStringContainsString('AUDIT login.failed', $isiLog);
        $this->assertStringContainsString('AUDIT login.success', $isiLog);
        $this->assertStringContainsString('pengaudit', $isiLog);
        $this->assertStringNotContainsString($rahasia, $isiLog);
        $this->assertStringNotContainsString('SandiSalah123', $isiLog);
    }

    public function test_halaman_404_dan_419_berbahasa_indonesia_dan_noindex(): void
    {
        $user = User::where('username', 'direktur')->firstOrFail();

        $res404 = $this->actingAs($user)
            ->get('/halaman-yang-tidak-ada-sama-sekali')
            ->assertNotFound();

        $res404->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Kembali ke Dashboard')
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $html419 = view('errors.419')->render();
        $this->assertStringContainsString('Sesi Formulir Kedaluwarsa', $html419);
        $this->assertStringContainsString('Kembali ke Dashboard', $html419);
        $this->assertStringContainsString('<meta name="robots" content="noindex, nofollow">', $html419);
    }

    public function test_error_500_menulis_log_mentah_dan_menampilkan_kode_referensi(): void
    {
        Route::middleware('web')->get('/_uji-kesalahan-internal', function (): void {
            throw new RuntimeException('Simulasi kesalahan database tersembunyi');
        });

        config(['app.debug' => false]);

        $response = $this->get('/_uji-kesalahan-internal');
        $response->assertStatus(500);
        $response->assertSee('Terjadi Kesalahan di Server');
        $response->assertSee('Kode Referensi Log');
        $response->assertDontSee('Simulasi kesalahan database tersembunyi');

        preg_match('/ERR-\d{8}-[A-Z0-9]{6}/', $response->getContent(), $matches);
        $this->assertNotEmpty($matches, 'Kode referensi ERR-... wajib tampil di halaman 500.');
        $refId = $matches[0];

        $dailyFile = $this->tempLogDir . '/laravel-' . now()->format('Y-m-d') . '.log';
        $this->assertFileExists($dailyFile);

        $isiDaily = File::get($dailyFile);
        $this->assertStringContainsString($refId, $isiDaily);
        $this->assertStringContainsString('Simulasi kesalahan database tersembunyi', $isiDaily);
        $this->assertStringContainsString('/_uji-kesalahan-internal', $isiDaily);
    }

    public function test_robots_txt_dan_layout_memiliki_noindex(): void
    {
        $robots = File::get(public_path('robots.txt'));
        $this->assertStringContainsString('User-agent: *', $robots);
        $this->assertStringContainsString('Disallow: /', $robots);

        $this->get('/login')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }
}
