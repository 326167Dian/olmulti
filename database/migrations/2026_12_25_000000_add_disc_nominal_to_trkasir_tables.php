<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Diskon nominal (Rp) per baris item keranjang, terpisah dari "disc" (persen) yang
     * sudah ada -- supaya kasir bisa memberi potongan harga flat ke SATU barang tanpa
     * terpaksa memakai "Diskon Faktur" (diskon1/diskon2 di header trkasir), yang
     * sebelumnya satu-satunya jalan untuk diskon nominal (lihat keluhan user 2026-12-25:
     * diskon Rp per item tertukar tampil sebagai diskon total transaksi di struk).
     * Disalin juga ke trkasir_detail_hist + trkasir_restore (riwayat hapus/undo),
     * mengikuti pola follow_up di 2026_12_19_000000_add_follow_up_to_trkasir_tables.php.
     */
    public function up(): void
    {
        foreach (['trkasir_detail', 'trkasir_detail_hist', 'trkasir_restore'] as $table) {
            if (!Schema::hasColumn($table, 'disc_nominal')) {
                DB::statement("ALTER TABLE {$table} ADD COLUMN disc_nominal DOUBLE NOT NULL DEFAULT 0 AFTER disc");
            }
        }
    }

    public function down(): void
    {
        foreach (['trkasir_detail', 'trkasir_detail_hist', 'trkasir_restore'] as $table) {
            if (Schema::hasColumn($table, 'disc_nominal')) {
                Schema::table($table, function ($t) {
                    $t->dropColumn('disc_nominal');
                });
            }
        }
    }
};
