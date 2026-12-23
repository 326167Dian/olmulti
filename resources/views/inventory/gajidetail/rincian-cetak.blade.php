<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Rincian Kehadiran {{ $admin->nama_lengkap }} {{ $tglAwal }} s.d. {{ $tglAkhir }}</title>
    <style>
        @page {
            size: 297mm 210mm;
            margin: 8mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 11px;
            color: #000;
            margin: 0;
        }

        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 3px solid #28966e;
            padding-bottom: 6px;
        }

        .header .logo img {
            max-height: 55px;
        }

        .header .apotek-nama {
            font-size: 20px;
            font-weight: bold;
            color: #c81e2d;
        }

        .header .alamat {
            text-align: right;
            font-size: 10px;
        }

        h1.judul {
            text-align: center;
            color: #c81e2d;
            font-size: 17px;
            margin: 8px 0 0;
        }

        h2.subjudul {
            text-align: center;
            color: #28966e;
            font-size: 12px;
            margin: 2px 0 10px;
        }

        .ringkasan {
            display: flex;
            gap: 10px;
            margin-bottom: 10px;
        }

        .ringkasan .kotak {
            flex: 1;
            border: 1px solid #999;
            padding: 5px 8px;
        }

        .ringkasan .kotak .label {
            font-size: 9px;
            color: #555;
        }

        .ringkasan .kotak .nilai {
            font-size: 13px;
            font-weight: bold;
        }

        table.rincian {
            width: 100%;
            border-collapse: collapse;
        }

        table.rincian th {
            background: #c81e2d;
            color: #fff;
            padding: 4px;
            border: 1px solid #c81e2d;
            font-size: 10px;
        }

        table.rincian td {
            padding: 3px 5px;
            border: 1px solid #999;
            vertical-align: top;
        }

        table.rincian td.num {
            text-align: right;
        }

        table.rincian td.center {
            text-align: center;
        }

        tr.total-row td {
            background: #e6f5eb;
            font-weight: bold;
        }

        .badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 3px;
            font-size: 9px;
            color: #fff;
        }

        .badge-hadir { background: #28966e; }
        .badge-cuti { background: #2a6fc9; }
        .badge-tidakhadir { background: #c81e2d; }
        .badge-disetujui { background: #28966e; }
        .badge-ditolak { background: #c81e2d; }
        .badge-diajukan { background: #c9922a; color: #000; }

        .btn-print {
            margin: 10px 0;
        }

        @media print {
            .btn-print {
                display: none;
            }
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="logo">
            @if ($setheader && $setheader->logo_url)
                <img src="{{ $setheader->logo_url }}" alt="Logo">
            @endif
        </div>
        <div class="apotek-nama">{{ $setheader->satu ?? 'APOTEK' }}</div>
        <div class="alamat">
            <div>{{ $setheader->dua ?? '' }}</div>
            <div>{{ $setheader->tiga ?? '' }}</div>
            <div>{{ $setheader->enam ?? '' }}</div>
        </div>
    </div>

    <h1 class="judul">RINCIAN KEHADIRAN</h1>
    <h2 class="subjudul">{{ $admin->nama_lengkap }} -- {{ \Illuminate\Support\Carbon::parse($tglAwal)->translatedFormat('d M Y') }} s/d {{ \Illuminate\Support\Carbon::parse($tglAkhir)->translatedFormat('d M Y') }}</h2>

    <div class="ringkasan">
        <div class="kotak">
            <div class="label">Jumlah Hari (hadir + cuti disetujui)</div>
            <div class="nilai">{{ $rincian['jumlah_hari'] }}</div>
        </div>
        <div class="kotak">
            <div class="label">Total Jam Lembur Disetujui</div>
            <div class="nilai">{{ $rincian['total_lembur_disetujui_jam'] }} jam</div>
        </div>
        <div class="kotak">
            <div class="label">Jam Lembur Masih Diajukan</div>
            <div class="nilai">{{ $rincian['total_lembur_diajukan_jam'] }} jam</div>
        </div>
        <div class="kotak">
            <div class="label">Total Potongan Telat</div>
            <div class="nilai">Rp {{ number_format($rincian['total_potongan_telat'], 0, ',', '.') }}</div>
        </div>
    </div>

    <table class="rincian">
        <thead>
            <tr>
                <th style="width:3%">No</th>
                <th style="width:10%">Tanggal</th>
                <th style="width:24%">Shift &amp; Jam</th>
                <th style="width:9%">Status</th>
                <th style="width:8%">Kontribusi Hari</th>
                <th style="width:24%">Lembur</th>
                <th style="width:12%">Nilai</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rincian['hari'] as $i => $h)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td>{{ \Illuminate\Support\Carbon::parse($h['tanggal'])->translatedFormat('d M Y (D)') }}</td>
                    <td>
                        @forelse ($h['shift'] as $s)
                            <div>
                                {{ $s['nama_shift'] }}: {{ $s['jam_masuk'] }} - {{ $s['jam_pulang'] }}
                                @if ($s['ekstra'])
                                    <span class="badge" style="background:#2a6fc9;">Shift Tambahan</span>
                                @endif
                                @if ($s['menit_terlambat'] > 0)
                                    <br>
                                    <span class="badge badge-ditolak">
                                        Telat {{ $s['menit_terlambat'] }} menit &minus; Rp {{ number_format($s['potongan_telat'], 0, ',', '.') }}
                                    </span>
                                @endif
                            </div>
                        @empty
                            &mdash;
                        @endforelse
                    </td>
                    <td class="center">
                        @if ($h['status'] === 'Hadir')
                            <span class="badge badge-hadir">Hadir</span>
                        @elseif ($h['status'] === 'Cuti (Disetujui)')
                            <span class="badge badge-cuti">Cuti</span>
                        @else
                            <span class="badge badge-tidakhadir">Tidak Hadir</span>
                        @endif
                    </td>
                    <td class="center">{{ $h['kontribusi_hari'] }}</td>
                    <td>
                        @forelse ($h['shift'] as $s)
                            @if ($s['jam_lembur'] !== null)
                                <div>
                                    {{ $s['jam_lembur'] }} jam
                                    ({{ $s['tipe_lembur'] === 'per_shift' ? '1x Tarif Lembur 1 Shift' : 'per jam (manual)' }})
                                    @if ($s['status_approval_lembur'] === 'disetujui')
                                        <span class="badge badge-disetujui">Disetujui</span>
                                    @elseif ($s['status_approval_lembur'] === 'ditolak')
                                        <span class="badge badge-ditolak">Ditolak</span>
                                    @else
                                        <span class="badge badge-diajukan">Diajukan</span>
                                    @endif
                                </div>
                            @endif
                        @empty
                            &mdash;
                        @endforelse
                    </td>
                    <td class="num">Rp {{ number_format($h['nilai'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="4" class="num">Total Jumlah Hari</td>
                <td class="center">{{ $rincian['jumlah_hari'] }}</td>
                <td></td>
                <td class="num">Rp {{ number_format($rincian['total_nilai'], 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="btn-print">
        <button onclick="window.print()">Cetak</button>
    </div>
</body>

</html>
