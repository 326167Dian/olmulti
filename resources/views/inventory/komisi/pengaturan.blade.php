@extends('inventory.layouts.app')

@section('header', 'Pengaturan Komisi')

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Pengaturan Minimal Omzet Komisi Produk</h3>
        </div>
        <div class="card-body">
            <a class="btn btn-sm btn-secondary mb-3" href="{{ route('inventory.komisi.index') }}">Kembali</a>

            <p>
                Komisi Produk (nilai komisi per item di tabel Komisi Pegawai) hanya akan tampil dan
                ikut dijumlahkan secara otomatis ke Slip Gaji kalau total omzet (penjualan) SELURUH
                APOTEK pada bulan/periode slip tersebut sama dengan atau lebih besar dari nilai
                Minimal Omzet di bawah ini. Kalau omzet apotek di bawah nilai ini, Komisi Produk
                SEMUA petugas tidak dihitung untuk periode tersebut, walaupun nilainya banyak.
                Syarat ini berdasarkan omzet toko secara keseluruhan, bukan omzet masing-masing
                petugas. Pengaturan ini tidak memengaruhi Komisi Global.
            </p>

            <form method="POST" action="{{ route('inventory.komisi.pengaturan-update') }}" class="row g-2 align-items-end">
                @csrf
                @method('PUT')
                <div class="col-md-4">
                    <label>Minimal Omzet (Rp)</label>
                    <input type="number" min="0" step="1" name="omzet_minimal_komisi" class="form-control" required
                        value="{{ old('omzet_minimal_komisi', (int) $omzetMinimal) }}">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>

            <p class="mt-3">Minimal Omzet yang aktif saat ini = Rp {{ number_format($omzetMinimal, 0, ',', '.') }}</p>
        </div>
    </div>
@endsection
