<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Isi basis data aplikasi dengan akun direktur dan data simulasi workbook.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            WorkbookSimulasiSeeder::class,
        ]);
    }
}
