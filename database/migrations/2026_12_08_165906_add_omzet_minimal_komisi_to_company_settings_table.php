<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            // Minimal omzet (total penjualan petugas) per periode slip gaji supaya
            // Komisi Produk otomatis (SUM(trkasir_detail.komisi), lihat
            // InventoryGajiDetailController::hitungKomisiOtomatis()) ikut dihitung.
            // Default 0 = gerbang nonaktif (semua lolos), supaya apotek yang belum
            // mengatur nilai ini tidak kehilangan Komisi Produk yang sudah berjalan.
            $table->decimal('omzet_minimal_komisi', 15, 2)->default(0)->after('komisi_reseller');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn('omzet_minimal_komisi');
        });
    }
};
