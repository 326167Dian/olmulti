<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Dibuat 2026-12-03 (investigasi insiden CDR Effervescent 10 Tablet & Panadol
     * 500 mg 10 Kaplet, stok_barang berubah ke 0 tanpa jejak di tabel manapun).
     * Grep seluruh titik kode yang menulis `barang.stok_barang` menunjukkan SEMUA
     * jalur aplikasi (kasir, barang masuk biasa/PBF, stok opname, tombol
     * SINKRONISASI) selalu meninggalkan jejak minimal di satu tabel lain (batch/
     * trkasir_detail/trbmasuk_detail/hist) -- jadi perubahan yang BENAR-BENAR tanpa
     * jejak di mana pun paling mungkin berasal dari query SQL langsung ke database
     * (phpMyAdmin/SSH), bukan dari aplikasi ini.
     *
     * `stok_movement_log` + trigger `trg_barang_stok_log` di bawah menutup celah
     * itu: trigger terpasang di level DATABASE (bukan kode aplikasi), jadi mencatat
     * SETIAP perubahan `stok_barang` apa pun sumbernya -- termasuk SQL langsung yang
     * sama sekali tidak lewat Laravel. Kode aplikasi (lihat App\Support\StokLogContext)
     * men-set session variable @stok_log_modul/@stok_log_transaksi/@stok_log_admin
     * SEBELUM setiap statement yang mengubah stok_barang supaya baris log yang
     * dihasilkan trigger punya label sumber yang jelas; kalau variable itu tidak
     * di-set (persis skenario SQL langsung di luar aplikasi), trigger memakai
     * fallback 'TANPA_SUMBER_LANGSUNG_DB' -- sehingga ke depan gampang dibedakan
     * mana perubahan yang sumbernya jelas vs yang tidak.
     */
    public function up(): void
    {
        Schema::create('stok_movement_log', function (Blueprint $table) {
            $table->id();
            $table->integer('id_barang');
            $table->unsignedBigInteger('kd_barang');
            $table->string('nm_barang', 100);
            $table->double('stok_sebelum');
            $table->double('stok_sesudah');
            $table->double('selisih');
            $table->string('kd_transaksi', 100)->nullable();
            $table->string('modul_sumber', 60);
            $table->integer('id_admin')->nullable();
            $table->timestamp('waktu')->useCurrent();

            $table->index(['kd_barang', 'waktu']);
            $table->index('modul_sumber');
        });

        // DEFINER = CURRENT_USER supaya trigger jalan dengan hak akses user MySQL
        // yang menjalankan migration ini (bukan hardcode user tertentu yang mungkin
        // tidak ada di environment lain).
        DB::unprepared('
            CREATE TRIGGER trg_barang_stok_log
            AFTER UPDATE ON barang
            FOR EACH ROW
            BEGIN
                IF NEW.stok_barang <> OLD.stok_barang THEN
                    INSERT INTO stok_movement_log
                        (id_barang, kd_barang, nm_barang, stok_sebelum, stok_sesudah,
                         selisih, kd_transaksi, modul_sumber, id_admin, waktu)
                    VALUES
                        (NEW.id_barang, NEW.kd_barang, NEW.nm_barang,
                         OLD.stok_barang, NEW.stok_barang, NEW.stok_barang - OLD.stok_barang,
                         @stok_log_transaksi,
                         COALESCE(@stok_log_modul, \'TANPA_SUMBER_LANGSUNG_DB\'),
                         @stok_log_admin, NOW());
                END IF;
            END
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::unprepared('DROP TRIGGER IF EXISTS trg_barang_stok_log');
        Schema::dropIfExists('stok_movement_log');
    }
};
