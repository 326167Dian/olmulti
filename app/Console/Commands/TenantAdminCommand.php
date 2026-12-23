<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\Setheader;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

/**
 * Membuat akun pemilik pertama untuk apotek (tenant) yang baru dimigrasi.
 *
 * Database tenant baru tidak punya akun admin sama sekali (DatabaseSeeder
 * sengaja kosong), sehingga tidak ada yang bisa login. Perintah ini
 * menanyakan username, nama, no. telp dan password secara interaktif
 * (password tidak tampil dan tidak tersimpan di history shell), lalu membuat
 * akun 'pemilik' dengan semua modul aktif. Sekalian membuat baris setheader
 * default bila masih kosong, karena banyak halaman/cetakan memanggil
 * Setheader::first().
 */
class TenantAdminCommand extends Command
{
    protected $signature = 'tenant:admin
                            {tenant : Key tenant di config/tenants.php (misal pemudafarma)}
                            {--vendor : Tandai sebagai akun vendor MySIFA (admin.mysifa = Y)}';

    protected $description = 'Buat akun pemilik (login inventory) untuk apotek tertentu';

    /** Kolom fillable yang bukan flag modul Y/N. */
    private const NON_MODUL = [
        'username', 'password', 'nama_lengkap', 'no_telp', 'foto', 'akses_level',
        'blokir', 'nama_bank', 'rekening_bank', 'mysifa',
    ];

    public function handle(): int
    {
        $key = $this->argument('tenant');
        $tenant = collect(Config::get('tenants', []))->first(fn (array $t) => $t['key'] === $key);

        if (! $tenant) {
            $this->error("Tenant [{$key}] tidak ditemukan di config/tenants.php");

            return self::FAILURE;
        }

        Config::set('database.connections.tenant.database', $tenant['database']);
        if (! empty($tenant['username'])) {
            Config::set('database.connections.tenant.username', $tenant['username']);
        }
        if (! empty($tenant['password'])) {
            Config::set('database.connections.tenant.password', $tenant['password']);
        }
        DB::purge('tenant');
        DB::setDefaultConnection('tenant');

        $this->info("Apotek: {$tenant['name']} (database {$tenant['database']})");

        $username = trim((string) $this->ask('Username login'));
        if ($username === '') {
            $this->error('Username wajib diisi.');

            return self::FAILURE;
        }
        if (Admin::where('username', $username)->exists()) {
            $this->error("Username [{$username}] sudah dipakai di apotek ini.");

            return self::FAILURE;
        }

        $nama = trim((string) $this->ask('Nama lengkap'));
        $telp = trim((string) $this->ask('No. telp', '-'));

        $password = (string) $this->secret('Password (min. 8 karakter, tidak tampil saat diketik)');
        if (strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');

            return self::FAILURE;
        }
        if ($password !== (string) $this->secret('Ulangi password')) {
            $this->error('Password tidak sama.');

            return self::FAILURE;
        }

        $admin = new Admin;
        $data = [
            'username' => $username,
            'password' => $password, // di-hash otomatis oleh cast 'hashed'
            'nama_lengkap' => $nama !== '' ? $nama : $username,
            'no_telp' => $telp !== '' ? $telp : '-',
            'akses_level' => 'pemilik',
            'blokir' => 'N',
            'mysifa' => $this->option('vendor') ? 'Y' : 'N',
        ];
        foreach (array_diff($admin->getFillable(), self::NON_MODUL) as $modul) {
            $data[$modul] = 'Y';
        }
        $admin->forceFill($data)->save();

        $this->info("Akun pemilik [{$username}] dibuat (id {$admin->id_admin}), semua modul aktif.");

        if (! Setheader::query()->exists()) {
            DB::table('setheader')->insert([
                'satu' => $tenant['name'],
                'empatbelas' => 0,
                'logo' => '',
                'tandatangan' => '',
                'capapotek' => '',
            ]);
            $this->info('Baris setheader default dibuat -- lengkapi identitas apotek di menu Set Header.');
        }

        return self::SUCCESS;
    }
}
