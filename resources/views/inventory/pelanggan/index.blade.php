@extends('inventory.layouts.app')

@section('header', 'Pelanggan')

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Data Pelanggan</h3>
        </div>
        <div class="card-body">
            <div class="mb-3 d-flex flex-wrap gap-1">
                <a class="btn btn-sm btn-success" href="{{ route('inventory.pelanggan.create') }}">TAMBAH</a>
                <a class="btn btn-sm btn-primary" href="{{ route('inventory.konseling.index') }}" target="_blank">KONSELING</a>
                <a class="btn btn-sm btn-warning" href="{{ route('inventory.meso.index') }}" target="_blank">MESO</a>
                <a class="btn btn-sm btn-danger" href="{{ route('inventory.pio.index') }}" target="_blank">PIO</a>
                <a class="btn btn-sm btn-secondary" href="{{ route('inventory.pto.index') }}" target="_blank">PTO</a>
                <a class="btn btn-sm btn-success" href="{{ route('inventory.cpp.index') }}" target="_blank">CATATAN PENGOBATAN PASIEN (CPP)</a>
                <a class="btn btn-sm btn-info" href="{{ route('inventory.homecare.index') }}" target="_blank">HOME CARE</a>
                <a class="btn btn-sm btn-info" href="{{ route('inventory.swamedikasi.index') }}" target="_blank">SWAMEDIKASI</a>
                <a class="btn btn-sm btn-info" href="{{ route('inventory.cekdarah.index') }}" target="_blank">CEK DARAH</a>
                <a class="btn btn-sm btn-info" href="{{ route('inventory.poin.index') }}" target="_blank">POIN MEMBER</a>
            </div>
            <table id="example1" class="table table-auto table-sm table-bordered table-striped w-100">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Pelanggan</th>
                        <th>Jenis Kelamin</th>
                        <th>Telepon</th>
                        <th>Pembelian</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @php $isPemilik = auth('admin')->user()->isPemilik(); @endphp
                    @foreach ($pelanggan as $index => $row)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $row->nm_pelanggan }}</td>
                            <td>{{ $row->jenis_kelamin }}</td>
                            <td>{{ $row->tlp_pelanggan }}</td>
                            <td>
                                @php $totalBeli = $totalPembelian[$row->id_pelanggan] ?? 0; @endphp
                                @if ($totalBeli > 0)
                                    <a href="#" class="btn-lihat-pembelian" data-id="{{ $row->id_pelanggan }}"
                                        data-nama="{{ $row->nm_pelanggan }}">{{ number_format($totalBeli, 0, ',', '.') }}</a>
                                @else
                                    0
                                @endif
                            </td>
                            <td>
                                <div class="dropdown position-relative d-inline-block">
                                    <button class="btn btn-secondary btn-sm dropdown-toggle" type="button"
                                        data-bs-toggle="dropdown">
                                        Action
                                    </button>
                                    <div class="dropdown-menu center-below p-2 shadow" style="min-width: 180px;">
                                        <a href="{{ route('inventory.pelanggan.edit', $row->id_pelanggan) }}"
                                            class="btn btn-info btn-sm w-100 mb-1">EDIT</a>
                                        <a href="{{ route('inventory.swamedikasi.riwayat', ['id_pelanggan' => $row->id_pelanggan]) }}"
                                            class="btn btn-success btn-sm w-100 mb-1">SWAMEDIKASI</a>
                                        <a href="{{ route('inventory.cekdarah.create', ['id' => $row->id_pelanggan]) }}"
                                            class="btn btn-primary btn-sm w-100 mb-1">Cek Darah</a>
                                        <a href="{{ route('inventory.konseling.create', ['id_pelanggan' => $row->id_pelanggan]) }}"
                                            class="btn btn-primary btn-sm w-100 mb-1">KONSELING</a>
                                        <a href="{{ route('inventory.meso.create', ['id_pelanggan' => $row->id_pelanggan]) }}"
                                            class="btn btn-warning btn-sm w-100 mb-1">MESO</a>
                                        <a href="{{ route('inventory.pio.create', ['id_pelanggan' => $row->id_pelanggan]) }}"
                                            class="btn btn-danger btn-sm w-100 mb-1">PIO</a>
                                        <a href="{{ route('inventory.pto.riwayat', ['id_pelanggan' => $row->id_pelanggan]) }}"
                                            class="btn btn-secondary btn-sm w-100 mb-1">PTO</a>
                                        <a href="{{ route('inventory.cpp.create', ['id_pelanggan' => $row->id_pelanggan]) }}"
                                            class="btn btn-success btn-sm w-100 mb-1">CPP</a>
                                        <a href="{{ route('inventory.homecare.create', ['id_pelanggan' => $row->id_pelanggan]) }}"
                                            class="btn btn-info btn-sm w-100 mb-1">HOMECARE</a>
                                        @if ($isPemilik)
                                            <form action="{{ route('inventory.pelanggan.destroy', $row->id_pelanggan) }}"
                                                method="POST" onsubmit="return confirm('Hapus pelanggan {{ $row->nm_pelanggan }}? Data yang dihapus tidak dapat dikembalikan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm w-100">HAPUS</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="modalDetailPembelian" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Pembelian - <span id="modalNamaPelanggan"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <table class="table table-sm table-bordered">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Nama Item</th>
                                <th class="text-end">Harga</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Total Pembelian</th>
                            </tr>
                        </thead>
                        <tbody id="modalDetailPembelianBody"></tbody>
                        <tfoot>
                            <tr>
                                <th colspan="4" class="text-end">Grand Total</th>
                                <th class="text-end" id="modalGrandTotal"></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        $(document).on('click', '.btn-lihat-pembelian', function (e) {
            e.preventDefault();

            var idPelanggan = $(this).data('id');
            var nama = $(this).data('nama');

            $('#modalNamaPelanggan').text(nama);
            $('#modalDetailPembelianBody').html('<tr><td colspan="5" class="text-center">Memuat...</td></tr>');
            new bootstrap.Modal(document.getElementById('modalDetailPembelian')).show();

            $.ajax({
                url: '{{ url('inventory/pelanggan') }}/' + idPelanggan + '/pembelian',
                method: 'GET',
                success: function (res) {
                    var rows = '';

                    if (res.items.length === 0) {
                        rows = '<tr><td colspan="5" class="text-center">Belum ada riwayat pembelian.</td></tr>';
                    } else {
                        res.items.forEach(function (item) {
                            rows += '<tr>' +
                                '<td>' + item.tanggal + '</td>' +
                                '<td>' + item.nama_item + '</td>' +
                                '<td class="text-end">' + numberFormatId(item.harga) + '</td>' +
                                '<td class="text-end">' + numberFormatId(item.qty) + '</td>' +
                                '<td class="text-end">' + numberFormatId(item.total) + '</td>' +
                                '</tr>';
                        });
                    }

                    $('#modalDetailPembelianBody').html(rows);
                    $('#modalGrandTotal').text(numberFormatId(res.grand_total));
                },
                error: function () {
                    $('#modalDetailPembelianBody').html('<tr><td colspan="5" class="text-center">Gagal memuat data.</td></tr>');
                }
            });
        });

        function numberFormatId(angka) {
            return new Intl.NumberFormat('id-ID').format(angka || 0);
        }
    </script>
@endpush
