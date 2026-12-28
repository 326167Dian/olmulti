<!doctype html>
<html>
<head>
    <title>Laporan Penjualan per Rak Obat</title>
    <style>
        body { font-family: sans-serif; }
        table { border-collapse: collapse; }
        table th, table td { border: 1px solid #3c3c3c; padding: 3px 8px; }
    </style>
</head>
<body>
    <center><h4>MySIFA LAPORAN PENJUALAN PER RAK/JENIS OBAT</h4></center>
    <br>
    <table border="1">
        <thead>
            <tr>
                <th style="text-align:center">No</th>
                <th style="text-align:center">Rak/Jenis Obat</th>
                <th style="text-align:center">Deskripsi</th>
                <th style="text-align:center">Qty Terjual</th>
                <th style="text-align:center">Total Omzet</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $i => $row)
                <tr>
                    <td style="text-align:center">{{ $i + 1 }}</td>
                    <td style="width:150px">{{ $row->jenisobat ?? 'TANPA RAK' }}</td>
                    <td style="width:300px">{{ $row->ket }}</td>
                    <td style="text-align:center; width:80px">{{ $row->qty_total }}</td>
                    <td style="text-align:right; width:120px">{{ number_format($row->total_harga, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <p style="font-weight:bold; font-size:24px">
        GRAND TOTAL PENJUALAN SHIFT {{ $shiftLabel }} TANGGAL {{ $tglAwal }} s/d {{ $tglAkhir }} : Rp. {{ number_format($grandTotalOmzet, 0, ',', '.') }}
    </p>
</body>
</html>
