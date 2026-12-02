<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Daftar Tenant (Apotek)
    |--------------------------------------------------------------------------
    |
    | Key array = hostname yang dipakai untuk mengakses apotek tersebut.
    | Satu baris = satu apotek = satu database MySQL sendiri (host, username,
    | password tetap sama dari .env, hanya nama database yang beda).
    |
    | Menambah apotek baru:
    | 1. Tambah baris baru di sini.
    | 2. Buat database-nya di MySQL.
    | 3. Jalankan: php artisan tenant:migrate <key>
    | 4. Tambah entry di hosts file (lihat README/catatan tim) kalau testing lokal.
    |
    */

    'apotek1.mysifa.test' => [
        'key' => 'apotek1',
        'name' => 'Apotek Satu',
        'database' => env('TENANT_APOTEK1_DATABASE', 'mysifa_apotek1'),
    ],

    'apotek2.mysifa.test' => [
        'key' => 'apotek2',
        'name' => 'Apotek Dua',
        'database' => env('TENANT_APOTEK2_DATABASE', 'mysifa_apotek2'),
    ],

    'apotek3.mysifa.test' => [
        'key' => 'apotek3',
        'name' => 'Apotek Tiga',
        'database' => env('TENANT_APOTEK3_DATABASE', 'mysifa_apotek3'),
    ],

];
