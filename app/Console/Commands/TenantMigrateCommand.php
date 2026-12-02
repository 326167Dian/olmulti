<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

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

        foreach ($targets as $tenant) {
            $this->info("Migrasi database [{$tenant['database']}] untuk {$tenant['name']}...");

            Config::set('database.connections.tenant.database', $tenant['database']);
            DB::purge('tenant');
            DB::setDefaultConnection('tenant');

            Artisan::call($this->option('fresh') ? 'migrate:fresh' : 'migrate', [
                '--database' => 'tenant',
                '--force' => true,
                '--seed' => (bool) $this->option('seed'),
            ], $this->getOutput());
        }

        $this->info('Selesai.');

        return self::SUCCESS;
    }
}
