<?php

return [
    'seed' => [
        'nama' => env('SEED_DIREKTUR_NAMA', 'Direktur Ira Stationery'),
        'username' => env('SEED_DIREKTUR_USERNAME', 'direktur'),
        'password' => env('SEED_DIREKTUR_PASSWORD'),
        'jabatan' => env('SEED_DIREKTUR_JABATAN', 'Direktur / Pemilik'),
    ],

    /*
     * FINAL: SPK_MAX_USERS (default 10) membatasi jumlah akun pendaftar baru
     * di luar akun direktur hasil seed (SEED_DIREKTUR_USERNAME).
     */
    'registration' => [
        'max_users' => max(1, (int) env('SPK_MAX_USERS', 10)),
    ],
];
