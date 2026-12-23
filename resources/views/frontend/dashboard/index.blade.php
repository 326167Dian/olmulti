@extends('frontend.layouts.index')
@section('content')
    @php
        $waResep = preg_replace('/\D+/', '', $companySetting->telepon ?? '');
        if (\Illuminate\Support\Str::startsWith($waResep, '0')) {
            $waResep = '62' . substr($waResep, 1);
        }
        $catIcons = ['fa-medkit', 'fa-heartbeat', 'fa-child', 'fa-eye', 'fa-leaf', 'fa-tint', 'fa-stethoscope', 'fa-plus-square', 'fa-thermometer-half', 'fa-shield'];
    @endphp

    <div class="nx-main">
        <div class="container">

            @if (!Auth::check())
                <div class="nx-notice">
                    <i class="fa fa-info-circle"></i>
                    <span>Login untuk transaksi obat yang memerlukan resep dokter.</span>
                    <a href="{{ route('login.form') }}">Masuk</a>
                </div>
            @endif

            {{-- Banner --}}
            @if ($banners->isNotEmpty())
                <div class="nx-hero">
                    <div id="home-slick">
                        @foreach ($banners as $banner)
                            <div class="banner banner-1">
                                <img src="{{ asset('storage/' . $banner->foto) }}" alt="{{ $banner->judul }}">
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Aksi cepat --}}
            <div class="nx-section nx-quick">
                <button type="button" class="nx-quick-card c1" onclick="openWhatsApp()">
                    <h3>Konsultasi Apoteker</h3>
                    <p>Tanya obat &amp; keluhan kesehatan langsung ke apoteker kami.</p>
                    <span class="nx-pill">Chat Sekarang</span>
                    <i class="fa fa-user-md nx-qicon"></i>
                </button>
                <a class="nx-quick-card c2"
                    href="https://wa.me/{{ $waResep }}?text={{ rawurlencode('Halo ' . ($companySetting->nama_perusahaan ?? 'Apotek') . ', saya ingin menebus resep dokter. Foto resep saya kirim di sini.') }}"
                    target="_blank" rel="noopener" onclick="if (window.fbq) fbq('track', 'Contact');">
                    <h3>Punya Resep Dokter?</h3>
                    <p>Kirim foto resep, kami siapkan obatnya untuk Anda.</p>
                    <span class="nx-pill">Kirim Resep</span>
                    <i class="fa fa-file-text-o nx-qicon"></i>
                </a>
            </div>

            {{-- Kategori --}}
            @if (($kategori ?? collect())->isNotEmpty())
                <div class="nx-section">
                    <div class="nx-sec-head">
                        <h2>Kategori</h2>
                        <a href="{{ route('produk.all') }}" class="nx-more">Semua Produk <i class="fa fa-angle-right"></i></a>
                    </div>
                    <div class="nx-cats">
                        @foreach ($kategori as $i => $kat)
                            <a href="{{ route('produk.kategori', ['id' => $kat->id]) }}" class="nx-cat-chip">
                                <span class="ic"><i class="fa {{ $catIcons[$i % count($catIcons)] }}"></i></span>
                                {{ \Illuminate\Support\Str::title(\Illuminate\Support\Str::lower($kat->name)) }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Produk Diskon --}}
            @if ($diskonbarang->isNotEmpty())
                <div class="nx-section nx-panel">
                    <div class="nx-sec-head">
                        <h2>Produk Promo</h2>
                        <a href="{{ route('produk.all') }}" class="nx-more">Lihat Semua <i class="fa fa-angle-right"></i></a>
                    </div>
                    <div class="nx-row">
                        @foreach ($diskonbarang as $item)
                            @include('frontend.partials.product-card', ['item' => $item, 'tag' => 'diskon'])
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Produk Terlaris --}}
            @if (($produkTerlaris ?? collect())->isNotEmpty())
                <div class="nx-section">
                    <div class="nx-sec-head">
                        <h2>Produk Terlaris</h2>
                        <a href="{{ route('produk.all') }}" class="nx-more">Lihat Semua <i class="fa fa-angle-right"></i></a>
                    </div>
                    <div class="nx-row">
                        @foreach ($produkTerlaris as $item)
                            @include('frontend.partials.product-card', ['item' => $item, 'tag' => 'terlaris'])
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Rekomendasi --}}
            @if ($databarang->isNotEmpty())
                <div class="nx-section nx-panel">
                    <div class="nx-sec-head">
                        <h2>Rekomendasi Untukmu</h2>
                        <a href="{{ route('produk.all') }}" class="nx-more">Lihat Semua <i class="fa fa-angle-right"></i></a>
                    </div>
                    <div class="nx-row">
                        @foreach ($databarang as $item)
                            @include('frontend.partials.product-card', ['item' => $item])
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Video Edukasi --}}
            @if ($videos->isNotEmpty())
                <div class="nx-section">
                    <div class="nx-sec-head">
                        <h2>Video Edukasi</h2>
                        <a href="{{ route('video-edukasi.all') }}" class="nx-more">Lihat Semua <i class="fa fa-angle-right"></i></a>
                    </div>
                    <div class="nx-media">
                        @foreach ($videos as $video)
                            <a href="{{ route('video-edukasi.show', $video->slug) }}" class="nx-mcard">
                                <div class="ph">
                                    <img src="{{ $video->thumbnail_url ?? asset('images/default.png') }}" alt="{{ $video->judul }}" loading="lazy">
                                    <span class="play"><i class="fa fa-play-circle"></i></span>
                                </div>
                                <div class="bd"><h3>{{ \Illuminate\Support\Str::limit($video->judul, 70) }}</h3></div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Artikel --}}
            @if ($articles->isNotEmpty())
                <div class="nx-section">
                    <div class="nx-sec-head">
                        <h2>Artikel Kesehatan</h2>
                        <a href="{{ route('artikel.all') }}" class="nx-more">Lihat Semua <i class="fa fa-angle-right"></i></a>
                    </div>
                    <div class="nx-media">
                        @foreach ($articles as $article)
                            <a href="{{ route('article.show', $article->slug) }}" class="nx-mcard">
                                <div class="ph">
                                    @if ($article->thumbnail)
                                        <img src="{{ asset('storage/' . $article->thumbnail) }}" alt="{{ $article->title }}" loading="lazy">
                                    @endif
                                </div>
                                <div class="bd">
                                    <h3>{{ \Illuminate\Support\Str::limit($article->title, 70) }}</h3>
                                    <p>{{ \Illuminate\Support\Str::limit(strip_tags($article->content), 90) }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="nx-visitor">
                <span><i class="fa fa-eye"></i> <b>{{ number_format($visitorCount ?? 0, 0, ',', '.') }}</b> pengunjung halaman ini</span>
            </div>
        </div>
    </div>
@endsection
