<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\Trkasir;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryPelangganController extends Controller
{
    /**
     * Modul "Pelanggan" (module=pelanggan): data master pelanggan saja,
     * mengikuti public/apotekberlian/masuk/modul/mod_pelanggan/pelanggan.php
     * (kasus default/tambah/edit). Fitur riwayat/swamedikasi/poin di modul
     * legacy tersebut adalah modul terpisah dan belum diadaptasi di sini.
     */
    public function index()
    {
        $pelanggan = Pelanggan::orderBy('id_pelanggan')->get();

        // Total pembelian per pelanggan dari seluruh transaksi kasir (trkasir),
        // bukan dari relasi Eloquent supaya cukup 1 query agregat untuk semua
        // baris, bukan N+1 per pelanggan.
        $totalPembelian = Trkasir::select('id_pelanggan', DB::raw('SUM(ttl_trkasir) as total'))
            ->groupBy('id_pelanggan')
            ->pluck('total', 'id_pelanggan');

        return view('inventory.pelanggan.index', [
            'judul' => 'Inventory',
            'pelanggan' => $pelanggan,
            'totalPembelian' => $totalPembelian,
        ]);
    }

    /**
     * Detail item yang pernah dibeli pelanggan ini, dipanggil lewat AJAX dari
     * modal saat angka Pembelian di tabel Data Pelanggan diklik. Digabung per
     * kd_barang + tanggal transaksi (bukan dirangkum lintas semua transaksi)
     * supaya "tanggal pembelian" tetap bermakna satu baris satu tanggal --
     * kalau item yang sama dibeli lagi di hari lain, muncul sebagai baris
     * terpisah. Harga yang ditampilkan adalah rata-rata harga efektif
     * (total/qty) per tanggal tsb supaya tetap sesuai nominal transaksi riil.
     */
    public function pembelian(Pelanggan $pelanggan)
    {
        $items = DB::table('trkasir')
            ->join('trkasir_detail', 'trkasir_detail.kd_trkasir', '=', 'trkasir.kd_trkasir')
            ->where('trkasir.id_pelanggan', $pelanggan->id_pelanggan)
            ->groupBy('trkasir.tgl_trkasir', 'trkasir_detail.kd_barang', 'trkasir_detail.nmbrg_dtrkasir')
            ->select([
                'trkasir.tgl_trkasir',
                'trkasir_detail.kd_barang',
                'trkasir_detail.nmbrg_dtrkasir as nama_item',
                DB::raw('SUM(trkasir_detail.qty_dtrkasir) as qty'),
                DB::raw('SUM(trkasir_detail.hrgttl_dtrkasir) as total'),
            ])
            ->orderByDesc('trkasir.tgl_trkasir')
            ->orderByDesc('total')
            ->get()
            ->map(function ($row) {
                return [
                    'tanggal' => \Carbon\Carbon::parse($row->tgl_trkasir)->format('d-m-Y'),
                    'nama_item' => $row->nama_item,
                    'harga' => $row->qty > 0 ? $row->total / $row->qty : 0,
                    'qty' => (float) $row->qty,
                    'total' => (float) $row->total,
                ];
            });

        return response()->json([
            'nm_pelanggan' => $pelanggan->nm_pelanggan,
            'items' => $items,
            'grand_total' => $items->sum('total'),
        ]);
    }

    public function create()
    {
        return view('inventory.pelanggan.create', [
            'judul' => 'Inventory',
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nm_pelanggan' => 'required|string|max:100',
            'jenis_kelamin' => 'required|in:PRIA,WANITA',
            'tanggal_lahir' => 'nullable|date',
            'tlp_pelanggan' => 'nullable|string|max:30',
            'alamat_pelanggan' => 'nullable|string',
            'ket_pelanggan' => 'nullable|string',
        ]);

        Pelanggan::create(array_merge($validated, [
            'tlp_pelanggan' => $validated['tlp_pelanggan'] ?? '',
            'alamat_pelanggan' => $validated['alamat_pelanggan'] ?? '',
            'ket_pelanggan' => $validated['ket_pelanggan'] ?? '',
            'unit' => 1,
            'total_poin' => 0,
        ]));

        return redirect()->route('inventory.pelanggan.index')->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function edit(Pelanggan $pelanggan)
    {
        return view('inventory.pelanggan.edit', [
            'judul' => 'Inventory',
            'pelanggan' => $pelanggan,
        ]);
    }

    public function update(Request $request, Pelanggan $pelanggan)
    {
        $validated = $request->validate([
            'nm_pelanggan' => 'required|string|max:100',
            'jenis_kelamin' => 'required|in:PRIA,WANITA',
            'tanggal_lahir' => 'nullable|date',
            'tlp_pelanggan' => 'nullable|string|max:30',
            'alamat_pelanggan' => 'nullable|string',
            'ket_pelanggan' => 'nullable|string',
        ]);

        $pelanggan->update(array_merge($validated, [
            'tlp_pelanggan' => $validated['tlp_pelanggan'] ?? '',
            'alamat_pelanggan' => $validated['alamat_pelanggan'] ?? '',
            'ket_pelanggan' => $validated['ket_pelanggan'] ?? '',
        ]));

        return redirect()->route('inventory.pelanggan.index')->with('success', 'Pelanggan berhasil diperbarui.');
    }

    public function destroy(Pelanggan $pelanggan)
    {
        // Sama seperti dropdown Aksi di legacy (pelanggan_serverside.php): tombol HAPUS
        // hanya muncul untuk akun pemilik. Ditegakkan di server juga, bukan cuma di UI.
        abort_unless(Auth::guard('admin')->user()?->isPemilik(), 403, 'Hanya akun pemilik yang dapat menghapus pelanggan.');

        $pelanggan->delete();

        return redirect()->route('inventory.pelanggan.index')->with('success', 'Pelanggan berhasil dihapus.');
    }
}
