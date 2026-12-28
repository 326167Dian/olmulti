@extends('inventory.layouts.app')

@section('header', 'Penjualan per Rak Obat')

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">
                Penjualan per Rak/Jenis Obat Shift {{ $shiftLabel }} Tanggal {{ $tglAwal }} s/d {{ $tglAkhir }} -- Petugas: {{ $petugasNama }}
            </h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th class="text-center">No</th>
                            <th class="text-center">Rak/Jenis Obat</th>
                            <th class="text-center">Deskripsi</th>
                            <th class="text-center">Qty Terjual</th>
                            <th class="text-center">Total Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $i => $row)
                            <tr>
                                <td>{{ $i + 1 }}</td>
                                <td>{{ $row->jenisobat ?? 'TANPA RAK' }}</td>
                                <td>{{ $row->ket }}</td>
                                <td class="text-center">{{ $row->qty_total }}</td>
                                <td class="text-end">{{ number_format($row->total_harga, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">Tidak ada transaksi pada rentang tanggal/shift ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-center">GRAND TOTAL</th>
                            <th class="text-center">{{ $grandTotalQty }}</th>
                            <th class="text-end">{{ number_format($grandTotalOmzet, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
