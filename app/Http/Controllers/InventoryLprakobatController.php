<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\TrkasirDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class InventoryLprakobatController extends Controller
{
    /**
     * Modul "Laporan > Penjualan per Rak Obat" (flag admin BARU `lprakobat`,
     * migration add_lprakobat_flag_to_admin_table) -- fitur baru, bukan porting
     * dari legacy. Mengelompokkan total penjualan (qty & omzet) per rak/jenis
     * obat (tabel jenis_obat, lihat halaman Data Master > Jenis Obat & Rak
     * Obat dan model JenisObat) pada rentang tanggal + shift + petugas
     * tertentu -- konsep filternya sama persis dengan Laporan > Penjualan
     * (lihat InventoryLpkasirController).
     *
     * Rak/jenis obat tiap baris diambil dari barang.jenisobat lewat
     * trkasir_detail.id_barang (FK yang benar2 dipakai relasi
     * TrkasirDetail::barang()), BUKAN trkasir_detail.kd_barang yang cuma
     * nilai denormalisasi hasil catatan transaksi. Baris yang barangnya
     * sudah terhapus (id_barang tidak lagi cocok) atau belum pernah diisi
     * jenisobat dikelompokkan ke "Tanpa Rak" supaya tetap ikut ke grand
     * total, bukan hilang diam-diam dari laporan.
     */
    public function index()
    {
        return view('inventory.lprakobat.index', [
            'judul' => 'Inventory',
            'petugasList' => Admin::bukanAkunMysifa()->orderBy('nama_lengkap')->get(['id_admin', 'nama_lengkap']),
        ]);
    }

    public function tampil(Request $request)
    {
        $validated = $this->validateFilter($request);
        $shiftArr = $this->resolveShiftArray((int) $validated['shift']);
        $idUser = $validated['id_user'] ?? null;

        $rows = $this->aggregateByRak($validated['tgl_awal'], $validated['tgl_akhir'], $shiftArr, $idUser);

        return view('inventory.lprakobat.tampil', [
            'judul' => 'Inventory',
            'rows' => $rows,
            'grandTotalQty' => $rows->sum('qty_total'),
            'grandTotalOmzet' => $rows->sum('total_harga'),
            'shiftLabel' => $validated['shift'] < 4 ? $validated['shift'] : implode(',', $shiftArr),
            'petugasNama' => $idUser ? optional(Admin::find($idUser))->nama_lengkap : 'Semua Petugas',
            'tglAwal' => $validated['tgl_awal'],
            'tglAkhir' => $validated['tgl_akhir'],
        ]);
    }

    public function excel(Request $request)
    {
        $validated = $this->validateFilter($request);
        $shiftArr = $this->resolveShiftArray((int) $validated['shift']);
        $idUser = $validated['id_user'] ?? null;

        $rows = $this->aggregateByRak($validated['tgl_awal'], $validated['tgl_akhir'], $shiftArr, $idUser);

        return response()->view('inventory.lprakobat.excel', [
            'rows' => $rows,
            'grandTotalQty' => $rows->sum('qty_total'),
            'grandTotalOmzet' => $rows->sum('total_harga'),
            'shiftLabel' => $validated['shift'] < 4 ? $validated['shift'] : implode(',', $shiftArr),
            'tglAwal' => $validated['tgl_awal'],
            'tglAkhir' => $validated['tgl_akhir'],
        ], 200, [
            'Content-Type' => 'application/vnd-ms-excel',
            'Content-Disposition' => 'attachment; filename="Laporan_penjualan_per_rak_obat.xls"',
        ]);
    }

    /** @return Collection agregat per rak/jenis obat (jenisobat, ket, qty_total, total_harga) */
    private function aggregateByRak(string $tglAwal, string $tglAkhir, array $shiftArr, ?int $idUser = null): Collection
    {
        return TrkasirDetail::query()
            ->join('trkasir', 'trkasir.kd_trkasir', '=', 'trkasir_detail.kd_trkasir')
            ->leftJoin('barang', 'barang.id_barang', '=', 'trkasir_detail.id_barang')
            ->leftJoin('jenis_obat', 'jenis_obat.jenisobat', '=', 'barang.jenisobat')
            ->whereIn('trkasir.shift', $shiftArr)
            ->whereBetween('trkasir.tgl_trkasir', [$tglAwal, $tglAkhir])
            ->when($idUser, fn ($q) => $q->where('trkasir.id_user', $idUser))
            ->groupBy('barang.jenisobat', 'jenis_obat.ket')
            ->orderByRaw('SUM(trkasir_detail.hrgttl_dtrkasir) DESC')
            ->selectRaw('
                barang.jenisobat as jenisobat, jenis_obat.ket,
                SUM(trkasir_detail.qty_dtrkasir) as qty_total,
                SUM(trkasir_detail.hrgttl_dtrkasir) as total_harga
            ')
            ->get();
    }

    private function validateFilter(Request $request): array
    {
        return $request->validate([
            'tgl_awal' => 'required|date',
            'tgl_akhir' => 'required|date',
            'shift' => 'required|integer|min:1|max:4',
            'id_user' => 'nullable|integer|exists:admin,id_admin',
        ]);
    }

    /** @return int[] */
    private function resolveShiftArray(int $shift): array
    {
        return $shift < 4 ? [$shift] : [1, 2, 3];
    }
}
