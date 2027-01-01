@extends('inventory.layouts.app')

@section('header', 'Laporan Komisi Pegawai')

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Detail Komisi {{ $petugas }} dari tanggal {{ $tglAwal }} s/d {{ $tglAkhir }}</h3>
            <a class="btn btn-sm btn-outline-secondary float-end" target="_blank"
                href="{{ route('inventory.lapkomisi.detail.cetak', ['id' => request('id'), 'tgl_awal' => $tglAwal, 'tgl_akhir' => $tglAkhir]) }}">
                Cetak
            </a>
        </div>
        <div class="card-body table-responsive">
            <table id="tabel-detail" class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th width="30" class="text-center">No</th>
                        <th class="text-center">Tanggal</th>
                        <th class="text-center">No. Transaksi</th>
                        <th class="text-center">Nama Produk</th>
                        <th class="text-center">Jumlah</th>
                        <th class="text-center">Nilai Komisi</th>
                        <th class="text-center">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $i => $r)
                        <tr>
                            <td width="30">{{ $i + 1 }}</td>
                            <td class="text-center">{{ \Illuminate\Support\Carbon::parse($r->tgl_trkasir)->translatedFormat('d-m-Y') }}</td>
                            <td class="text-center">{{ $r->kd_trkasir }}</td>
                            <td>{{ $r->nmbrg_dtrkasir }}</td>
                            <td class="text-center">{{ $r->qty_dtrkasir }}</td>
                            <td class="text-right">Rp. {{ number_format((float) $r->komisi, 0, ',', '.') }}</td>
                            <td class="text-right">Rp. {{ number_format((float) $r->ttl_komisi, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center">Tidak ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot style="font-weight:bold; background-color:aqua; font-size:large;">
                    <tr>
                        <td colspan="6" class="text-right">Total Komisi Produk</td>
                        <td class="text-right">Rp. {{ number_format($total, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('#tabel-detail').DataTable({ order: [] });
    });
</script>
@endpush
