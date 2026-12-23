<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menentukan apotek (tenant) dari hostname request, lalu mengarahkan
 * koneksi database default ("tenant") ke database apotek tersebut.
 *
 * Harus berjalan paling awal, sebelum session/auth/apapun yang menyentuh DB,
 * karena users, sessions, dsb masing-masing apotek ada di database terpisah.
 */
class IdentifyTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        // Ambil array utuh dulu (bukan Config::get("tenants.{$host}")) karena
        // hostname mengandung titik, yang kalau dipakai langsung di-parse
        // sebagai notasi array bersarang oleh Config::get, bukan key literal.
        $tenant = Config::get('tenants', [])[$host] ?? null;

        if (! $tenant) {
            if (in_array($host, Config::get('landing.hosts', []), true)) {
                return $this->showLandingPage($request);
            }

            abort(404, "Apotek untuk domain [{$host}] tidak dikenali.");
        }

        Config::set('database.connections.tenant.database', $tenant['database']);

        // Di Hostinger tiap database punya user sendiri, jadi username (dan
        // kalau diisi, password) bisa beda per apotek. Kosong = pakai DB_USERNAME
        // / DB_PASSWORD dari .env.
        if (! empty($tenant['username'])) {
            Config::set('database.connections.tenant.username', $tenant['username']);
        }
        if (! empty($tenant['password'])) {
            Config::set('database.connections.tenant.password', $tenant['password']);
        }

        DB::purge('tenant');
        DB::setDefaultConnection('tenant');

        App::instance('tenant', (object) $tenant);

        return $next($request);
    }

    /**
     * Halaman daftar apotek untuk hostname "netral" (lihat config/landing.php) --
     * tidak menyentuh DB tenant manapun, cuma baca config/tenants.php.
     */
    private function showLandingPage(Request $request): Response
    {
        $scheme = $request->getScheme();
        $port = $request->getPort();
        $portSuffix = in_array($port, [80, 443], true) ? '' : ":{$port}";

        $tenants = collect(Config::get('tenants', []))
            ->map(fn (array $tenant, string $host) => $tenant + [
                'url' => "{$scheme}://{$host}{$portSuffix}",
            ])
            ->values();

        return response()->view('landing.index', [
            'title' => Config::get('landing.title', 'Pilih Apotek'),
            'tenants' => $tenants,
        ]);
    }
}
