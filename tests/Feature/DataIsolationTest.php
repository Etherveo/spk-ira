<?php

namespace Tests\Feature;

use App\Models\EstimasiTugas;
use App\Models\SesiKeputusan;
use App\Models\SkenarioBobot;
use App\Models\User;
use App\Services\DecisionSessionAssembler;
use App\Services\ProvisionSimulasiSession;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class DataIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pengguna_a_tidak_bisa_mengakses_atau_mengubah_data_pengguna_b_lewat_semua_route_ber_id(): void
    {
        $this->seed(DatabaseSeeder::class);

        $userA = User::where('username', config('spk.seed.username'))->firstOrFail();
        $userB = User::create([
            'nama' => 'Pengguna B',
            'username' => 'pengguna_b',
            'password' => Hash::make('SandiAman123'),
            'jabatan' => 'Pengguna',
        ]);

        $provisioner = app(ProvisionSimulasiSession::class);
        $sesiB = $provisioner->buatUntukUser($userB);
        $sesiModB = $provisioner->buatSesiModularContoh($userB);

        $altB = $sesiB->alternatif()->firstOrFail();
        $kritSkorB = $sesiB->kriteria()->where('tipe_input', 'skor')->firstOrFail();
        $tugasB = EstimasiTugas::where('alternatif_id', $altB->id)->firstOrFail();
        $skenarioKustomB = SkenarioBobot::create([
            'sesi_keputusan_id' => $sesiB->id,
            'kode' => 'KUSTOM_B',
            'nama' => 'Skenario Khusus B',
            'deskripsi' => 'Tidak boleh disentuh user A',
            'is_bawaan' => false,
            'bobot_map' => ['C1' => 20, 'C2' => 25, 'C3' => 15, 'C4' => 20, 'C5' => 10, 'C6' => 10],
            'urutan' => 99,
        ]);

        $altModB = $sesiModB->alternatif()->firstOrFail();
        $kritModB = $sesiModB->kriteria()->firstOrFail();
        $skenarioModB = SkenarioBobot::create([
            'sesi_keputusan_id' => $sesiModB->id,
            'kode' => 'KUSTOM_MOD_B',
            'nama' => 'Skenario Modular B',
            'deskripsi' => 'Terisolasi milik B',
            'is_bawaan' => false,
            'bobot_map' => ['C1' => 40, 'C2' => 20, 'C3' => 20, 'C4' => 20],
            'urutan' => 1,
        ]);

        // Bangkitkan daftar seluruh route ber-parameter dari Route::getRoutes()
        $parameterizedRoutes = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! str_contains($uri, '{')) {
                continue;
            }
            if (str_starts_with($uri, 'up') || str_starts_with($uri, '_') || $uri === 'storage/{path}') {
                continue;
            }
            $parameterizedRoutes[] = $route;
        }

        $this->assertNotEmpty($parameterizedRoutes, 'Harus ditemukan minimal satu route ber-parameter.');

        $paramMap = [
            'sesi' => $sesiB->id,
            'alternatif' => $altB->id,
            'kriteria' => $kritSkorB->id,
            'tugas' => $tugasB->id,
            'skenario' => $skenarioKustomB->id,
        ];

        $modularParamMap = [
            'sesi' => $sesiModB->id,
            'alternatif' => $altModB->id,
            'kriteria' => $kritModB->id,
            'skenario' => $skenarioModB->id,
        ];

        $this->actingAs($userA);

        $checkedCount = 0;
        foreach ($parameterizedRoutes as $route) {
            $uri = $route->uri();
            $paramNames = $route->parameterNames();
            $activeMap = str_starts_with($uri, 'modular/') ? $modularParamMap : $paramMap;

            $resolvedUri = $uri;
            foreach ($paramNames as $name) {
                $this->assertArrayHasKey(
                    $name,
                    $activeMap,
                    "Parameter route '{$name}' pada '{$uri}' belum dipetakan di DataIsolationTest."
                );
                $resolvedUri = str_replace('{' . $name . '}', (string) $activeMap[$name], $resolvedUri);
            }

            foreach ($route->methods() as $method) {
                if (in_array($method, ['HEAD', 'OPTIONS'], true)) {
                    continue;
                }

                $checkedCount++;
                $response = $this->call($method, '/' . ltrim($resolvedUri, '/'), []);
                $this->assertSame(
                    404,
                    $response->getStatusCode(),
                    "Route {$method} /{$resolvedUri} harus menolak akses lintas akun dengan 404."
                );
            }
        }

        $this->assertGreaterThanOrEqual(25, $checkedCount);

        // Pastikan seluruh data Pengguna B di database tetap utuh
        $this->assertSame('A1', $altB->fresh()->kode);
        $this->assertSame($altB->nama, $altB->fresh()->nama);
        $this->assertNotNull($tugasB->fresh());
        $this->assertNotNull($skenarioKustomB->fresh());
        $this->assertSame(5, $sesiB->alternatif()->count());
        $this->assertNotNull($sesiModB->fresh());
        $this->assertSame(4, $sesiModB->alternatif()->count());
    }

    public function test_perubahan_data_pengguna_a_tidak_mengubah_skor_v_atau_data_pengguna_b(): void
    {
        $this->seed(DatabaseSeeder::class);

        $userA = User::where('username', config('spk.seed.username'))->firstOrFail();
        $userB = User::create([
            'nama' => 'Pengguna B',
            'username' => 'pengguna_b2',
            'password' => Hash::make('SandiAman123'),
            'jabatan' => 'Pengguna',
        ]);
        $sesiB = app(ProvisionSimulasiSession::class)->buatUntukUser($userB);

        $assembler = app(DecisionSessionAssembler::class);
        $vBBefore = $assembler->bangunKonteksSesi($sesiB->fresh())['hasil_topsis']['v'];

        // Pengguna A mengubah bobot dan menambah alternatif baru
        $this->actingAs($userA);
        $this->put('/kriteria-bobot', [
            'bobot' => ['C1' => 50, 'C2' => 10, 'C3' => 10, 'C4' => 10, 'C5' => 10, 'C6' => 10],
        ])->assertRedirect('/kriteria-bobot');

        $this->post('/alternatif', [
            'kode' => 'A9',
            'nama' => 'Fitur Khusus Uji A',
            'biaya_non_sdm' => 100000,
            'urutan' => 9,
        ])->assertRedirect('/alternatif');

        // Data dan hasil TOPSIS milik Pengguna B tetap tidak berubah sedikit pun
        $sesiBFresh = SesiKeputusan::aktifUntuk($userB);
        $this->assertNotNull($sesiBFresh);
        $this->assertSame(5, $sesiBFresh->alternatif()->count());
        $vBAfter = $assembler->bangunKonteksSesi($sesiBFresh)['hasil_topsis']['v'];
        $this->assertSame($vBBefore, $vBAfter);
        $this->assertEqualsWithDelta(0.801007329994945, $vBAfter['A1'], 1e-9);
    }
}
