@extends('frontend.layouts.index')
@section('content')
    <div class="nx-main">
        <div class="container">
            <div class="nx-sec-head">
                <h2>{{ request('q') ? 'Hasil pencarian "' . request('q') . '"' : 'Semua Produk' }}</h2>
            </div>

            @if (session('success'))
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                    <strong>{{ session('success') }}</strong>
                </div>
            @endif

            <div class="nx-search nx-search-page">
                <form action="{{ route('produk.search') }}" method="GET" role="search">
                    <i class="fa fa-search"></i>
                    <input type="text" name="q" placeholder="Cari produk..." value="{{ request('q') }}" aria-label="Cari produk">
                    <button type="submit">Cari</button>
                </form>
            </div>

            <div class="nx-grid">
                @forelse ($produk as $item)
                    @include('frontend.partials.product-card', ['item' => $item, 'rxCode' => 'XXXX', 'resepCode' => 'XXXXX'])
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
