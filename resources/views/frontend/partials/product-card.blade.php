{{-- Kartu produk modern.
     Param: $item (Product), $tag (opsional: 'terlaris'),
            $rxCode    = kode jenisobat yang diberi label "Butuh Resep" (default 'XXXX', sama seperti sebelumnya),
            $resepCode = kode jenisobat yang tombolnya membuka modal WhatsApp resep (default: tidak ada). --}}
@php
    $tag = $tag ?? null;
    $rxCode = $rxCode ?? 'XXXX';
    $resepCode = $resepCode ?? null;
    $butuhResep = $resepCode !== null && ($item->jenisobat ?? null) === $resepCode;
    $diskon = (float) ($item->diskon ?? 0);
    $harga = (float) $item->hrgjual_barang2;
    $hargaAkhir = $diskon > 0 ? round($harga - ($harga * $diskon) / 100) : $harga;
    $stokRendah = $item->stok_barang <= 5;
@endphp
<div class="nx-card">
    @if ($diskon > 0)
        <span class="nx-tag">-{{ rtrim(rtrim(number_format($diskon, 2, ',', ''), '0'), ',') }}%</span>
    @elseif (($item->jenisobat ?? null) === $rxCode)
        <span class="nx-tag rx">Butuh Resep</span>
    @elseif ($tag === 'terlaris')
        <span class="nx-tag hot">Terlaris</span>
    @endif

    <a href="{{ route('produk.detail', $item->id_barang) }}" class="nx-thumb">
        <img src="{{ $item->image ? asset('storage/' . $item->image) : asset('images/default.png') }}"
            alt="{{ $item->nm_barang }}" loading="lazy">
    </a>
    <div class="nx-body">
        <a href="{{ route('produk.detail', $item->id_barang) }}" class="nx-name" title="{{ $item->nm_barang }}">{{ $item->nm_barang }}</a>
        <div class="nx-stock {{ $stokRendah ? 'low' : '' }}">Stok {{ $item->stok_barang }} {{ $item->sat_barang }}</div>
        <div class="nx-foot">
            <div class="nx-price">
                @if ($diskon > 0)
                    <del>Rp{{ number_format($harga, 0, ',', '.') }}</del>
                @endif
                Rp{{ number_format($hargaAkhir, 0, ',', '.') }}<small>/{{ $item->sat_barang }}</small>
            </div>
            @if ($butuhResep)
                <button type="button" class="nx-add" title="Pesan dengan resep" data-toggle="modal" data-target="#whatsappConfirmModal"
                    data-item-name="{{ $item->nm_barang }}" data-item-id="{{ $item->id_barang }}" aria-label="Pesan {{ $item->nm_barang }} dengan resep"><i class="fa fa-file-text-o"></i></button>
            @else
                <form action="{{ route('order.addToCart', $item->id_barang) }}" method="post" title="Tambah ke keranjang">
                    @csrf
                    <input type="hidden" name="redirect" value="0">
                    <button type="submit" class="nx-add" aria-label="Tambah {{ $item->nm_barang }} ke keranjang"><i class="fa fa-plus"></i></button>
                </form>
            @endif
        </div>
    </div>
</div>
