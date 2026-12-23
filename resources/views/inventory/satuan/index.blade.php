@extends('inventory.layouts.app')

@section('header', 'Satuan')

@section('content')
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Data Satuan</h3>
        </div>
        <div class="card-body">
            <a class="btn btn-sm btn-primary mb-3" href="{{ route('inventory.satuan.create') }}">
                <i class="fas fa-plus"></i> Tambah
            </a>
            <table id="example1" class="table table-auto table-sm table-bordered table-striped w-100">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Satuan</th>
                        <th>Deskripsi</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($satuan as $index => $row)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $row->nm_satuan }}</td>
                            <td>{{ $row->deskripsi }}</td>
                            <td>
                                <a href="{{ route('inventory.satuan.edit', $row->id_satuan) }}"
                                    class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form action="{{ route('inventory.satuan.destroy', $row->id_satuan) }}"
                                    method="POST" class="d-inline" onsubmit="return confirm('Hapus satuan {{ $row->nm_satuan }}? Data yang dihapus tidak dapat dikembalikan.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="fa fa-trash"></i> Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
