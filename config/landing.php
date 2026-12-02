<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Halaman Pilih Apotek
    |--------------------------------------------------------------------------
    |
    | Hostname di sini TIDAK dianggap sebagai apotek tertentu -- request ke
    | hostname ini akan menampilkan halaman daftar semua apotek (dibaca dari
    | config/tenants.php), bukan 404 ataupun homepage salah satu apotek.
    |
    | Isi dengan daftar hostname dipisah koma, misal domain utama grup/holding
    | (mysifa.id) atau domain lokal untuk testing (mysifa.test).
    |
    */

    'hosts' => array_filter(array_map('trim', explode(',', env('LANDING_HOSTS', '')))),

    'title' => env('LANDING_TITLE', 'Pilih Apotek'),

];
