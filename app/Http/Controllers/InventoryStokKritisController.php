<?php

namespace App\Http\Controllers;

use App\Models\BarangSupplier;
use App\Models\Kdbm;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\SupplierOrderDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InventoryStokKritisController extends Controller
{
    /**
     * Modul "Stok Kritis" (grup Inventory, flag admin `stok_kritis`), mengikuti
     * `mod_lapstok/stok_kritis.php` -- BEDA dari modul "Nilai Stok & Traffic Barang"
     * (flag `mstok`, sudah diporting) meski berbagi folder legacy `mod_lapstok/` dan
     * bahkan berbagi KOLOM CACHE YANG SAMA di tabel `barang` (`t30`/`q30`).
     *
     * **Overlap kolom cache dengan modul `mstok`, bukan bug port ini:** tombol
     * "PROSES ANALISA DATA" di sini (act=kritis30) menulis ulang `barang.t30`/`q30`
     * untuk SEMUA barang (tanpa syarat pernah diterima via trbmasuk_detail), rentang
     * tanggal sama [hari ini - 30, hari ini] -- BEDA dari `mstok`'s "PROSES UPDATE
     * DATABASE" yang membatasi hanya barang yang pernah muncul di trbmasuk_detail
     * DAN juga menulis t60/gr (kolom yang modul ini sama sekali tidak sentuh).
     * Menjalankan salah satu tombol bisa "menimpa" hasil tombol yang lain untuk
     * barang yang sama -- kondisi yang sudah ada di aplikasi legacy sendiri (dua
     * file berbeda menulis ke kolom yang sama dengan cakupan berbeda), diikuti apa
     * adanya, bukan disatukan.
     *
     * Query `kritis30` legacy SUDAH efisien (1 statement UPDATE...JOIN, bukan loop
     * PHP per item) -- diporting langsung tanpa perlu optimasi N+1 seperti modul
     * `mstok` kemarin.
     *
     * **Optimasi kecil ditambahkan (bukan diminta eksplisit, tapi sejalan):**
     * legacy `tampil30`/`over30` melakukan `SELECT * FROM barang` (~5000 baris)
     * lalu memfilter kriteria kritis/overstok satu-per-satu di PHP dengan sebuah
     * `while` loop -- di-porting dengan filter kriteria langsung di `WHERE` SQL,
     * jadi hanya baris yang benar-benar relevan yang pernah diambil dari database.
     *
     * **Fitur "ADD TO ORDER" (act=orders, aksi_simpan_orders.php) TIDAK dibangun
     * ulang sebagai form terpisah** -- legacy sendiri mendaur ulang endpoint modul
     * Pesan Barang (`mod_orders/aksi_orders.php`, `simpandetail_tbm.php`, dst) untuk
     * melanjutkan draft yang sama persis. Di sini: memilih item + klik "ADD TO
     * ORDER" langsung insert baris `ordersdetail` ke kode draft `kdbm` terbuka milik
     * admin ini (logika sama persis dengan `InventoryOrdersController::resolveOpenKode()`,
     * diduplikasi secara sengaja -- bukan diekstrak jadi service baru, mengikuti pola
     * duplikasi terkontrol yang sudah dipakai di modul lain seperti item-search
     * Trbmasuk vs Orders) lalu redirect ke `inventory.orders.create` yang SUDAH
     * membaca kode draft terbuka yang sama -- pengguna melanjutkan mengisi
     * form pemesanan yang sudah ada dan teruji, bukan form duplikat.
     *
     * **Picker Supplier di halaman Estimasi TIDAK diporting** -- legacy menangkap
     * `$_POST['id_supplier']` dari modal pemilihan supplier tapi TIDAK PERNAH benar-benar
     * memakainya di mana pun dalam `aksi_simpan_orders.php` (tidak disimpan ke tabel apa
     * pun di titik ini -- supplier sungguhan baru diisi belakangan di form Pesan Barang
     * itu sendiri). UI modal itu murni dekoratif/tidak berfungsi di legacy, jadi tidak
     * direplikasi -- pemilihan supplier tetap terjadi, hanya di layar berikutnya
     * (form Pesan Barang) yang memang sudah punya picker supplier sendiri.
     *
     * **Supplier di sini bersifat OPSIONAL (2026-10-31), bukan wajib** -- kalau admin
     * mencentang barang tapi belum (atau tidak mau) memilih supplier per baris, JS
     * (lihat estimasi.blade.php) menawarkan dialog 2 opsi: lanjut tanpa supplier
     * (langsung submit, `id_supplier` dikosongkan) atau perbaiki input dulu (dialog
     * ditutup, submit dibatalkan). `addToOrder()` menerima `id_supplier` kosong --
     * validasi "supplier ini jual barang ini" hanya jalan kalau `id_supplier` diisi.
     */
    public function index()
    {
        return view('inventory.stok-kritis.index', ['judul' => 'Inventory']);
    }

    /** Ports act=kritis30 -- refresh cache barang.t30/q30 untuk SEMUA barang. */
    public function recompute()
    {
        $today = now()->toDateString();
        $tglAwal30 = now()->copy()->subDays(30)->toDateString();

        DB::statement('
            UPDATE barang b
            LEFT JOIN (
                SELECT td.kd_barang, COUNT(*) AS t30, COALESCE(SUM(td.qty_dtrkasir), 0) AS q30
                FROM trkasir_detail td
                JOIN trkasir t ON t.kd_trkasir = td.kd_trkasir
                WHERE t.tgl_trkasir BETWEEN ? AND ?
                GROUP BY td.kd_barang
            ) s ON s.kd_barang = b.kd_barang
            SET b.t30 = COALESCE(s.t30, 0),
                b.q30 = COALESCE(s.q30, 0)
        ', [$tglAwal30, $today]);

        return redirect()->route('inventory.stok-kritis.estimasi')->with('success', 'Analisa T30/Q30 berhasil diperbarui.');
    }

    /** Ports act=tampil30 -- Estimasi Stok Kritis (t30>0 dan stok <= 25% dari t30). */
    public function estimasi()
    {
        $rows = Product::query()
            ->where('t30', '>', 0)
            ->whereRaw('stok_barang <= (0.25 * t30)')
            ->orderBy('nm_barang')
            ->get(['id_barang', 'kd_barang', 'nm_barang', 'jenisobat', 'stok_barang', 'sat_barang', 't30', 'q30']);

        // Opsi supplier per baris (dropdown "Supplier" di samping kolom Nama Barang)
        // HANYA diambil dari barang_supplier -- supplier yang belum pernah tercatat
        // menjual barang apa pun ke apotek ini tidak akan muncul di dropdown mana pun.
        $supplierOptions = DB::table('barang_supplier as bs')
            ->join('supplier as s', 's.id_supplier', '=', 'bs.id_supplier')
            ->whereIn('bs.id_barang', $rows->pluck('id_barang'))
            ->orderBy('s.nm_supplier')
            ->get(['bs.id_barang', 's.id_supplier', 's.nm_supplier'])
            ->groupBy('id_barang');

        $rows = $rows->map(function ($barang) use ($supplierOptions) {
            $barang->sfc_max30 = (float) $barang->t30 - (float) $barang->stok_barang;
            $barang->sfc_max_week = round(((float) $barang->q30 - (float) $barang->stok_barang) / 4);
            [$barang->kategori_label, $barang->kategori_color] = $this->kategori((int) $barang->t30);
            $barang->supplier_options = $supplierOptions->get($barang->id_barang, collect());

            return $barang;
        });

        return view('inventory.stok-kritis.estimasi', [
            'judul' => 'Inventory',
            'rows' => $rows,
        ]);
    }

    /** Ports act=over30 -- Overstok (t30>=0 dan stok > 2x q30). */
    public function overstok()
    {
        $rows = Product::query()
            ->where('t30', '>=', 0)
            ->whereRaw('stok_barang > (2 * q30)')
            ->orderBy('nm_barang')
            ->get(['id_barang', 'kd_barang', 'nm_barang', 'jenisobat', 'stok_barang', 'sat_barang', 't30', 'q30'])
            ->map(function ($barang) {
                $barang->on_t = (float) $barang->stok_barang - (float) $barang->t30;
                [$barang->kategori_label, $barang->kategori_color] = $this->kategori((int) $barang->t30);

                return $barang;
            });

        return view('inventory.stok-kritis.overstok', [
            'judul' => 'Inventory',
            'rows' => $rows,
        ]);
    }

    /** Ports mod_laporan/cetak_stokkritis.php -- Excel, kriteria sama dengan estimasi(). */
    public function estimasiExcel()
    {
        $rows = Product::query()
            ->where('t30', '>', 0)
            ->whereRaw('stok_barang <= (0.25 * t30)')
            ->orderBy('nm_barang')
            ->get(['nm_barang', 'stok_barang', 'sat_barang', 't30', 'q30'])
            ->map(function ($barang) {
                $barang->sfc_max30 = (float) $barang->t30 - (float) $barang->stok_barang;
                $barang->sfc_max_week = round(((float) $barang->q30 - (float) $barang->stok_barang) / 4);
                [$barang->kategori_label] = $this->kategori((int) $barang->t30);

                return $barang;
            });

        $admin = Auth::guard('admin')->user();

        return response()->view('inventory.stok-kritis.estimasi-excel', [
            'rows' => $rows,
            'printedBy' => $admin->nama_lengkap ?? '',
        ], 200, [
            'Content-Type' => 'application/vnd-ms-excel',
            'Content-Disposition' => 'attachment; filename="Data_barang.xls"',
        ]);
    }

    /** Ports aksi_simpan_orders.php -- bulk tambah item terpilih ke draft Pesan Barang. */
    public function addToOrder(Request $request)
    {
        $validated = $request->validate([
            'kd_barang' => 'required|array|min:1',
            'kd_barang.*' => 'string|exists:barang,kd_barang',
            // Satu surat pesanan hanya untuk satu supplier -- kalau dipilih per baris
            // di halaman Estimasi (dropdown Supplier), semua baris tercentang wajib
            // sepakat 1 supplier yang sama (divalidasi di JS, lihat estimasi.blade.php).
            // TAPI supplier di sini OPSIONAL -- kalau admin belum/tidak mau memilih
            // distributor di layar ini, dia tetap boleh lanjut: item masuk ke draft
            // Pesan Barang tanpa supplier terpasang, lalu dipilih sendiri di form itu
            // (yang memang sudah punya picker supplier sendiri -- lihat catatan kelas).
            'id_supplier' => 'nullable|integer|exists:supplier,id_supplier',
        ]);

        $barangList = Product::whereIn('kd_barang', $validated['kd_barang'])->get()->keyBy('kd_barang');

        foreach ($validated['kd_barang'] as $kdBarang) {
            $barang = $barangList->get($kdBarang);
            if (!$barang || (float) $barang->konversi <= 0) {
                return back()->withErrors(['kd_barang' => 'Konversi harus lebih besar dari 0 untuk item ' . ($barang->nm_barang ?? $kdBarang) . '.']);
            }
            if (!empty($validated['id_supplier']) && !BarangSupplier::where('id_supplier', $validated['id_supplier'])->where('id_barang', $barang->id_barang)->exists()) {
                return back()->withErrors(['id_supplier' => 'Supplier terpilih tidak terdaftar menjual barang ' . $barang->nm_barang . '.']);
            }
        }

        $admin = Auth::guard('admin')->user();

        DB::transaction(function () use ($validated, $barangList, $admin) {
            $kode = $this->resolveOpenOrderKode($admin->id_admin);

            foreach ($validated['kd_barang'] as $kdBarang) {
                $this->buatBarisOrderDetail($barangList->get($kdBarang), $kode);
            }
        });

        return redirect()->route('inventory.orders.create', array_filter(['id_supplier' => $validated['id_supplier'] ?? null]))
            ->with('success', 'Item berhasil ditambahkan ke draft pesanan.');
    }

    /** Duplikasi sengaja dari InventoryOrdersController::resolveOpenKode() -- lihat catatan kelas. */
    private function resolveOpenOrderKode(int $idAdmin): string
    {
        $existing = Kdbm::where('id_admin', $idAdmin)
            ->where('id_resto', 'pesan')
            ->where('stt_kdbm', 'ON')
            ->first();

        if ($existing) {
            return $existing->kd_trbmasuk;
        }

        $kode = $this->kodeOrderBaru();

        Kdbm::create(['kd_trbmasuk' => $kode, 'id_resto' => 'pesan', 'id_admin' => $idAdmin]);

        return $kode;
    }

    /**
     * Pesan ke BEBERAPA supplier sekaligus dari Estimasi Stok Kritis (fitur baru,
     * 2026-12) -- BEDA dari addToOrder() di atas yang menggabung 1 draft terbuka
     * ("ON" di `kdbm`, tunggal per admin). Di sini tiap kelompok supplier dapat
     * KODE SENDIRI dan baris `kdbm`-nya sengaja memakai status 'SPL' (bukan 'ON')
     * supaya TIDAK pernah kepilih oleh resolveOpenOrderKode()/resolveOpenKode()
     * (keduanya hanya mencari status 'ON') -- jadi tombol "(F4) Tambah Pesanan"
     * biasa tidak terganggu sama sekali oleh draft-draft hasil split ini, dan bisa
     * ada banyak baris 'SPL' aktif bersamaan untuk admin yang sama tanpa ambigu.
     * Setiap draft TETAP harus dibuka manual satu-satu lewat InventoryOrdersController
     * ::create(?kd_trbmasuk=) untuk dilengkapi header (tanggal, DP, dst) dan benar-benar
     * "Simpan Transaksi" sendiri -- method ini HANYA menyiapkan baris detail (ordersdetail)
     * + penanda kepemilikan di kdbm, tidak pernah membuat baris `orders` (header).
     *
     * Supplier WAJIB diisi untuk setiap baris tercentang di jalur ini (beda dari
     * addToOrder() yang membolehkan supplier kosong) -- tanpa itu tidak ada kunci
     * untuk mengelompokkan baris ke surat pesanan mana.
     */
    public function splitToOrders(Request $request)
    {
        $validated = $request->validate([
            'kd_barang' => 'required|array|min:1',
            'kd_barang.*' => 'string|exists:barang,kd_barang',
            'supplier_map' => 'required|array',
            'supplier_map.*' => 'nullable|integer',
        ]);

        $kdBarangList = $validated['kd_barang'];
        $supplierMap = $validated['supplier_map'];

        $barangList = Product::whereIn('kd_barang', $kdBarangList)->get()->keyBy('kd_barang');
        $supplierIds = [];

        foreach ($kdBarangList as $kdBarang) {
            $barang = $barangList->get($kdBarang);
            if (!$barang || (float) $barang->konversi <= 0) {
                return back()->withErrors(['kd_barang' => 'Konversi harus lebih besar dari 0 untuk item ' . ($barang->nm_barang ?? $kdBarang) . '.']);
            }

            $idSupplier = $supplierMap[$kdBarang] ?? null;
            if (empty($idSupplier)) {
                return back()->withErrors(['supplier_map' => 'Supplier wajib dipilih untuk semua barang yang dicentang: ' . $barang->nm_barang . ' belum punya supplier.']);
            }
            if (!Supplier::where('id_supplier', $idSupplier)->exists()) {
                return back()->withErrors(['supplier_map' => 'Supplier tidak valid untuk barang ' . $barang->nm_barang . '.']);
            }
            if (!BarangSupplier::where('id_supplier', $idSupplier)->where('id_barang', $barang->id_barang)->exists()) {
                return back()->withErrors(['supplier_map' => 'Supplier terpilih tidak terdaftar menjual barang ' . $barang->nm_barang . '.']);
            }

            $supplierIds[$kdBarang] = (int) $idSupplier;
        }

        $grup = [];
        foreach ($kdBarangList as $kdBarang) {
            $grup[$supplierIds[$kdBarang]][] = $kdBarang;
        }

        $admin = Auth::guard('admin')->user();
        $hasil = [];

        DB::transaction(function () use ($grup, $barangList, $admin, &$hasil) {
            foreach ($grup as $idSupplier => $kdBarangGrup) {
                $kode = $this->kodeOrderBaru();
                Kdbm::create([
                    'kd_trbmasuk' => $kode,
                    'id_resto' => 'pesan',
                    'id_admin' => $admin->id_admin,
                    'stt_kdbm' => 'SPL',
                ]);

                $total = 0;
                foreach ($kdBarangGrup as $kdBarang) {
                    $total += $this->buatBarisOrderDetail($barangList->get($kdBarang), $kode);
                }

                $supplier = Supplier::find($idSupplier);
                $hasil[] = [
                    'kode' => $kode,
                    'id_supplier' => $idSupplier,
                    'nm_supplier' => $supplier->nm_supplier ?? '-',
                    'jumlah_item' => count($kdBarangGrup),
                    'total' => $total,
                ];
            }
        });

        return view('inventory.stok-kritis.split-hasil', [
            'judul' => 'Inventory',
            'hasil' => $hasil,
        ]);
    }

    /** Insert 1 baris ordersdetail untuk $barang di bawah $kode, kembalikan hrgttl_dtrbmasuk-nya. */
    private function buatBarisOrderDetail(Product $barang, string $kode): float
    {
        $qtyRetail = (float) $barang->t30 - (float) $barang->stok_barang;
        $konversi = (float) $barang->konversi;
        $hrgttl = (float) $barang->hrgsat_barang * $qtyRetail;

        SupplierOrderDetail::create([
            'kd_trbmasuk' => $kode,
            'id_barang' => $barang->id_barang,
            'kd_barang' => $barang->kd_barang,
            'nmbrg_dtrbmasuk' => $barang->nm_barang,
            'qty_dtrbmasuk' => $qtyRetail,
            'sat_dtrbmasuk' => $barang->sat_barang,
            'hrgsat_dtrbmasuk' => $barang->hrgsat_barang,
            'hrgjual_dtrbmasuk' => $barang->hrgjual_barang,
            'hnasat_dtrbmasuk' => $barang->hna,
            'hrgttl_dtrbmasuk' => $hrgttl,
            'konversi' => $konversi,
            'satgrosir_dtrbmasuk' => $barang->sat_grosir,
            'qtygrosir_dtrbmasuk' => $qtyRetail / $konversi,
            'diskon' => 0,
            'no_batch' => '',
        ]);

        return $hrgttl;
    }

    /** Kode transaksi baru yang dijamin unik, aman dipanggil berkali-kali dalam 1 request (splitToOrders). */
    private function kodeOrderBaru(): string
    {
        $tambahanDetik = 0;
        do {
            $kode = 'ORD-' . now()->addSeconds($tambahanDetik)->format('dmyhis');
            $tambahanDetik++;
        } while (Kdbm::where('kd_trbmasuk', $kode)->exists());

        return $kode;
    }

    /** @return array{0: string, 1: string} [label, warna] -- sama seperti bucket mstok. */
    private function kategori(int $t30): array
    {
        if ($t30 <= 0) {
            return ['MACET', '#dd4b39'];
        }
        if ($t30 <= 5) {
            return ['SLOW', '#f39c12'];
        }
        if ($t30 <= 10) {
            return ['LANCAR', '#00a65a'];
        }

        return ['LAKU', '#00c0ef'];
    }
}
