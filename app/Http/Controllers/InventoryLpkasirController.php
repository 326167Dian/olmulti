<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\CaraBayar;
use App\Models\Trkasir;
use App\Models\TrkasirDetail;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InventoryLpkasirController extends Controller
{
    /**
     * Modul "Penjualan" (grup Laporan, flag admin `lpkasir`), mengikuti
     * public/apotekberlian/masuk/modul/mod_lappenjualan/lappenjualan.php (form filter +
     * act=view) dan lappenjualan_excel.php (export Excel). BEDA dari modul transaksi
     * Penjualan/Kasir (`tpk`) -- ini murni laporan baca-saja atas trkasir/trkasir_detail
     * pada rentang tanggal + shift + petugas tertentu, digerbang flag admin terpisah.
     *
     * `act=view` legacy TIDAK memakai FPDF sama sekali (beda dari lpitem/lpbrgmasuk) --
     * hanya halaman HTML biasa yang dibuka di tab baru (form target="_blank"), jadi di
     * sini diporting sebagai halaman Blade biasa (dibuka via GET + target=_blank, bukan
     * POST -- ini laporan baca-saja, mengikuti konvensi GET-untuk-baca yang sudah
     * dipakai di seluruh port ini), bukan PDF. `mod_laporan/cetak_penjualan.php`
     * (satu-satunya file FPDF yang namanya mirip) dikonfirmasi dead code -- tidak ada
     * link ke sana di mana pun -- tidak diporting.
     *
     * Filter shift mengikuti legacy persis: 1=Pagi, 2=Sore, 3=Malam, 4=Semua Shift
     * (khusus untuk laporan ini -- bukan berarti tabel `namashift` benar-benar punya 3
     * shift, modul Buka/Tutup Kasir sendiri cuma mengenal Pagi/Sore; filter di sini
     * murni nilai kolom `trkasir.shift`, independen dari `namashift`).
     *
     * Filter Petugas ditambahkan 2026-09-05 -- salinan lokal berkas legacy ini ternyata
     * sudah usang (dikonfirmasi pengguna langsung dari tangkapan layar aplikasi produksi
     * yang sudah punya dropdown "PETUGAS", default "ALL", di antara Tanggal Akhir dan
     * SHIFT). Karena berkas sumber yang mutakhir tidak tersedia untuk dibaca, field ini
     * disimpulkan mengacu ke `trkasir.id_user` (Petugas Pelayanan) -- konsep "petugas"
     * yang sudah dipakai konsisten di seluruh modul Penjualan/Kasir (atribusi komisi,
     * dsb), dan levelnya (per transaksi, bukan per baris) cocok dengan struktur laporan
     * ini yang memang menampilkan satu blok per transaksi. Filter diterapkan di SEMUA
     * agregat (tampil/excel/breakdown cara bayar) supaya grand total selalu konsisten
     * dengan data yang ditampilkan, sama seperti filter shift.
     */
    public function index()
    {
        return view('inventory.lpkasir.index', [
            'judul' => 'Inventory',
            'petugasList' => Admin::bukanAkunMysifa()->orderBy('nama_lengkap')->get(['id_admin', 'nama_lengkap']),
        ]);
    }

    /**
     * Rincian per transaksi + ringkasan per cara bayar + grand total, mengikuti
     * act=view.
     */
    public function tampil(Request $request)
    {
        $validated = $this->validateFilter($request);
        $shiftArr = $this->resolveShiftArray((int) $validated['shift']);
        $idUser = $validated['id_user'] ?? null;

        $transaksi = Trkasir::whereIn('shift', $shiftArr)
            ->whereBetween('tgl_trkasir', [$validated['tgl_awal'], $validated['tgl_akhir']])
            ->when($idUser, fn ($q) => $q->where('id_user', $idUser))
            ->with(['detail', 'caraBayar'])
            ->orderBy('id_trkasir')
            ->get()
            ->map(function ($trx) {
                $subtotal = $trx->detail->sum('hrgttl_dtrkasir');

                $trx->subtotal = $subtotal;
                $trx->diskon = $subtotal - $trx->ttl_trkasir;

                return $trx;
            });

        [$breakdown, $grandTotal] = $this->hitungBreakdownCarabayar($shiftArr, $validated['tgl_awal'], $validated['tgl_akhir'], $idUser);

        return view('inventory.lpkasir.tampil', [
            'judul' => 'Inventory',
            'transaksi' => $transaksi,
            'breakdown' => $breakdown,
            'grandTotal' => $grandTotal,
            'shiftLabel' => $validated['shift'] < 4 ? $validated['shift'] : implode(',', $shiftArr),
            'petugasNama' => $idUser ? optional(Admin::find($idUser))->nama_lengkap : 'Semua Petugas',
            'tglAwal' => $validated['tgl_awal'],
            'tglAkhir' => $validated['tgl_akhir'],
        ]);
    }

    /**
     * "Tampil PDF" -- skema data SAMA PERSIS dengan excel() (agregat per kd_barang +
     * ringkasan per cara bayar + grand total), cuma dirender sebagai PDF (FPDF) alih-alih
     * HTML berkop .xls, mengikuti konvensi cetak() di controller laporan lain (mis.
     * InventoryLpbrgmasukController). Ditambahkan 2027-01-01 atas permintaan pengguna.
     */
    public function cetak(Request $request)
    {
        $validated = $this->validateFilter($request);
        $shiftArr = $this->resolveShiftArray((int) $validated['shift']);
        $idUser = $validated['id_user'] ?? null;

        $rows = $this->aggregateByBarang($validated['tgl_awal'], $validated['tgl_akhir'], $shiftArr, $idUser);

        [$breakdown, $grandTotal] = $this->hitungBreakdownCarabayar($shiftArr, $validated['tgl_awal'], $validated['tgl_akhir'], $idUser);

        $shiftLabel = $validated['shift'] < 4 ? $validated['shift'] : implode(',', $shiftArr);

        $pdf = $this->buildCetakPdf($rows, $breakdown, $grandTotal, $shiftLabel, $validated['tgl_awal'], $validated['tgl_akhir']);

        return response($pdf->Output('S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="Laporan-Data-Penjualan.pdf"',
        ]);
    }

    private function buildCetakPdf($rows, $breakdown, float $grandTotal, $shiftLabel, string $tglAwal, string $tglAkhir): \FPDF
    {
        $pdf = new \FPDF('P', 'cm', 'A4');
        $pdf->SetMargins(1, 1, 1);
        $pdf->AliasNbPages();
        $pdf->AddPage();

        $admin = Auth::guard('admin')->user();

        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell(18.5, 0.7, 'LAPORAN DATA PENJUALAN', 0, 1, 'L');
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(9, 0.5, 'Tanggal Cetak : ' . now()->format('d-m-Y H:i:s'), 0, 0, 'L');
        $pdf->Cell(9, 0.5, 'Dicetak Oleh : ' . $admin->nama_lengkap, 0, 1, 'L');
        $pdf->Cell(9, 0.5, 'Periode : ' . $this->tglIndo($tglAwal) . ' - ' . $this->tglIndo($tglAkhir), 0, 1, 'L');
        $pdf->Ln(0.5);

        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell(1, 0.7, 'No', 1, 0, 'C');
        $pdf->Cell(3.5, 0.7, 'Kode Barang', 1, 0, 'L');
        $pdf->Cell(8, 0.7, 'Nama Barang', 1, 0, 'L');
        $pdf->Cell(2, 0.7, 'Qty', 1, 0, 'C');
        $pdf->Cell(2, 0.7, 'Satuan', 1, 0, 'C');
        $pdf->Cell(2, 0.7, 'Total', 1, 1, 'R');
        $pdf->SetFont('Arial', '', 8);

        foreach ($rows as $i => $row) {
            $pdf->Cell(1, 0.5, (string) ($i + 1), 1, 0, 'C');
            $pdf->Cell(3.5, 0.5, (string) $row->kd_barang, 1, 0, 'L');
            $pdf->Cell(8, 0.5, (string) $row->nmbrg_dtrkasir, 1, 0, 'L');
            $pdf->Cell(2, 0.5, (string) $row->qty_total, 1, 0, 'C');
            $pdf->Cell(2, 0.5, (string) $row->sat_dtrkasir, 1, 0, 'C');
            $pdf->Cell(2, 0.5, $this->formatRupiah($row->total_harga), 1, 1, 'R');
        }

        $pdf->Ln(0.5);
        $pdf->SetFont('Arial', 'B', 9);
        foreach ($breakdown as $b) {
            $pdf->Cell(18.5, 0.6, 'Pembayaran ' . $b['nm_carabayar'] . ' : Rp. ' . $this->formatRupiah($b['total']), 0, 1, 'L');
        }

        $pdf->Ln(0.3);
        $pdf->SetFont('Arial', 'B', 13);
        $pdf->Cell(18.5, 0.8, 'GRAND TOTAL PENJUALAN SHIFT ' . $shiftLabel . ' : Rp. ' . $this->formatRupiah($grandTotal), 0, 1, 'L');

        return $pdf;
    }

    /**
     * Export Excel -- BEDA bentuk dari act=view: bukan per-transaksi, tapi diagregasi
     * per kd_barang di seluruh rentang tanggal (mengikuti GROUP BY kd_barang legacy),
     * plus ringkasan per cara bayar + grand total yang sama.
     */
    public function excel(Request $request)
    {
        $validated = $this->validateFilter($request);
        $shiftArr = $this->resolveShiftArray((int) $validated['shift']);
        $idUser = $validated['id_user'] ?? null;

        $rows = $this->aggregateByBarang($validated['tgl_awal'], $validated['tgl_akhir'], $shiftArr, $idUser);

        [$breakdown, $grandTotal] = $this->hitungBreakdownCarabayar($shiftArr, $validated['tgl_awal'], $validated['tgl_akhir'], $idUser);

        return response()->view('inventory.lpkasir.excel', [
            'rows' => $rows,
            'breakdown' => $breakdown,
            'grandTotal' => $grandTotal,
            'shiftLabel' => $validated['shift'] < 4 ? $validated['shift'] : implode(',', $shiftArr),
        ], 200, [
            'Content-Type' => 'application/vnd-ms-excel',
            'Content-Disposition' => 'attachment; filename="Laporan_data_penjualan.xls"',
        ]);
    }

    /**
     * "Perbandingan Penjualan" -- item barang terjual pada 2 rentang tanggal bebas
     * (mis. rentang hari yang sama di bulan berbeda) ditampilkan berdampingan,
     * masing-masing setengah layar. Agregasi per kd_barang sama persis seperti
     * excel() di atas, tapi lintas SEMUA shift & petugas (murni perbandingan
     * jumlah/nilai item terjual, bukan rincian transaksi/cara bayar).
     */
    public function perbandingan(Request $request)
    {
        $validated = $request->validate([
            'tgl_awal_1' => 'required|date',
            'tgl_akhir_1' => 'required|date|after_or_equal:tgl_awal_1',
            'tgl_awal_2' => 'required|date',
            'tgl_akhir_2' => 'required|date|after_or_equal:tgl_awal_2',
        ]);

        $periode1 = $this->aggregateByBarang($validated['tgl_awal_1'], $validated['tgl_akhir_1']);
        $periode2 = $this->aggregateByBarang($validated['tgl_awal_2'], $validated['tgl_akhir_2']);
        $totalPeriode1 = $periode1->sum('total_harga');
        $totalPeriode2 = $periode2->sum('total_harga');
        $labelPeriode1 = $this->formatRentangTanggal($validated['tgl_awal_1'], $validated['tgl_akhir_1']);
        $labelPeriode2 = $this->formatRentangTanggal($validated['tgl_awal_2'], $validated['tgl_akhir_2']);

        // Barang yang ada di periode beromzet LEBIH BESAR tapi sama sekali tidak
        // terjual di periode beromzet lebih kecil -- bukan sekadar "qty lebih
        // banyak", tapi kd_barang-nya tidak muncul sama sekali di periode lain.
        if ($totalPeriode1 === $totalPeriode2) {
            $barangEksklusif = collect();
            $labelOmzetBesar = null;
        } elseif ($totalPeriode1 > $totalPeriode2) {
            $barangEksklusif = $this->barangTidakAdaDi($periode1, $periode2);
            $labelOmzetBesar = $labelPeriode1;
        } else {
            $barangEksklusif = $this->barangTidakAdaDi($periode2, $periode1);
            $labelOmzetBesar = $labelPeriode2;
        }

        return view('inventory.lpkasir.perbandingan', [
            'periode1' => $periode1,
            'periode2' => $periode2,
            'totalPeriode1' => $totalPeriode1,
            'totalPeriode2' => $totalPeriode2,
            'labelPeriode1' => $labelPeriode1,
            'labelPeriode2' => $labelPeriode2,
            'barangEksklusif' => $barangEksklusif,
            'labelOmzetBesar' => $labelOmzetBesar,
        ]);
    }

    /** Baris di $dariPeriode yang kd_barang-nya tidak muncul sama sekali di $dibandingkanDengan. */
    private function barangTidakAdaDi($dariPeriode, $dibandingkanDengan)
    {
        $kdBarangLain = $dibandingkanDengan->pluck('kd_barang')->all();

        return $dariPeriode->reject(fn ($row) => in_array($row->kd_barang, $kdBarangLain, true))->values();
    }

    private function formatRentangTanggal(string $tglAwal, string $tglAkhir): string
    {
        return Carbon::parse($tglAwal)->translatedFormat('d F Y') . ' s/d ' . Carbon::parse($tglAkhir)->translatedFormat('d F Y');
    }

    /** @return \Illuminate\Support\Collection agregat per kd_barang (kd_barang, nmbrg_dtrkasir, sat_dtrkasir, qty_total, total_harga) */
    private function aggregateByBarang(string $tglAwal, string $tglAkhir, ?array $shiftArr = null, ?int $idUser = null)
    {
        return TrkasirDetail::query()
            ->join('trkasir', 'trkasir.kd_trkasir', '=', 'trkasir_detail.kd_trkasir')
            ->when($shiftArr, fn ($q) => $q->whereIn('trkasir.shift', $shiftArr))
            ->whereBetween('trkasir.tgl_trkasir', [$tglAwal, $tglAkhir])
            ->when($idUser, fn ($q) => $q->where('trkasir.id_user', $idUser))
            ->groupBy('trkasir_detail.kd_barang', 'trkasir_detail.nmbrg_dtrkasir', 'trkasir_detail.sat_dtrkasir')
            ->orderBy('trkasir_detail.nmbrg_dtrkasir')
            ->selectRaw('trkasir_detail.kd_barang, trkasir_detail.nmbrg_dtrkasir, trkasir_detail.sat_dtrkasir,
                SUM(trkasir_detail.qty_dtrkasir) as qty_total, SUM(trkasir_detail.hrgttl_dtrkasir) as total_harga')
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

    /** @return array{0: \Illuminate\Support\Collection, 1: float} */
    private function hitungBreakdownCarabayar(array $shiftArr, string $tglAwal, string $tglAkhir, ?int $idUser = null): array
    {
        $breakdown = CaraBayar::orderBy('urutan')->get()->map(function ($cb) use ($shiftArr, $tglAwal, $tglAkhir, $idUser) {
            $total = (float) Trkasir::whereIn('shift', $shiftArr)
                ->whereBetween('tgl_trkasir', [$tglAwal, $tglAkhir])
                ->where('id_carabayar', $cb->id_carabayar)
                ->when($idUser, fn ($q) => $q->where('id_user', $idUser))
                ->sum('ttl_trkasir');

            return ['nm_carabayar' => $cb->nm_carabayar, 'total' => $total];
        });

        return [$breakdown, $breakdown->sum('total')];
    }

    private function tglIndo(string $tanggal): string
    {
        $bulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return substr($tanggal, 8, 2) . ' ' . ($bulan[(int) substr($tanggal, 5, 2)] ?? '') . ' ' . substr($tanggal, 0, 4);
    }

    private function formatRupiah($angka): string
    {
        if ($angka === null || $angka === '') {
            return '0';
        }

        return number_format((float) $angka, 0, ',', '.');
    }
}
