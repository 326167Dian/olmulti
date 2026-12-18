<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Status "Follow Up" (belum/sudah) per transaksi, dipakai di modul
     * "Edit/Retur/Hapus Penjualan" (penjualansebelum) -- lihat
     * InventoryPenjualansebelumController::data()/updateFollowUp(). Disalin juga ke
     * trkasir_restore supaya statusnya tidak hilang saat transaksi dihapus lalu
     * di-restore lewat InventoryTrkasirController::restoreHapus() (lihat
     * reverseDetailRow() yang menulis snapshot itu saat destroy()).
     */
    public function up(): void
    {
        if (!Schema::hasColumn('trkasir', 'follow_up')) {
            DB::statement("ALTER TABLE trkasir ADD COLUMN follow_up ENUM('belum','sudah') NOT NULL DEFAULT 'belum'");
        }

        if (!Schema::hasColumn('trkasir_restore', 'follow_up')) {
            DB::statement("ALTER TABLE trkasir_restore ADD COLUMN follow_up ENUM('belum','sudah') NOT NULL DEFAULT 'belum'");
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('trkasir', 'follow_up')) {
            Schema::table('trkasir', function ($table) {
                $table->dropColumn('follow_up');
            });
        }

        if (Schema::hasColumn('trkasir_restore', 'follow_up')) {
            Schema::table('trkasir_restore', function ($table) {
                $table->dropColumn('follow_up');
            });
        }
    }
};
