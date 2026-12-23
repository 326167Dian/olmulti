<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Jembatan ke trigger `trg_barang_stok_log` (lihat migration
 * create_stok_movement_log_table) -- men-set session variable MySQL yang dibaca
 * trigger itu SEBELUM statement yang mengubah `barang.stok_barang`, supaya baris
 * log yang dihasilkan trigger punya label modul sumber yang jelas, bukan jatuh ke
 * fallback 'TANPA_SUMBER_LANGSUNG_DB' (yang berarti: tidak lewat jalur ini sama
 * sekali, kemungkinan SQL langsung ke database).
 *
 * Session variable di-reset ke NULL di `finally` supaya tidak "bocor" ke statement
 * lain yang mengubah stok_barang tanpa sengaja ikut terlabeli modul yang salah,
 * kalau dalam satu request yang sama ada lebih dari satu operasi stok dari modul
 * berbeda.
 */
class StokLogContext
{
    public static function run(string $modul, ?string $kdTransaksi, Closure $callback): mixed
    {
        $idAdmin = Auth::guard('admin')->id();

        DB::statement(
            'SET @stok_log_modul = ?, @stok_log_transaksi = ?, @stok_log_admin = ?',
            [$modul, $kdTransaksi, $idAdmin]
        );

        try {
            return $callback();
        } finally {
            DB::statement('SET @stok_log_modul = NULL, @stok_log_transaksi = NULL, @stok_log_admin = NULL');
        }
    }
}
