@extends('inventory.layouts.app')

@section('header', 'Operator')

@push('css')
<style>
    /*
     * Tabel Operator punya ~38 kolom (fitur per operator) sehingga lebih lebar
     * dari viewport. .main .content adalah flex item di layout Espire dan
     * secara default punya min-width:auto (ikut lebar konten anaknya), jadi
     * width:100% saja tidak cukup -- tabel lebarnya "bocor" ke luar sidebar/
     * topbar sampai seluruh halaman ikut ber-scroll horizontal. min-width:0
     * memaksa flex item ini menghormati batas lebarnya sendiri, supaya yang
     * scroll horizontal cuma DataTables scrollX di bawah, bukan seluruh halaman.
     */
    .main, .main .content {
        min-width: 0;
    }

    /*
     * Freeze kolom No/Username/Nama supaya tetap kelihatan saat tabel digeser
     * ke kanan (tabel punya ~38 kolom fitur). Lebar tiap kolom beku tidak
     * ditebak lewat CSS -- dihitung & disinkronkan lewat JS (lihat
     * freezeOperatorColumns() di bawah) karena lebarnya menyesuaikan isi
     * (nama operator panjang-pendek berbeda-beda).
     */
    #tabel-operator_wrapper .freeze-col {
        position: sticky;
        z-index: 2;
    }

    #tabel-operator_wrapper thead .freeze-col {
        z-index: 3;
        background-color: #f8f9fa;
    }

    #tabel-operator_wrapper .freeze-col-3 {
        box-shadow: 2px 0 3px -1px rgba(0, 0, 0, 0.25);
    }

    /*
     * Default Bootstrap table-striped belangnya terlalu tipis (abu-abu
     * ~5% opacity) utk tabel selebar ini -- diganti biru muda yg lebih
     * kontras supaya tiap baris jelas bedanya.
     */
    #tabel-operator_wrapper table.dataTable > tbody > tr:nth-of-type(odd) > * {
        background-color: #dbeafe !important;
    }

    #tabel-operator_wrapper table.dataTable > tbody > tr:nth-of-type(even) > * {
        background-color: #ffffff !important;
    }
</style>
@endpush

@section('content')
    @php $permissionGroups = \App\Models\Admin::PERMISSION_GROUPS; @endphp
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Data Operator</h3>
        </div>
        <div class="card-body">
            <a class="btn btn-sm btn-primary mb-3" href="{{ route('inventory.admin.create') }}">
                <i class="fas fa-plus"></i> Tambah Operator
            </a>
            <a class="btn btn-sm btn-info mb-3" href="{{ route('inventory.admin.login-logs') }}">
                <i class="fas fa-clock"></i> Log Login
            </a>
            <table id="tabel-operator" class="table table-auto table-sm table-bordered table-striped w-100">
                <thead>
                    <tr>
                        <th rowspan="2" class="align-middle freeze-col freeze-col-1">No</th>
                        <th rowspan="2" class="align-middle freeze-col freeze-col-2">Username</th>
                        <th rowspan="2" class="align-middle freeze-col freeze-col-3">Nama</th>
                        <th rowspan="2" class="align-middle">Telp/HP</th>
                        <th rowspan="2" class="align-middle">Level</th>
                        @foreach ($permissionGroups as $groupName => $group)
                            <th colspan="{{ count($group) }}" class="text-center">{{ $groupName }}</th>
                        @endforeach
                        <th rowspan="2" class="align-middle">Blokir</th>
                        <th rowspan="2" class="align-middle">Aksi</th>
                    </tr>
                    <tr>
                        @foreach ($permissionGroups as $group)
                            @foreach ($group as $label)
                                <th class="text-center">{{ $label }}</th>
                            @endforeach
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($admins as $index => $row)
                        <tr>
                            <td class="freeze-col freeze-col-1">{{ $index + 1 }}</td>
                            <td class="freeze-col freeze-col-2">{{ $row->username }}</td>
                            <td class="freeze-col freeze-col-3">{{ $row->nama_lengkap }}</td>
                            <td>{{ $row->no_telp }}</td>
                            <td>{{ ucfirst($row->akses_level) }}</td>
                            @foreach ($permissionGroups as $group)
                                @foreach ($group as $column => $label)
                                    @php $fiturVal = strtoupper((string) ($row->{$column} ?? 'N')) === 'Y' ? 'Y' : 'N'; @endphp
                                    <td class="text-center">
                                        <span class="badge toggle-fitur {{ $fiturVal === 'Y' ? 'bg-success' : 'bg-danger' }}"
                                            role="button" style="cursor:pointer;" title="Klik untuk ubah"
                                            data-id-admin="{{ $row->id_admin }}" data-column="{{ $column }}"
                                            data-value="{{ $fiturVal }}">{{ $fiturVal }}</span>
                                    </td>
                                @endforeach
                            @endforeach
                            <td>
                                <span class="badge {{ $row->blokir == 'Y' ? 'bg-danger' : 'bg-success' }}">{{ $row->blokir }}</span>
                            </td>
                            <td>
                                <div class="dropdown position-relative d-inline-block">
                                    <button class="btn btn-secondary btn-sm dropdown-toggle" type="button"
                                        data-bs-toggle="dropdown">
                                        Action
                                    </button>
                                    <div class="dropdown-menu center-below p-2 shadow" style="min-width: 140px;">
                                        <a href="{{ route('inventory.admin.edit', $row->id_admin) }}"
                                            class="btn btn-warning btn-sm w-100 mb-1">
                                            <i class="fas fa-edit"></i> Edit
                                        </a>
                                        @if ($row->id_admin != 1)
                                            <form action="{{ route('inventory.admin.destroy', $row->id_admin) }}"
                                                method="POST" class="d-inline" onsubmit="return confirm('Hapus operator {{ $row->username }}? Data yang dihapus tidak dapat dikembalikan.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger btn-sm w-100">
                                                    <i class="fa fa-trash"></i> Hapus
                                                </button>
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
@endsection

@push('scripts')
<script>
    $(function() {
        var dt = $('#tabel-operator').DataTable({
            scrollX: true,
            autoWidth: false
        });

        // DataTables scrollX memecah tabel jadi dua <table> terpisah
        // (.dataTables_scrollHead utk thead, .dataTables_scrollBody utk
        // tbody) yang lebar kolomnya disinkronkan otomatis oleh DataTables --
        // makanya offset "left" cukup dihitung sekali dari header lalu
        // diterapkan ke kedua tabel itu lewat class, bukan per elemen.
        function freezeOperatorColumns() {
            var $wrapper = $('#tabel-operator_wrapper');
            var $headCells = $wrapper.find('.dataTables_scrollHead thead tr:first th.freeze-col');
            var offsets = [];
            var left = 0;
            $headCells.each(function() {
                offsets.push(left);
                left += $(this).outerWidth();
            });

            $wrapper.find('.freeze-col-1').css('left', offsets[0]);
            $wrapper.find('.freeze-col-2').css('left', offsets[1]);
            $wrapper.find('.freeze-col-3').css('left', offsets[2]);

            // Kolom beku butuh background solid (bukan transparan), kalau
            // tidak teks kolom yang digeser di belakangnya akan tembus
            // pandang/numpuk di atas kolom beku. Bootstrap table-striped
            // menaruh warna belang itu di tiap <td> (lewat selector
            // "tr:nth-of-type(odd) > *"), BUKAN di elemen <tr>-nya -- jadi
            // warnanya diambil dari salah satu <td> biasa (bukan freeze-col)
            // di baris yang sama, bukan dari <tr> (yang transparan).
            $wrapper.find('.dataTables_scrollBody tbody tr').each(function() {
                var $row = $(this);
                var $referenceCell = $row.children('td').not('.freeze-col').first();
                var bg = $referenceCell.length ? window.getComputedStyle($referenceCell[0]).backgroundColor : '';
                if (!bg || bg === 'rgba(0, 0, 0, 0)' || bg === 'transparent') {
                    bg = '#fff';
                }
                $row.find('.freeze-col').css('background-color', bg);
            });
        }

        dt.on('draw.dt', freezeOperatorColumns);
        $(window).on('resize', freezeOperatorColumns);
        freezeOperatorColumns();

        // Inline editing: klik badge Y/N di kolom fitur (Operator, Pengaturan, dst)
        // langsung PUT ke server & update tampilan, tanpa reload halaman.
        var toggleFiturUrlTemplate = "{{ route('inventory.admin.toggle-fitur', ['admin' => '__ID__']) }}";

        $('#tabel-operator_wrapper').on('click', '.toggle-fitur', function() {
            var $badge = $(this);
            if ($badge.hasClass('is-saving')) return;

            var idAdmin = $badge.data('id-admin');
            var column = $badge.data('column');
            var newValue = $badge.data('value') === 'Y' ? 'N' : 'Y';
            var url = toggleFiturUrlTemplate.replace('__ID__', idAdmin);

            $badge.addClass('is-saving').css('opacity', 0.5);

            $.ajax({
                url: url,
                method: 'PUT',
                data: {
                    _token: '{{ csrf_token() }}',
                    column: column,
                    value: newValue
                },
                success: function(resp) {
                    $badge.data('value', resp.value)
                        .text(resp.value)
                        .toggleClass('bg-success', resp.value === 'Y')
                        .toggleClass('bg-danger', resp.value === 'N');
                },
                error: function(xhr) {
                    var msg = 'Gagal menyimpan perubahan.';
                    try {
                        var parsed = JSON.parse(xhr.responseText);
                        if (parsed && parsed.message) msg = parsed.message;
                    } catch (e) {}
                    alert(msg);
                },
                complete: function() {
                    $badge.removeClass('is-saving').css('opacity', 1);
                }
            });
        });
    });
</script>
@endpush
