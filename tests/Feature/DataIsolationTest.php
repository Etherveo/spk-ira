<?php

namespace Tests\Feature;

use App\Models\SesiKeputusan;
use App\Models\User;
use App\Services\ProvisionSimulasiSession;
use App\Services\SpkSessionAssembler;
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
        $sesiB = $provisioner->buatContohIra($userB);
        $altB = $sesiB->alternatif()->firstOrFail();
        $kritB = $sesiB->kriteria()->firstOrFail();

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
            'kriteria' => $kritB->id,
        ];

        $this->actingAs($userA);

        $checkedCount = 0;
        foreach ($parameterizedRoutes as $route) {
            $uri = $route->uri();
            $paramNames = $route->parameterNames();

            $resolvedUri = $uri;
            foreach ($paramNames as $name) {
                $this->assertArrayHasKey(
                    $name,
                    $paramMap,
                    "Parameter route '{$name}' pada '{$uri}' belum dipetakan di DataIsolationTest."
                );
                $resolvedUri = str_replace('{' . $name . '}', (string) $paramMap[$name], $resolvedUri);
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

        $this->assertGreaterThanOrEqual(16, $checkedCount);

        // Data Pengguna B di basis data tetap utuh
        $this->assertSame('A1', $altB->fresh()->kode);
        $this->assertSame(5, $sesiB->alternatif()->count());
        $this->assertSame(5, $sesiB->kriteria()->count());
    }

    public function test_perubahan_sesi_pengguna_a_tidak_mengubah_skor_v_atau_data_pengguna_b(): void
    {
        $this->seed(DatabaseSeeder::class);

        $userA = User::where('username', config('spk.seed.username'))->firstOrFail();
        $sesiA = SesiKeputusan::where('user_id', $userA->id)->firstOrFail();

        $userB = User::create([
            'nama' => 'Pengguna B',
            'username' => 'pengguna_b2',
            'password' => Hash::make('SandiAman123'),
            'jabatan' => 'Pengguna',
        ]);
        $sesiB = app(ProvisionSimulasiSession::class)->buatContohIra($userB);

        $assembler = app(SpkSessionAssembler::class);
        $vBBefore = $assembler->bangunKonteks($sesiB->fresh())['hasil_topsis']['v'];

        // Pengguna A mengubah bobot dan menambah alternatif pada sesinya sendiri
        $this->actingAs($userA);
        $kritA = $sesiA->kriteria()->orderBy('urutan')->get();
        $this->put("/sesi/{$sesiA->id}/bobot", [
            'bobot' => [
                $kritA[0]->id => 60,
                $kritA[1]->id => 10,
                $kritA[2]->id => 10,
                $kritA[3]->id => 10,
                $kritA[4]->id => 10,
            ],
        ])->assertRedirect("/sesi/{$sesiA->id}/bobot");

        $this->post("/sesi/{$sesiA->id}/alternatif", [
            'nama' => 'Fitur Khusus Uji A',
            'catatan' => 'Milik A saja',
        ])->assertRedirect("/sesi/{$sesiA->id}/alternatif");

        // Data dan hasil TOPSIS milik Pengguna B tetap tidak berubah sedikit pun
        $sesiBFresh = $sesiB->fresh();
        $this->assertNotNull($sesiBFresh);
        $this->assertSame(5, $sesiBFresh->alternatif()->count());
        $vBAfter = $assembler->bangunKonteks($sesiBFresh)['hasil_topsis']['v'];
        $this->assertSame($vBBefore, $vBAfter);
        $this->assertEqualsWithDelta(0.819638, $vBAfter['A1'], 1e-5);
    }
}
