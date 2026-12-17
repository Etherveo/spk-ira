<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\ProvisionSimulasiSession;
use Illuminate\Database\Seeder;
use RuntimeException;

class WorkbookSimulasiSeeder extends Seeder
{
    /**
     * Isi data simulasi lengkap dari workbook Perhitungan TOPSIS_Ira_Stationery_v3.xlsx
     * untuk akun direktur hasil UserSeeder.
     */
    public function run(): void
    {
        $username = trim((string) config('spk.seed.username', ''));
        $direktur = $username !== ''
            ? User::where('username', $username)->first()
            : User::orderBy('id')->first();

        if (! $direktur) {
            throw new RuntimeException('Akun direktur belum tersedia. Jalankan UserSeeder sebelum WorkbookSimulasiSeeder.');
        }

        app(ProvisionSimulasiSession::class)->sinkronkanUntukDirektur($direktur);
    }
}
