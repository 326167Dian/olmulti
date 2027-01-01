<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Detail Komisi {{ $petugas }} {{ $tglAwal }} s.d. {{ $tglAkhir }}</title>
    <style>
        @page {
            size: 210mm 297mm;
            margin: 8mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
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
            font-size: 13px;
            margin: 2px 0 10px;
        }

        table.rincian {
            width: 100%;
            border-collapse: collapse;
        }

        table.rincian th {
            background: #c81e2d;
            color: #fff;
            padding: 5px;
            border: 1px solid #c81e2d;
        }

        table.rincian td {
            padding: 4px 6px;
            border: 1px solid #999;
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

    <h1 class="judul">DETAIL KOMISI PEGAWAI</h1>
    <h2 class="subjudul">{{ $petugas }} -- {{ \Illuminate\Support\Carbon::parse($tglAwal)->translatedFormat('d M Y') }} s/d {{ \Illuminate\Support\Carbon::parse($tglAkhir)->translatedFormat('d M Y') }}</h2>

    <table class="rincian">
        <thead>
            <tr>
                <th style="width:5%">No</th>
                <th style="width:10%">Tanggal</th>
                <th style="width:14%">No. Transaksi</th>
                <th style="width:30%">Nama Produk</th>
                <th style="width:9%">Jumlah</th>
                <th style="width:16%">Nilai Komisi</th>
                <th style="width:16%">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $i => $r)
                <tr>
                    <td class="center">{{ $i + 1 }}</td>
                    <td class="center">{{ \Illuminate\Support\Carbon::parse($r->tgl_trkasir)->translatedFormat('d-m-Y') }}</td>
                    <td class="center">{{ $r->kd_trkasir }}</td>
                    <td>{{ $r->nmbrg_dtrkasir }}</td>
                    <td class="center">{{ $r->qty_dtrkasir }}</td>
                    <td class="num">Rp. {{ number_format((float) $r->komisi, 0, ',', '.') }}</td>
                    <td class="num">Rp. {{ number_format((float) $r->ttl_komisi, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="center">Tidak ada data.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr class="total-row">
                <td colspan="6" class="num">Total Komisi Produk</td>
                <td class="num">Rp. {{ number_format($total, 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <div class="btn-print">
        <button onclick="window.print()">Cetak</button>
    </div>
</body>

</html>
