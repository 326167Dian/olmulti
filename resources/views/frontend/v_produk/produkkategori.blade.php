@extends('frontend.layouts.index')
@section('content')
    <div class="nx-main">
        <div class="container">
            <div class="nx-sec-head">
                <h2>{{ $judul ?? 'Seluruh Produk' }}</h2>
                <a href="{{ route('produk.all') }}" class="nx-more">Semua Produk <i class="fa fa-angle-right"></i></a>
            </div>

            <div class="nx-grid">
                @forelse ($produk as $item)
                    @include('frontend.partials.product-card', ['item' => $item, 'rxCode' => 'ETC1', 'resepCode' => 'ETC1'])
                @empty
                    <p class="nx-empty">Produk tidak ditemukan.</p>
                @endforelse
            </div>

            <div class="text-center nx-pagination">
                {{ $produk->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>

    @include('frontend.partials.resep-modal')
@endsection
