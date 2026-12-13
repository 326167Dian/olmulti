<?php

namespace App\Console\Commands;

use App\Models\SinkronisasiStokLog;
use App\Support\StokLogContext;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SinkronisasiStokBarang extends Command
{
    protected $signature = 'stok:sinkronisasi';

    protected $description = 'Samakan barang.stok_barang dengan total barang masuk - total barang keluar (trbmasuk_detail - trkasir_detail)';

    /**
     * Diubah 2026-12-03 (investigasi insiden CDR Effervescent 10 Tablet & Panadol
     * 500 mg 10 Kaplet, stok_barang berubah tanpa jejak di mana pun): cron ini
     * dijadwalkan harian jam 02:00 sejak 2026-11-01 (lihat bootstrap/app.php) TAPI
     * memakai formula SUM(trbmasuk_detail) - SUM(trkasir_detail) yang SAMA dengan
     * formula lama tombol SINKRONISASI di InventoryTrkasirController -- buta
     * terhadap 383 baris masuk & 696 baris keluar di ledger `batch` (383+696 baris,
     * periode 2026-05-11 s/d 2026-08-27, masa transisi sebelum trbmasuk_detail/
     * trkasir_detail dipakai konsisten) yang tidak punya baris trbmasuk/trkasir
     * pasangannya, DAN cron ini sama sekali tidak pernah menulis ke
     * `sinkronisasi_stok_logs` -- jadi kalau cron ini yang mengoreksi stok suatu
     * barang ke nilai salah, TIDAK ADA jejak apa pun untuk menelusurinya (persis
     * gejala insiden Panadol). Diubah jadi formula ledger `batch` (sama persis
     * dengan tombol SINKRONISASI versi baru -- lihat catatan di
     * InventoryTrkasirController::sinkronisasiStok()), ditambah pencatatan ke
     * `sinkronisasi_stok_logs` (kode_sinkron berprefix CRON- supaya terpisah dari
     * klik manual pengguna; id_admin=0 sentinel karena bukan admin yang menjalankan
     * -- kolomnya NOT NULL jadi tidak bisa diisi NULL) dan
     * ke `stok_movement_log` lewat StokLogContext (modul_sumber
     * 'sinkronisasi_cron'), konsisten dengan seluruh titik lain yang mengubah
     * stok_barang.
     */
    public function handle(): int
    {
        $start = microtime(true);
        $kodeSinkron = 'CRON-' . now()->format('dmyHis');

        $affected = DB::transaction(function () use ($kodeSinkron) {
            // WHERE kd_barang REGEXP "^[0-9]+$": barang.kd_barang bertipe bigint, tapi
            // batch.kd_barang bertipe varchar -- data lama yang kd_barang-nya
            // kosong/bukan angka bikin MySQL gagal meng-cast ke angka saat JOIN (error
            // 1292 Truncated incorrect DECIMAL value) dan membatalkan SELURUH UPDATE.
            // Baris semacam itu dikecualikan di sini saja (bukan dihapus).
            // Diubah 2026-12-14: rumus = total masuk (trbmasuk_detail) - total keluar
            // (trkasir_detail), sama dengan tombol SINKRONISASI. Lihat catatan di
            // InventoryTrkasirController::sinkronisasiStok().
            $join = "
                LEFT JOIN (
                    -- Stok = total barang masuk - total barang keluar (diubah 2026-12-14).
                    SELECT CAST(kd_barang AS UNSIGNED) AS kdn, SUM(q) AS nettrx
                    FROM (
                        SELECT kd_barang, qty_dtrbmasuk AS q FROM trbmasuk_detail WHERE kd_barang REGEXP '^[0-9]+$'
                        UNION ALL
                        SELECT kd_barang, -qty_dtrkasir AS q FROM trkasir_detail WHERE kd_barang REGEXP '^[0-9]+$'
                    ) x
                    GROUP BY CAST(kd_barang AS UNSIGNED)
                ) bt ON bt.kdn = b.kd_barang
            ";
            $stokBaru = 'COALESCE(bt.nettrx, 0)';

            $berubah = DB::select("
                SELECT b.id_barang, b.kd_barang, b.nm_barang,
                       b.stok_barang AS stok_sebelum, {$stokBaru} AS stok_sesudah
                FROM barang b
                {$join}
                WHERE b.stok_barang <> {$stokBaru}
            ");

            if (empty($berubah)) {
                return 0;
            }

            $waktu = now();
            SinkronisasiStokLog::insert(array_map(fn ($row) => [
                'kode_sinkron' => $kodeSinkron,
                'id_barang' => $row->id_barang,
                'kd_barang' => $row->kd_barang,
                'nm_barang' => $row->nm_barang,
                'stok_sebelum' => $row->stok_sebelum,
                'stok_sesudah' => $row->stok_sesudah,
                'selisih' => $row->stok_sesudah - $row->stok_sebelum,
                'id_admin' => 0,
                'waktu' => $waktu,
            ], $berubah));

            StokLogContext::run('sinkronisasi_cron', $kodeSinkron, fn () => DB::update("
                UPDATE barang b
                {$join}
                SET b.stok_barang = {$stokBaru}
                WHERE b.stok_barang <> {$stokBaru}
            "));

            return count($berubah);
        });

        $durationMs = round((microtime(true) - $start) * 1000);

        Log::info("Sinkronisasi stok_barang selesai: {$affected} baris diperbarui ({$durationMs} ms, kode {$kodeSinkron}).");
        $this->info("Sinkronisasi stok_barang selesai: {$affected} baris diperbarui ({$durationMs} ms, kode {$kodeSinkron}).");

        return self::SUCCESS;
    }
}
