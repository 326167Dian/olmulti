<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Tidak ada seed data: akun admin/staf tiap apotek dibuat lewat alur
     * aplikasi sendiri, bukan data dummy. Sebelumnya di sini ada
     * User::factory()->create(...) peninggalan scaffold Laravel bawaan, tapi
     * model User (akun customer e-commerce, bukan staf) tidak punya
     * HasFactory/factory class, jadi "tenant:migrate --seed" selalu gagal.
     */
    public function run(): void
    {
        //
    }
}
