<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Isi satu akun pengambil keputusan (Direktur / Pemilik) dari konfigurasi .env.
     */
    public function run(): void
    {
        $seed = config('spk.seed');
        $username = trim((string) ($seed['username'] ?? ''));
        $password = trim((string) ($seed['password'] ?? ''));

        if ($username === '' || $password === '') {
            throw new RuntimeException(
                'SEED_DIREKTUR_USERNAME dan SEED_DIREKTUR_PASSWORD wajib diisi di berkas .env sebelum menjalankan UserSeeder.'
            );
        }

        User::updateOrCreate(
            ['username' => $username],
            [
                'nama' => $seed['nama'],
                'password' => Hash::make($password),
                'jabatan' => $seed['jabatan'],
                'welcome_seen_at' => now(),
            ]
        );
    }
}
