@extends('inventory.layouts.app')

@section('header', 'Stok Kritis')

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">HASIL SPLIT PESANAN PER SUPPLIER</h3>
        </div>
        <div class="card-body table-responsive">
            <p>
                Item yang dicentang sudah dikelompokkan menjadi <strong>{{ count($hasil) }} draft surat pesanan</strong>,
                satu per supplier. Buka tiap draft di bawah untuk melengkapi (tanggal, DP, dll) lalu klik
                <strong>Simpan Transaksi</strong> satu per satu.
            </p>

            <table class="table table-bordered table-striped">
                <thead>
                    <tr class="text-center">
                        <th>No</th>
                        <th>Supplier</th>
                        <th>Jumlah Item</th>
                        <th class="text-end">Perkiraan Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($hasil as $i => $h)
                        <tr>
                            <td class="text-center">{{ $i + 1 }}</td>
                            <td>{{ $h['nm_supplier'] }}</td>
                            <td class="text-center">{{ $h['jumlah_item'] }}</td>
                            <td class="text-end">{{ number_format($h['total'], 0, ',', '.') }}</td>
                            <td class="text-center">
                                <a class="btn btn-success btn-sm"
                                   href="{{ route('inventory.orders.create', ['kd_trbmasuk' => $h['kode'], 'id_supplier' => $h['id_supplier']]) }}"
                                   target="_blank">Buka &amp; Lengkapi</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="text-center">
        <a class="btn btn-secondary" href="{{ route('inventory.stok-kritis.estimasi') }}">KEMBALI KE ESTIMASI</a>
        <a class="btn btn-primary" href="{{ route('inventory.orders.index') }}">LIHAT DAFTAR PESANAN</a>
    </div>
@endsection
