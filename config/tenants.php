<?php

$tenants = [

    /*
    |--------------------------------------------------------------------------
    | Daftar Tenant (Apotek)
    |--------------------------------------------------------------------------
    |
    | Key array = hostname yang dipakai untuk mengakses apotek tersebut.
    | Satu baris = satu apotek = satu database MySQL sendiri. Host diambil dari
    | .env. Username database diisi per apotek (TENANT_<KEY>_USERNAME);
    | password per apotek opsional (TENANT_<KEY>_PASSWORD) -- kalau kosong,
    | memakai DB_PASSWORD dari .env (satu password untuk semua database).
    |
    | Menambah apotek baru:
    | 1. Buat database + user-nya di hPanel (password boleh sama dengan DB_PASSWORD).
    | 2. Tambah baris baru di sini + TENANT_<KEY>_DATABASE/_USERNAME di .env,
    |    lalu buat subdomain yang diarahkan (symlink) ke folder public.
    | 3. Jalankan: php artisan tenant:migrate <key>
    | 4. Tambah entry di hosts file (lihat README/catatan tim) kalau testing lokal.
    |
    */

    'pemudafarma.mysifafast.my.id' => [
        'key' => 'pemudafarma',
        'name' => 'Apotek PEMUDA FARMA',
        'database' => env('TENANT_PEMUDAFARMA_DATABASE'),
        'username' => env('TENANT_PEMUDAFARMA_USERNAME'),
        'password' => env('TENANT_PEMUDAFARMA_PASSWORD'),
    ],

        'apotekerhesti.mysifafast.my.id' => [
        'key' => 'apotekerhesti',
        'name' => 'Apotek Hesti',
        'database' => env('TENANT_APOTEKERHESTI_DATABASE'),
        'username' => env('TENANT_APOTEKERHESTI_USERNAME'),
        'password' => env('TENANT_APOTEKERHESTI_PASSWORD'),
    ],
        'apotekfarriz.mysifafast.my.id' => [
        'key' => 'apotekfarriz',
        'name' => 'Apotek Farriz',
        'database' => env('TENANT_APOTEKFARRIZ_DATABASE'),
        'username' => env('TENANT_APOTEKFARRIZ_USERNAME'),
        'password' => env('TENANT_APOTEKFARRIZ_PASSWORD'),
    ],
    
        'keluargakita.mysifafast.my.id' => [
        'key' => 'keluargakita',
        'name' => 'Apotek Keluarga Kita',
        'database' => env('TENANT_KELUARGAKITA_DATABASE'),
        'username' => env('TENANT_KELUARGAKITA_USERNAME'),
        'password' => env('TENANT_KELUARGAKITA_PASSWORD'),
    ],
        'hanafarma.mysifafast.my.id' => [
        'key' => 'hanafarma',
        'name' => 'Apotek Hana Farma',
        'database' => env('TENANT_HANAFARMA_DATABASE'),
        'username' => env('TENANT_HANAFARMA_USERNAME'),
        'password' => env('TENANT_HANAFARMA_PASSWORD'),
    ],
    
        'fanifarma.mysifafast.my.id' => [
        'key' => 'fanifarma',
        'name' => 'Apotek Fani Farma',
        'database' => env('TENANT_FANIFARMA_DATABASE'),
        'username' => env('TENANT_FANIFARMA_USERNAME'),
        'password' => env('TENANT_FANIFARMA_PASSWORD'),
    ],
    
    
        'sendangbeningsehat.mysifafast.my.id' => [
        'key' => 'sendangbeningsehat',
        'name' => 'Apotek Sendang Bening Sehat',
        'database' => env('TENANT_SENDANGBENING_DATABASE'),
        'username' => env('TENANT_SENDANGBENING_USERNAME'),
        'password' => env('TENANT_SENDANGBENING_PASSWORD'),
    ],
    
        'sumbersarasjabon.mysifafast.my.id' => [
        'key' => 'sumbersarasjabon',
        'name' => 'Apotek Sumber Saras Jabon',
        'database' => env('TENANT_SARASJABON_DATABASE'),
        'username' => env('TENANT_SARASJABON_USERNAME'),
        'password' => env('TENANT_SARASJABON_PASSWORD'),
    ],
        'berkahsehat.mysifafast.my.id' => [
        'key' => 'berkahsehat',
        'name' => 'Apotek Berkah Sehat',
        'database' => env('TENANT_BERKAHSEHAT_DATABASE'),
        'username' => env('TENANT_BERKAHSEHAT_USERNAME'),
        'password' => env('TENANT_BERKAHSEHAT_PASSWORD'),
    ],
        'mugiwaras.mysifafast.my.id' => [
        'key' => 'mugiwaras',
        'name' => 'Apotek Mugi Saras Jati',
        'database' => env('TENANT_MUGIWARAS_DATABASE'),
        'username' => env('TENANT_MUGIWARAS_USERNAME'),
        'password' => env('TENANT_MUGIWARAS_PASSWORD'),
    ],

        'podoenggalwaras.mysifafast.my.id' => [
        'key' => 'podoenggalwaras',
        'name' => 'Apotek Podo Enggal Waras',
        'database' => env('TENANT_PODOENGGAL_DATABASE'),
        'username' => env('TENANT_PODOENGGAL_USERNAME'),
        'password' => env('TENANT_PODOENGGAL_PASSWORD'),
    ],

        'berkahwaras.mysifafast.my.id' => [
        'key' => 'berkahwaras',
        'name' => 'Apotek Berkah Waras',
        'database' => env('TENANT_BERKAHWARAS_DATABASE'),
        'username' => env('TENANT_BERKAHWARAS_USERNAME'),
        'password' => env('TENANT_BERKAHWARAS_PASSWORD'),
    ],

        'inafarma.mysifafast.my.id' => [
        'key' => 'inafarma',
        'name' => 'Apotek Inafarma',
        'database' => env('TENANT_INAFARMA_DATABASE'),
        'username' => env('TENANT_INAFARMA_USERNAME'),
        'password' => env('TENANT_INAFARMA_PASSWORD'),
    ],

];

// Tenant contoh untuk development lokal (hosts file: 127.0.0.1 apotek1.mysifa.test).
// Hanya aktif kalau APP_ENV=local, supaya tidak muncul di halaman landing dan
// tidak ikut "php artisan tenant:migrate" di hosting.
if (env('APP_ENV') !== 'local') {
    return $tenants;
}

return $tenants + [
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
