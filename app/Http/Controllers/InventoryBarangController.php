<?php

namespace App\Http\Controllers;

use App\Models\JenisObat;
use App\Models\Product;
use App\Models\Satuan;
use App\Models\SatuanConversionLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class InventoryBarangController extends Controller
{
    /**
     * Modul "Item Barang" (module=barang), mengikuti
     * public/apotekberlian/masuk/modul/mod_barang/barang.php + aksi_barang.php.
     * Tidak diadaptasi: scan barcode kamera (kenyamanan tambahan, bukan CRUD inti),
     * submodul "Zat Aktif/Merk Obat" (module=zataktif, modul terpisah), link
     * "Kartu Stok" (modul terpisah belum diadaptasi), export Excel (bagian dari
     * grup Laporan, digerbang flag berbeda). CKEditor sendiri dipakai textarea biasa
     * untuk `indikasi`/`zataktif`/`dosis` (data lama yang sudah berisi HTML tetap
     * tampil apa adanya) -- KECUALI `ket_barang`, yang sejak 2026-09-15 memakai
     * CKEditor sungguhan (create.blade.php/edit.blade.php) karena field ini sekarang
     * ditampilkan sebagai "Deskripsi Produk" di halaman detail produk toko
     * (frontend.v_produk.detail), jadi format rapi lebih penting untuk kolom ini
     * dibanding kolom internal lain yang cuma dilihat admin.
     */
    public function index()
    {
        return view('inventory.barang.index', [
            'judul' => 'Inventory',
            'isPemilik' => Auth::guard('admin')->user()->isPemilik(),
            'jenisObatList' => JenisObat::orderBy('jenisobat')->get(),
            'belumLengkapCount' => $this->belumLengkapQuery()->count(),
        ]);
    }

    /**
     * Barang dengan stok > 0 tapi kolom "Komposisi dan Indikasi" (indikasi) masih
     * kosong -- dipakai untuk info + filter "Data belum lengkap" di halaman list.
     */
    private function belumLengkapQuery()
    {
        return $this->applyBelumLengkapFilter(Product::query());
    }

    private function applyBelumLengkapFilter($query)
    {
        return $query->where('stok_barang', '>', 0)
            ->where(function ($q) {
                $q->whereNull('indikasi')->orWhere('indikasi', '');
            });
    }

    /**
     * Endpoint AJAX server-side DataTables (pakai Yajra DataTables, sama seperti
     * controller admin lain di app ini), mengikuti data & kolom di barang-serverside.php.
     */
    public function data(Request $request)
    {
        $isPemilik = Auth::guard('admin')->user()->isPemilik();

        $query = Product::query()->select([
            'id_barang', 'kd_barang', 'nm_barang', 'stok_barang', 'sat_barang',
            'jenisobat', 'hrgsat_barang', 'hrgjual_barang', 'hrgjual_barang1',
            'hrgjual_barang2', 'zataktif', 'indikasi', 'updated_by',
        ]);

        if ($request->boolean('belum_lengkap')) {
            $this->applyBelumLengkapFilter($query);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('nm_barang', function ($row) {
                return e($row->nm_barang) . ' <span style="color:#666;">(' . e($row->kd_barang) . ')</span>';
            })
            ->editColumn('jenisobat', function ($row) {
                $value = trim((string) $row->jenisobat);
                $label = $value !== '' ? e($value) : '-';

                return $label . "<div class='mt-1'><button type='button' class='btn btn-xs btn-info btn-edit-jenisobat' data-id='{$row->id_barang}' data-value='" . e($value) . "'>Edit</button></div>";
            })
            ->editColumn('stok_barang', function ($row) {
                $stok = rtrim(rtrim(number_format((float) $row->stok_barang, 2, ',', '.'), '0'), ',');

                return $stok . ' ' . e($row->sat_barang);
            })
            ->editColumn('hrgjual_barang', function ($row) {
                $margin = $row->hrgsat_barang > 0 ? ($row->hrgjual_barang - $row->hrgsat_barang) / $row->hrgsat_barang : 0;
                $color = '#00bfff';
                if ($margin <= 0.2) {
                    $color = '#ff003f';
                } elseif ($margin <= 0.25) {
                    $color = '#f39c12';
                } elseif ($margin <= 0.3) {
                    $color = '#00ff3f';
                }

                return "<table class='mb-0' style='background-color:{$color}; color:#fff;'>
                    <tr><td><b>(R)</b></td><td>" . number_format($row->hrgjual_barang, 0, ',', '.') . '</td></tr>
                    <tr><td><b>(Re)</b></td><td>' . number_format($row->hrgjual_barang1, 0, ',', '.') . '</td></tr>
                    <tr><td><b>(Mp)</b></td><td>' . number_format($row->hrgjual_barang2, 0, ',', '.') . '</td></tr>
                </table>';
            })
            ->editColumn('zataktif', function ($row) {
                // Kolom ini historis berisi HTML (dulu diedit lewat CKEditor), jadi
                // ditampilkan apa adanya (dirender), bukan di-escape jadi teks tag mentah --
                // sama seperti legacy (`echo $r['zataktif']` tanpa htmlspecialchars).
                $display = (string) $row->zataktif;
                if ($row->updated_by) {
                    $display .= " <span style='color:#999; font-size:0.9em;'>(" . e($row->updated_by) . ')</span>';
                }

                $display .= "<div class='mt-1'><button type='button' class='btn btn-xs btn-info btn-edit-zataktif' data-id='{$row->id_barang}' data-value='" . e($row->zataktif) . "'>Edit</button></div>";

                // Dibatasi tinggi+scroll internal (bukan dibiarkan selebar isinya) -- entri yang
                // panjang sebelumnya membuat SELURUH tabel melebar jauh, mendorong kolom Aksi
                // (paling kanan) keluar layar sampai perlu scroll horizontal yang jauh untuk
                // menjangkaunya.
                return "<div style='max-width:280px; max-height:140px; overflow-y:auto;'>{$display}</div>";
            })
            ->editColumn('indikasi', function ($row) {
                $display = (string) $row->indikasi . "<div class='mt-1'><button type='button' class='btn btn-xs btn-info btn-edit-indikasi' data-id='{$row->id_barang}' data-value='" . e($row->indikasi) . "'>Edit</button></div>";

                return "<div style='max-width:320px; max-height:140px; overflow-y:auto;'>{$display}</div>";
            })
            ->addColumn('aksi', function ($row) use ($isPemilik) {
                if (!$isPemilik) {
                    return '';
                }

                // Hapus pakai <form><button type="submit"> + onsubmit="confirm(...)" native
                // (bukan type="button" + onclick="confirmDelete(...)" via SweetAlert) --
                // mengikuti pola yang sudah terbukti bekerja di InventoryTrkasirController/
                // InventoryOrdersController, dipakai lagi di sini setelah laporan "Hapus di
                // Data Barang tidak berfungsi" (popup SweetAlert muncul & dikonfirmasi, tapi
                // form tidak pernah ter-submit).
                $onsubmit = 'return confirm(\'Hapus barang ' . e($row->nm_barang) . '? Data yang dihapus tidak dapat dikembalikan.\')';

                return '<div class="dropdown">
                    <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">Aksi</button>
                    <div class="dropdown-menu p-2 shadow" style="min-width:160px;">
                        <a href="' . route('inventory.barang.edit', $row->id_barang) . '" class="btn btn-warning btn-sm w-100 mb-1">Edit</a>
                        <a href="' . route('inventory.barang.show', $row->id_barang) . '" class="btn btn-info btn-sm w-100 mb-1">Detail</a>
                        <a href="' . route('inventory.barang.print-barcode', $row->id_barang) . '" target="_blank" class="btn btn-primary btn-sm w-100 mb-1">Print Barcode</a>
                        <form action="' . route('inventory.barang.destroy', $row->id_barang) . '" method="POST" onsubmit="' . $onsubmit . '">
                            ' . csrf_field() . method_field('DELETE') . '
                            <button type="submit" class="btn btn-danger btn-sm w-100">Hapus</button>
                        </form>
                    </div>
                </div>';
            })
            ->rawColumns(['nm_barang', 'jenisobat', 'hrgjual_barang', 'zataktif', 'indikasi', 'aksi'])
            ->make(true);
    }

    public function create()
    {
        return view('inventory.barang.create', [
            'judul' => 'Inventory',
            'kodeBarang' => $this->nextKodeBarang(),
            'satuanList' => Satuan::orderBy('nm_satuan')->get(),
            'jenisObatList' => JenisObat::orderBy('jenisobat')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kd_barang' => 'nullable|string|max:20',
            'nm_barang' => 'required|string|max:100',
            'sat_barang' => 'required|string|max:15',
            'sat_grosir' => 'required|string|max:15',
            'jenisobat' => 'nullable|string|max:50',
            'konversi' => 'required|integer|min:0',
            'hrgsat_barang' => 'required|numeric|min:0',
            'hrgsat_grosir' => 'required|numeric|min:0',
            'hrgjual_barang' => 'required|numeric|min:0',
            'hrgjual_barang1' => 'required|numeric|min:0',
            'hrgjual_barang2' => 'required|numeric|min:0',
            'zataktif' => 'nullable|string|max:250',
            'indikasi' => 'nullable|string',
            'ket_barang' => 'nullable|string',
        ]);

        $kdBarang = trim((string) $request->input('kd_barang', ''));
        $yearMonth = now()->format('Ym');

        if ($kdBarang === '' || (strlen($kdBarang) === 10 && substr($kdBarang, 0, 6) === $yearMonth)) {
            $kdBarang = $this->nextKodeBarang();
        } elseif (Product::where('kd_barang', $kdBarang)->exists()) {
            return back()->withInput()->with('error', 'Kode Barang sudah ada!');
        }

        if (Product::where('nm_barang', $validated['nm_barang'])->exists()) {
            return back()->withInput()->with('error', 'Nama Barang sudah ada!');
        }

        Product::create([
            'kd_barang' => $kdBarang,
            'category_id' => 0,
            'nm_barang' => $validated['nm_barang'],
            'stok_barang' => 0,
            'stok_buffer' => 0,
            'stok_grosir' => 0,
            'sat_barang' => $validated['sat_barang'],
            'sat_grosir' => $validated['sat_grosir'],
            'jenisobat' => $validated['jenisobat'] ?? '',
            'konversi' => $validated['konversi'],
            'hna' => 0,
            'diskon' => 0,
            'hrgsat_barang' => $validated['hrgsat_barang'],
            'hrgsat_grosir' => $validated['hrgsat_grosir'],
            'hrgjual_barang' => $validated['hrgjual_barang'],
            'hrgjual_barang1' => $validated['hrgjual_barang1'],
            'hrgjual_barang2' => $validated['hrgjual_barang2'],
            'komisi' => 0,
            'zataktif' => $validated['zataktif'] ?? '',
            'indikasi' => $validated['indikasi'] ?? '',
            'ket_barang' => $validated['ket_barang'] ?? '',
            'dosis' => '',
            'waktu' => now(),
            't30' => 0,
            't60' => 0,
            'gr' => 0,
            'q30' => 0,
            'petugas' => '',
            'status' => 'active',
            'promosi' => 'standar',
            'tgl' => now()->toDateString(),
            'updated_by' => Auth::guard('admin')->user()->nama_lengkap,
        ]);

        return redirect()->route('inventory.barang.index')->with('success', 'Barang berhasil ditambahkan.');
    }

    public function edit(Product $barang)
    {
        return view('inventory.barang.edit', [
            'judul' => 'Inventory',
            'barang' => $barang,
            'satuanList' => Satuan::orderBy('nm_satuan')->get(),
            'jenisObatList' => JenisObat::orderBy('jenisobat')->get(),
        ]);
    }

    public function update(Request $request, Product $barang)
    {
        $validated = $request->validate([
            'nm_barang' => 'required|string|max:100',
            'sat_barang' => 'required|string|max:15',
            'sat_grosir' => 'required|string|max:15',
            'jenisobat' => 'nullable|string|max:50',
            'konversi' => 'required|integer|min:0',
            'hrgsat_barang' => 'required|numeric|min:0',
            'hrgsat_grosir' => 'required|numeric|min:0',
            'hrgjual_barang' => 'required|numeric|min:0',
            'hrgjual_barang1' => 'required|numeric|min:0',
            'hrgjual_barang2' => 'required|numeric|min:0',
            'zataktif' => 'nullable|string|max:250',
            'indikasi' => 'nullable|string',
            'ket_barang' => 'nullable|string',
            'dosis' => 'nullable|string|max:100',
        ]);

        if ($validated['sat_barang'] !== $barang->sat_barang) {
            $dipakai = $this->hitungPemakaianSatuan($barang);

            if ($dipakai['total'] > 0) {
                if (!Auth::guard('admin')->user()->isPemilik()) {
                    return back()->withInput()->with('error', 'Satuan tidak bisa diubah karena obat ini sudah digunakan dalam transaksi. Hanya pemilik yang bisa melakukan konversi satuan untuk barang yang sudah bertransaksi.');
                }

                if ((int) $barang->konversi < 1 || (int) $validated['konversi'] < 1) {
                    return back()->withInput()->with('error', 'Konversi lama maupun baru harus lebih besar dari 0 untuk mengonversi satuan barang yang sudah dipakai di transaksi.');
                }

                if (!$request->boolean('konfirmasi_konversi')) {
                    return view('inventory.barang.konfirmasi-satuan', [
                        'judul' => 'Inventory',
                        'barang' => $barang,
                        'form' => $validated,
                        'dipakai' => $dipakai,
                        'ratio' => $validated['konversi'] / $barang->konversi,
                    ]);
                }

                return $this->terapkanKonversiSatuan($barang, $validated);
            }
        }

        $barang->update([
            'nm_barang' => $validated['nm_barang'],
            'sat_barang' => $validated['sat_barang'],
            'sat_grosir' => $validated['sat_grosir'],
            'jenisobat' => $validated['jenisobat'] ?? '',
            'konversi' => $validated['konversi'],
            'hrgsat_barang' => $validated['hrgsat_barang'],
            'hrgsat_grosir' => $validated['hrgsat_grosir'],
            'hrgjual_barang' => $validated['hrgjual_barang'],
            'hrgjual_barang1' => $validated['hrgjual_barang1'],
            'hrgjual_barang2' => $validated['hrgjual_barang2'],
            'indikasi' => $validated['indikasi'] ?? '',
            'ket_barang' => $validated['ket_barang'] ?? '',
            'dosis' => $validated['dosis'] ?? '',
            'zataktif' => $validated['zataktif'] ?? '',
            'tgl' => now()->toDateString(),
            'waktu' => now(),
            'updated_by' => Auth::guard('admin')->user()->nama_lengkap,
        ]);

        return redirect()->route('inventory.barang.index')->with('success', 'Barang berhasil diperbarui.');
    }

    /**
     * Hitung berapa baris histori (trkasir_detail/trbmasuk_detail/batch) yang masih
     * merujuk ke satuan retail SAAT INI milik barang ini -- dipakai untuk menentukan
     * apakah perubahan sat_barang butuh alur konversi (lihat update()) atau boleh
     * langsung disimpan seperti field lain.
     */
    private function hitungPemakaianSatuan(Product $barang): array
    {
        $trkasir = DB::table('trkasir_detail')
            ->where('kd_barang', $barang->kd_barang)
            ->where('sat_dtrkasir', $barang->sat_barang)
            ->count();

        $trbmasuk = DB::table('trbmasuk_detail')
            ->where('kd_barang', $barang->kd_barang)
            ->where('sat_dtrbmasuk', $barang->sat_barang)
            ->count();

        $batch = DB::table('batch')
            ->where('kd_barang', $barang->kd_barang)
            ->where('satuan', $barang->sat_barang)
            ->count();

        return [
            'trkasir' => $trkasir,
            'trbmasuk' => $trbmasuk,
            'batch' => $batch,
            'total' => $trkasir + $trbmasuk + $batch,
        ];
    }

    /**
     * Konversi satuan retail barang yang sudah dipakai di histori transaksi (pemilik-only,
     * lihat update()). Semua baris lama di-snapshot dulu ke satuan_conversion_logs (supaya
     * bisa di-rollback manual kalau rasio yang diinput keliru), baru dieksekusi dalam satu
     * DB transaction:
     * - Kalau konversi TIDAK berubah: cuma label satuan (sat_barang/sat_dtrkasir/
     *   sat_dtrbmasuk/batch.satuan) yang diganti -- qty & harga tidak disentuh.
     * - Kalau konversi berubah: qty_dtrkasir/qty_dtrbmasuk/batch.qty di-skala kali rasio
     *   (konversi_baru/konversi_lama), dan harga per unit di tabel barang di-skala
     *   berlawanan arah (dibagi rasio) -- supaya nilai total tiap transaksi historis
     *   (hrgttl_dtrkasir/hrgttl_dtrbmasuk, yang TIDAK disentuh di sini) tetap sama persis
     *   seperti sebelum konversi.
     */
    private function terapkanKonversiSatuan(Product $barang, array $validated)
    {
        $satuanLama = $barang->sat_barang;
        $satuanBaru = $validated['sat_barang'];
        $konversiLama = (int) $barang->konversi;
        $konversiBaru = (int) $validated['konversi'];
        $ratio = $konversiBaru / $konversiLama;
        $konversiBerubah = $konversiBaru !== $konversiLama;

        DB::transaction(function () use ($barang, $validated, $satuanLama, $satuanBaru, $konversiLama, $konversiBaru, $ratio, $konversiBerubah) {
            $trkasirRows = DB::table('trkasir_detail')
                ->where('kd_barang', $barang->kd_barang)
                ->where('sat_dtrkasir', $satuanLama)
                ->select('id_dtrkasir', 'qty_dtrkasir', 'sat_dtrkasir', 'hrgjual_dtrkasir', 'modal')
                ->get();

            $trbmasukRows = DB::table('trbmasuk_detail')
                ->where('kd_barang', $barang->kd_barang)
                ->where('sat_dtrbmasuk', $satuanLama)
                ->select('id_dtrbmasuk', 'qty_dtrbmasuk', 'sat_dtrbmasuk', 'konversi')
                ->get();

            $batchRows = DB::table('batch')
                ->where('kd_barang', $barang->kd_barang)
                ->where('satuan', $satuanLama)
                ->select('id_batch', 'qty', 'satuan')
                ->get();

            SatuanConversionLog::create([
                'id_barang' => $barang->id_barang,
                'kd_barang' => $barang->kd_barang,
                'nm_barang' => $barang->nm_barang,
                'satuan_lama' => $satuanLama,
                'satuan_baru' => $satuanBaru,
                'konversi_lama' => $konversiLama,
                'konversi_baru' => $konversiBaru,
                'jumlah_trkasir_detail' => $trkasirRows->count(),
                'jumlah_trbmasuk_detail' => $trbmasukRows->count(),
                'jumlah_batch' => $batchRows->count(),
                'snapshot_barang' => [
                    'sat_barang' => $barang->sat_barang,
                    'konversi' => $barang->konversi,
                    'hrgsat_barang' => $barang->hrgsat_barang,
                    'hrgjual_barang' => $barang->hrgjual_barang,
                    'hrgjual_barang1' => $barang->hrgjual_barang1,
                    'hrgjual_barang2' => $barang->hrgjual_barang2,
                    'stok_barang' => $barang->stok_barang,
                    'stok_buffer' => $barang->stok_buffer,
                ],
                'snapshot_trkasir_detail' => $trkasirRows->toArray(),
                'snapshot_trbmasuk_detail' => $trbmasukRows->toArray(),
                'snapshot_batch' => $batchRows->toArray(),
                'id_admin' => Auth::guard('admin')->id(),
                'nama_admin' => Auth::guard('admin')->user()->nama_lengkap,
                'created_at' => now(),
            ]);

            // Tabel `batch` (dan sebagian baris trkasir_detail/trbmasuk_detail) punya
            // `exp_date = '0000-00-00'` peninggalan data lama. `batch` tidak punya index di
            // kd_barang, jadi UPDATE multi-baris di bawah ini full-table-scan dan MariaDB
            // (mode NO_ZERO_DATE) menolaknya walau exp_date sendiri tidak ikut diubah --
            // longgarkan sql_mode SESI INI saja untuk 3 UPDATE massal ini, lalu kembalikan
            // persis seperti semula (data tanggal lama tidak disentuh/"diperbaiki").
            $sqlModeAsal = DB::selectOne('SELECT @@sql_mode AS mode')->mode;
            DB::statement("SET sql_mode = ''");

            if ($konversiBerubah) {
                $ratioSql = sprintf('%.10F', $ratio);

                // hrgjual_dtrkasir/modal WAJIB ikut dibagi rasio, bukan cuma qty_dtrkasir --
                // hrgttl_dtrkasir (dan profit) TIDAK disentuh di sini supaya tetap sama persis
                // seperti sebelumnya, tapi kolom2 itu DIHITUNG ULANG dari qty*hrgjual setiap kali
                // baris ini diedit lagi (lihat detailUpdateQty() di InventoryTrkasirController) --
                // kalau cuma qty yang diskalakan, hasil hitung ulang itu jadi salah (laba rugi
                // meleset) karena harga per unit masih mengacu ke satuan lama. Sudah diverifikasi
                // di 8 sampel acak: qty_dtrkasir * hrgjual_dtrkasir (dikurangi disc%) = hrgttl_dtrkasir
                // selalu cocok persis -- jadi aman dibagi rasio yang sama.
                DB::table('trkasir_detail')
                    ->where('kd_barang', $barang->kd_barang)
                    ->where('sat_dtrkasir', $satuanLama)
                    ->update([
                        'qty_dtrkasir' => DB::raw('qty_dtrkasir * ' . $ratioSql),
                        'sat_dtrkasir' => $satuanBaru,
                        'hrgjual_dtrkasir' => DB::raw('hrgjual_dtrkasir / ' . $ratioSql),
                        'modal' => DB::raw('modal / ' . $ratioSql),
                    ]);

                // trbmasuk_detail SENGAJA beda dari trkasir_detail: hnasat_dtrbmasuk/
                // hrgsat_dtrbmasuk/hrgjual_dtrbmasuk dipakai per SATUAN GROSIR (box), bukan per
                // retail -- terverifikasi lewat sampel acak, hrgttl_dtrbmasuk = qty_grosir *
                // hrgsat_dtrbmasuk (BUKAN qty_dtrbmasuk * hrgsat_dtrbmasuk) begitu konversi>1.
                // Karena harga per box itu tidak berubah walau konversi retail-nya diubah (boxnya
                // sama, cuma dianggap berisi berapa retail yang beda), kolom harga ini TIDAK
                // ikut di-skala -- hanya qty_dtrbmasuk (hitungan retail) & konversi yang berubah.
                DB::table('trbmasuk_detail')
                    ->where('kd_barang', $barang->kd_barang)
                    ->where('sat_dtrbmasuk', $satuanLama)
                    ->update([
                        'qty_dtrbmasuk' => DB::raw('qty_dtrbmasuk * ' . $ratioSql),
                        'sat_dtrbmasuk' => $satuanBaru,
                        'konversi' => $konversiBaru,
                    ]);

                DB::table('batch')
                    ->where('kd_barang', $barang->kd_barang)
                    ->where('satuan', $satuanLama)
                    ->update([
                        'qty' => DB::raw('qty * ' . $ratioSql),
                        'satuan' => $satuanBaru,
                    ]);
            } else {
                DB::table('trkasir_detail')
                    ->where('kd_barang', $barang->kd_barang)
                    ->where('sat_dtrkasir', $satuanLama)
                    ->update(['sat_dtrkasir' => $satuanBaru]);

                DB::table('trbmasuk_detail')
                    ->where('kd_barang', $barang->kd_barang)
                    ->where('sat_dtrbmasuk', $satuanLama)
                    ->update(['sat_dtrbmasuk' => $satuanBaru]);

                DB::table('batch')
                    ->where('kd_barang', $barang->kd_barang)
                    ->where('satuan', $satuanLama)
                    ->update(['satuan' => $satuanBaru]);
            }

            DB::statement('SET sql_mode = ' . DB::getPdo()->quote($sqlModeAsal));

            $barang->update([
                'nm_barang' => $validated['nm_barang'],
                'sat_barang' => $satuanBaru,
                'sat_grosir' => $validated['sat_grosir'],
                'jenisobat' => $validated['jenisobat'] ?? '',
                'konversi' => $konversiBaru,
                'hrgsat_barang' => $konversiBerubah ? $barang->hrgsat_barang / $ratio : $validated['hrgsat_barang'],
                'hrgsat_grosir' => $validated['hrgsat_grosir'],
                'hrgjual_barang' => $konversiBerubah ? $barang->hrgjual_barang / $ratio : $validated['hrgjual_barang'],
                'hrgjual_barang1' => $konversiBerubah ? $barang->hrgjual_barang1 / $ratio : $validated['hrgjual_barang1'],
                'hrgjual_barang2' => $konversiBerubah ? $barang->hrgjual_barang2 / $ratio : $validated['hrgjual_barang2'],
                // stok_barang/stok_buffer adalah KUANTITAS (seperti qty_dtrkasir dkk), jadi
                // dikali rasio -- BUKAN dibagi seperti harga -- supaya jumlah stok fisik yang
                // sama tetap benar ketika dihitung ulang dalam satuan baru.
                'stok_barang' => $konversiBerubah ? $barang->stok_barang * $ratio : $barang->stok_barang,
                'stok_buffer' => $konversiBerubah ? $barang->stok_buffer * $ratio : $barang->stok_buffer,
                'indikasi' => $validated['indikasi'] ?? '',
                'ket_barang' => $validated['ket_barang'] ?? '',
                'dosis' => $validated['dosis'] ?? '',
                'zataktif' => $validated['zataktif'] ?? '',
                'tgl' => now()->toDateString(),
                'waktu' => now(),
                'updated_by' => Auth::guard('admin')->user()->nama_lengkap,
            ]);
        });

        return redirect()->route('inventory.barang.index')
            ->with('success', "Satuan berhasil diubah dari {$satuanLama} ke {$satuanBaru}" . ($konversiBerubah ? " (rasio konversi x{$ratio})." : '.') . ' Histori transaksi telah disesuaikan otomatis.');
    }

    public function destroy(Product $barang)
    {
        $barang->delete();

        return redirect()->route('inventory.barang.index')->with('success', 'Barang berhasil dihapus.');
    }

    public function show(Product $barang)
    {
        return view('inventory.barang.show', [
            'judul' => 'Inventory',
            'barang' => $barang,
        ]);
    }

    /**
     * Update inline Komposisi dan Indikasi (AJAX), mengikuti act=update_indikasi.
     */
    public function updateIndikasi(Request $request, Product $barang)
    {
        $barang->update(['indikasi' => (string) $request->input('indikasi', '')]);

        return response('OK');
    }

    /**
     * Update inline Zat Aktif (AJAX), mengikuti act=update_zataktif.
     */
    public function updateZataktif(Request $request, Product $barang)
    {
        $barang->update(['zataktif' => (string) $request->input('zataktif', '')]);

        return response('OK');
    }

    /**
     * Update inline Rak Obat (AJAX), mengikuti act=update_jenisobat.
     */
    public function updateJenisobat(Request $request, Product $barang)
    {
        $jenisobat = trim((string) $request->input('jenisobat', ''));

        if ($jenisobat !== '' && !JenisObat::where('jenisobat', $jenisobat)->exists()) {
            return response('Pilihan Rak Obat tidak valid', 400);
        }

        $barang->update(['jenisobat' => $jenisobat]);

        return response('OK');
    }

    /**
     * Cetak label barcode, mengikuti print_barcode.php (browser-print + JsBarcode,
     * ganti generator gambar GD di sisi server).
     */
    public function printBarcode(Request $request, Product $barang)
    {
        $qty = (int) $request->query('qty', 1);
        if ($qty < 1) {
            $qty = 1;
        }
        if ($qty > 500) {
            $qty = 500;
        }

        return view('inventory.barang.print-barcode', [
            'barang' => $barang,
            'qty' => $qty,
        ]);
    }

    /**
     * Nomor kode barang otomatis YYYYMM + 4 digit urut, mengikuti get_kode()
     * di configurasi/fungsi_indotgl.php.
     */
    private function nextKodeBarang(): string
    {
        $yearMonth = now()->format('Ym');

        $last = Product::where('kd_barang', 'like', $yearMonth . '%')
            ->orderByDesc('kd_barang')
            ->value('kd_barang');

        if ($last) {
            $lastSeq = (int) substr((string) $last, -4);

            return $yearMonth . str_pad($lastSeq + 1, 4, '0', STR_PAD_LEFT);
        }

        return $yearMonth . '0001';
    }
}
