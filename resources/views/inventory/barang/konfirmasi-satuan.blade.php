@extends('inventory.layouts.app')

@section('header', 'Konfirmasi Konversi Satuan')

@section('content')
    @php
        $konversiBerubah = (int) $form['konversi'] !== (int) $barang->konversi;
    @endphp
    <div class="card card-primary">
        <div class="card-header">
            <h3 class="card-title">Konfirmasi Perubahan Satuan</h3>
        </div>
        <div class="card-body">
            <div class="alert alert-warning">
                <b>{{ $barang->nm_barang }}</b> ({{ $barang->kd_barang }}) sudah dipakai di
                <b>{{ $dipakai['trkasir'] }}</b> baris transaksi kasir,
                <b>{{ $dipakai['trbmasuk'] }}</b> baris barang masuk, dan
                <b>{{ $dipakai['batch'] }}</b> baris batch stok dengan satuan <b>{{ $barang->sat_barang }}</b>.
                Melanjutkan akan mengubah semua baris tersebut sekaligus.
            </div>

            <table class="table table-bordered w-auto">
                <tr>
                    <th>Satuan</th>
                    <td>{{ $barang->sat_barang }}</td>
                    <td>&rarr;</td>
                    <td>{{ $form['sat_barang'] }}</td>
                </tr>
                <tr>
                    <th>Konversi</th>
                    <td>{{ $barang->konversi }}</td>
                    <td>&rarr;</td>
                    <td>{{ $form['konversi'] }}</td>
                </tr>
                @if ($konversiBerubah)
                    <tr>
                        <th>Rasio</th>
                        <td colspan="3">x{{ rtrim(rtrim(number_format($ratio, 6, '.', ''), '0'), '.') }}
                            (qty histori dikalikan rasio ini, harga per satuan di tabel barang dibagi rasio ini)</td>
                    </tr>
                    <tr>
                        <th>Harga Beli Retail</th>
                        <td>{{ number_format($barang->hrgsat_barang, 0, ',', '.') }}</td>
                        <td>&rarr;</td>
                        <td>{{ number_format($barang->hrgsat_barang / $ratio, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th>Harga Jual Reguler</th>
                        <td>{{ number_format($barang->hrgjual_barang, 0, ',', '.') }}</td>
                        <td>&rarr;</td>
                        <td>{{ number_format($barang->hrgjual_barang / $ratio, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th>Harga Jual Resep</th>
                        <td>{{ number_format($barang->hrgjual_barang1, 0, ',', '.') }}</td>
                        <td>&rarr;</td>
                        <td>{{ number_format($barang->hrgjual_barang1 / $ratio, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th>Harga Jual Marketplace</th>
                        <td>{{ number_format($barang->hrgjual_barang2, 0, ',', '.') }}</td>
                        <td>&rarr;</td>
                        <td>{{ number_format($barang->hrgjual_barang2 / $ratio, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <th>Stok Saat Ini</th>
                        <td>{{ number_format($barang->stok_barang, 2, ',', '.') }} {{ $barang->sat_barang }}</td>
                        <td>&rarr;</td>
                        <td>{{ number_format($barang->stok_barang * $ratio, 2, ',', '.') }} {{ $form['sat_barang'] }}</td>
                    </tr>
                @else
                    <tr>
                        <td colspan="4">Konversi tidak berubah &mdash; hanya label satuan yang diganti, qty dan harga tidak disentuh.</td>
                    </tr>
                @endif
            </table>

            <p>Data lama sebelum konversi akan disimpan di log <code>satuan_conversion_logs</code> sehingga bisa dipulihkan manual kalau ada kesalahan.</p>

            <form action="{{ route('inventory.barang.update', $barang->id_barang) }}" method="POST">
                @csrf
                @method('PUT')
                <input type="hidden" name="konfirmasi_konversi" value="1">
                @foreach ($form as $key => $value)
                    @if (!is_null($value))
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <a href="{{ route('inventory.barang.edit', $barang->id_barang) }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-danger">Ya, Konversi Sekarang</button>
            </form>
        </div>
    </div>
@endsection
