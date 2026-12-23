<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TenantMigrateCommand extends Command
{
    protected $signature = 'tenant:migrate
                            {tenant? : Key tenant (misal apotek1). Kosongkan untuk migrate semua tenant}
                            {--fresh : Jalankan migrate:fresh daripada migrate}
                            {--seed : Jalankan seeder setelah migrate}';

    protected $description = 'Jalankan migration ke database tenant (apotek) tertentu atau semua tenant';

    public function handle(): int
    {
        $tenants = collect(Config::get('tenants', []));
        $key = $this->argument('tenant');

        $targets = $key
            ? $tenants->filter(fn (array $tenant) => $tenant['key'] === $key)
            : $tenants;

        if ($targets->isEmpty()) {
            $this->error("Tenant [{$key}] tidak ditemukan di config/tenants.php");

            return self::FAILURE;
        }

        // Simpan kredensial bawaan (.env) supaya tenant tanpa username/password
        // sendiri tidak ikut memakai kredensial tenant sebelumnya di loop ini.
        $defaultUsername = Config::get('database.connections.tenant.username');
        $defaultPassword = Config::get('database.connections.tenant.password');

        foreach ($targets as $tenant) {
            $this->info("Migrasi database [{$tenant['database']}] untuk {$tenant['name']}...");

            Config::set('database.connections.tenant.database', $tenant['database']);
            Config::set('database.connections.tenant.username', ($tenant['username'] ?? null) ?: $defaultUsername);
            Config::set('database.connections.tenant.password', ($tenant['password'] ?? null) ?: $defaultPassword);
            DB::purge('tenant');
            DB::setDefaultConnection('tenant');

            if ($this->option('fresh')) {
                Schema::connection('tenant')->dropAllTables();
            }

            $this->loadSchemaDumpIfNeeded();

            Artisan::call('migrate', [
                '--database' => 'tenant',
                '--force' => true,
                '--seed' => (bool) $this->option('seed'),
            ], $this->getOutput());
        }

        $this->info('Selesai.');

        return self::SUCCESS;
    }

    /**
     * Pengganti mekanisme schema-dump bawaan Laravel (MySqlSchemaState), yang
     * shell out ke binary "mysql" lewat proc_open -- banyak shared hosting
     * (termasuk hosting produksi project ini) men-disable proc_open demi
     * keamanan, jadi dump dimuat lewat PDO langsung (DB::unprepared), bukan
     * proses eksternal. Hanya jalan kalau tabel migrations belum ada (DB
     * benar-benar kosong), sama seperti kondisi yang memicu mekanisme aslinya.
     */
    private function loadSchemaDumpIfNeeded(): void
    {
        if (Schema::connection('tenant')->hasTable('migrations')) {
            return;
        }

        $dump = database_path('schema/tenant-schema.sql');

        if (! file_exists($dump)) {
            return;
        }

        $connection = DB::connection('tenant');

        foreach ($this->splitSqlStatements(file_get_contents($dump)) as $statement) {
            // Dump dari lokal membawa "DEFINER=`root`@`localhost`" pada trigger.
            // User database di shared hosting tidak punya hak SET USER, jadi
            // DEFINER dibuang: trigger otomatis dimiliki user yang menjalankan.
            $statement = preg_replace('/\/\*!50017\s+DEFINER\s*=\s*\S+?\s*\*\/\s*/i', '', $statement);
            $statement = preg_replace('/\bDEFINER\s*=\s*`[^`]*`@`[^`]*`\s*/i', '', $statement);

            $connection->unprepared($statement);
        }
    }

    /**
     * Pecah file dump mysqldump jadi statement satu per satu, termasuk yang
     * memakai "DELIMITER" (dipakai mysqldump untuk trigger/stored routine
     * supaya titik koma di dalam body-nya tidak dianggap akhir statement).
     * "DELIMITER" itu sendiri bukan SQL asli -- cuma dipahami client "mysql"
     * -- makanya tidak bisa dieksekusi lewat PDO dan harus ditangani manual.
     *
     * @return list<string>
     */
    private function splitSqlStatements(string $sql): array
    {
        $delimiter = ';';
        $statements = [];
        $buffer = '';

        foreach (preg_split('/\r?\n/', $sql) as $line) {
            $trimmed = trim($line);

            if (preg_match('/^DELIMITER\s+(\S+)/i', $trimmed, $matches)) {
                $delimiter = $matches[1];

                continue;
            }

            $buffer .= $line . "\n";
            $bufferTrimmed = rtrim($buffer);

            if ($bufferTrimmed !== '' && str_ends_with($bufferTrimmed, $delimiter)) {
                $statement = trim(substr($bufferTrimmed, 0, -strlen($delimiter)));

                if ($statement !== '') {
                    $statements[] = $statement;
                }

                $buffer = '';
            }
        }

        $remaining = trim($buffer);

        if ($remaining !== '') {
            $statements[] = $remaining;
        }

        return $statements;
    }
}
