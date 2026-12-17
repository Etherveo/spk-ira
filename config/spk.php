<?php

return [
    'seed' => [
        'nama' => env('SEED_DIREKTUR_NAMA', 'Direktur Ira Stationery'),
        'username' => env('SEED_DIREKTUR_USERNAME', 'direktur'),
        'password' => env('SEED_DIREKTUR_PASSWORD'),
        'jabatan' => env('SEED_DIREKTUR_JABATAN', 'Direktur / Pemilik'),
    ],

    /*
     * INTERIM: SPK_MAX_USERS menghitung seluruh akun di tabel users termasuk direktur.
     * Menunggu keputusan pemilik proyek apakah direktur dihitung dalam kuota atau tidak.
     */
    'registration' => [
        'max_users' => max(1, (int) env('SPK_MAX_USERS', 10)),
    ],
];
