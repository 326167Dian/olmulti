<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Log + backup penuh setiap kali satuan retail sebuah barang diubah padahal
     * sudah dipakai di histori transaksi (trkasir_detail/trbmasuk_detail/batch).
     * Snapshot disimpan per baris (bukan cuma ringkasan) supaya operasi rescale
     * massal ini bisa di-rollback manual persis ke nilai semula kalau ada yang keliru.
     */
    public function up(): void
    {
        Schema::create('satuan_conversion_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_barang');
            $table->bigInteger('kd_barang');
            $table->string('nm_barang', 100);
            $table->string('satuan_lama', 15);
            $table->string('satuan_baru', 15);
            $table->integer('konversi_lama');
            $table->integer('konversi_baru');
            $table->unsignedInteger('jumlah_trkasir_detail')->default(0);
            $table->unsignedInteger('jumlah_trbmasuk_detail')->default(0);
            $table->unsignedInteger('jumlah_batch')->default(0);
            $table->longText('snapshot_barang');
            $table->longText('snapshot_trkasir_detail');
            $table->longText('snapshot_trbmasuk_detail');
            $table->longText('snapshot_batch');
            $table->integer('id_admin');
            $table->string('nama_admin', 100);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('satuan_conversion_logs');
    }
};
