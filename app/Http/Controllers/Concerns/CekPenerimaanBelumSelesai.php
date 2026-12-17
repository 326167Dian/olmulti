<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Admin;
use App\Models\Trbmasuk;
use App\Models\TrbmasukDetail;

/**
 * Penjaga "penerimaan barang dari pesanan yang belum selesai".
 *
 * Saat sebuah kolom di layar Terima Barang dari Pesanan pertama kali diedit, baris
 * ordersdetail langsung dipindah ke trbmasuk_detail (stok ikut bertambah) dengan
 * kd_trbmasuk milik admin yang membuka layar itu -- header trbmasuk baru dibuat saat
 * tombol Simpan ditekan. Kalau admin A berhenti di tengah jalan tanpa menyimpan, lalu
 * admin B membuka pesanan yang sama, B mendapat kd_trbmasuk baru sehingga baris-baris A
 * "hilang" dari layar (insiden ORD-141226083709 / BPF-141226080535, Des 2026).
 *
 * Baris milik A tidak boleh dipindahkan diam-diam ke transaksi B, karena kolom
 * trbmasuk_detail.id_admin mencatat siapa yang menginput -- tanggung jawab pencatatan
 * akan berpindah. Jadi admin lain diblokir dan diminta menyelesaikan lewat login A.
 */
trait CekPenerimaanBelumSelesai
{
    /**
     * Baris trbmasuk_detail untuk pesanan $kdOrders yang header trbmasuk-nya belum ada
     * (draft yang belum disimpan).
     */
    protected function queryDraftPenerimaan(string $kdOrders)
    {
        return TrbmasukDetail::where('kd_orders', $kdOrders)
            ->where('kd_orders', '!=', '')
            ->whereNotIn('kd_trbmasuk', Trbmasuk::select('kd_trbmasuk'));
    }

    /**
     * Pesan blokir kalau ada draft penerimaan pesanan ini atas nama admin LAIN, atau
     * null kalau aman dilanjutkan.
     */
    protected function pesanPenerimaanBelumSelesai(string $kdOrders, int $idAdmin): ?string
    {
        if ($kdOrders === '') {
            return null;
        }

        $draftLain = $this->queryDraftPenerimaan($kdOrders)
            ->where('id_admin', '!=', $idAdmin)
            ->selectRaw('id_admin, kd_trbmasuk, COUNT(*) as jml')
            ->groupBy('id_admin', 'kd_trbmasuk')
            ->get();

        if ($draftLain->isEmpty()) {
            return null;
        }

        $nama = Admin::whereIn('id_admin', $draftLain->pluck('id_admin')->unique())
            ->pluck('nama_lengkap', 'id_admin');

        $rincian = $draftLain->map(fn ($r) => ($nama[$r->id_admin] ?? 'ID admin ' . $r->id_admin)
            . ' (' . $r->jml . ' item, kode ' . $r->kd_trbmasuk . ')')
            ->implode(', ');

        $namaAdmin = $draftLain->pluck('id_admin')->unique()
            ->map(fn ($id) => $nama[$id] ?? 'ID admin ' . $id)
            ->implode(' / ');

        return 'Ada input penerimaan barang yang belum selesai atas nama ' . $namaAdmin
            . ' untuk pesanan ' . $kdOrders . ': ' . $rincian
            . '. Silakan selesaikan dulu dengan login atas nama admin tersebut.';
    }

    /**
     * kd_trbmasuk draft milik admin ini sendiri untuk pesanan $kdOrders (kalau ada),
     * supaya admin yang sama selalu kembali ke transaksi draft-nya, bukan dibuatkan kode
     * baru.
     */
    protected function kodeDraftPenerimaanMilik(string $kdOrders, int $idAdmin): ?string
    {
        if ($kdOrders === '') {
            return null;
        }

        return $this->queryDraftPenerimaan($kdOrders)
            ->where('id_admin', $idAdmin)
            ->orderBy('id_dtrbmasuk')
            ->value('kd_trbmasuk');
    }
}
