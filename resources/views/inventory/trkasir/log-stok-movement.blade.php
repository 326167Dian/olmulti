@extends('inventory.layouts.app')

@section('header', 'Log Perubahan Stok (Semua Sumber)')

@section('content')
    <a class="btn btn-sm btn-secondary mb-3" href="{{ route('inventory.trkasir.index') }}">Kembali</a>

    <div class="alert alert-info">
        Mencatat SETIAP perubahan stok barang, dari modul manapun (kasir, barang masuk, stok opname,
        tombol/cron SINKRONISASI) -- termasuk perubahan yang sama sekali tidak lewat aplikasi ini
        (lewat SQL langsung/phpMyAdmin), yang akan tampil berlabel
        <span class="badge bg-danger">TANPA_SUMBER_LANGSUNG_DB</span>.
    </div>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-auto">
            <input type="text" name="cari" value="{{ $cari }}" class="form-control form-control-sm"
                   placeholder="Cari kode/nama barang atau kode transaksi">
        </div>
        <div class="col-auto">
            <select name="modul_sumber" class="form-select form-select-sm">
                <option value="">Semua modul sumber</option>
                @foreach ($daftarModul as $m)
                    <option value="{{ $m }}" @selected($modulSumber === $m)>{{ $m }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-sm btn-primary">Filter</button>
            <a href="{{ route('inventory.trkasir.log-stok') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-condensed table-bordered table-striped table-hover">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th class="text-center">Kode Barang</th>
                    <th>Nama Barang</th>
                    <th class="text-center">Stok Sebelum</th>
                    <th class="text-center">Stok Sesudah</th>
                    <th class="text-center">Selisih</th>
                    <th>Modul Sumber</th>
                    <th>Kode Transaksi</th>
                    <th>Admin</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $r)
                    <tr class="{{ $r->modul_sumber === 'TANPA_SUMBER_LANGSUNG_DB' ? 'table-danger' : '' }}">
                        <td>{{ $r->waktu->format('Y-m-d H:i:s') }}</td>
                        <td class="text-center">{{ $r->kd_barang }}</td>
                        <td>{{ $r->nm_barang }}</td>
                        <td class="text-center">{{ $r->stok_sebelum }}</td>
                        <td class="text-center">{{ $r->stok_sesudah }}</td>
                        <td class="text-center {{ $r->selisih < 0 ? 'text-danger' : 'text-success' }}">
                            {{ $r->selisih > 0 ? '+' : '' }}{{ $r->selisih }}
                        </td>
                        <td>
                            @if ($r->modul_sumber === 'TANPA_SUMBER_LANGSUNG_DB')
                                <span class="badge bg-danger">{{ $r->modul_sumber }}</span>
                            @else
                                <span class="badge bg-secondary">{{ $r->modul_sumber }}</span>
                            @endif
                        </td>
                        <td>{{ $r->kd_transaksi }}</td>
                        <td>{{ $r->id_admin ? ($adminNames[$r->id_admin] ?? ('id_admin ' . $r->id_admin)) : '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center">Belum ada log perubahan stok.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $logs->links() }}
@endsection
