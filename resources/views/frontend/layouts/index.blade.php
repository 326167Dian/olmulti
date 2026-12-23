<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->

    <link rel="icon" href="{{ asset('storage/' . ($companySetting->logo ?? '')) }}" type="image/png">
    {{-- Auto SEO: title, description, canonical, Open Graph, schema. Atur via seo()->... di controller --}}
    <x-seo />

    <!-- Google font -->
    <link href="https://fonts.googleapis.com/css?family=Hind:400,700" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" />
    <!-- Di bagian <head> -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css"
        integrity="sha512-..." crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Bootstrap -->
    <link type="text/css" rel="stylesheet" href="{{ asset('eshop/css/bootstrap.min.css') }}" />

    <!-- Slick -->
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css" />
    <link rel="stylesheet" type="text/css"
        href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css" />

    <!-- nouislider -->
    <link type="text/css" rel="stylesheet" href="{{ asset('eshop/css/nouislider.min.css') }}" />

    <!-- Font Awesome Icon -->
    <link rel="stylesheet" href="{{ asset('eshop/css/font-awesome.min.css') }}">

    <!-- Custom stlylesheet -->
    <link type="text/css" rel="stylesheet" href="{{ asset('eshop/css/style.css') }}" />
    {{-- Tema modern (header, kartu produk, tampilan HP). Warna diatur di :root dalam file ini --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link type="text/css" rel="stylesheet" href="{{ asset('eshop/css/modern.css') }}?v={{ @filemtime(public_path('eshop/css/modern.css')) }}" />
    @if (config('midtrans.enabled') && config('midtrans.client_key'))
        {{-- Hanya dimuat bila Midtrans diaktifkan (MIDTRANS_ENABLED=true). URL otomatis sandbox/production. --}}
        <script type="text/javascript"
            src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
            data-client-key="{{ config('midtrans.client_key') }}"></script>
    @endif
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.12.4/jquery.min.js"></script>

    <!-- HTML5 shim and Respond.js for IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
  <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
  <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
  <![endif]-->
    <style>
        .header-logo {
            display: flex;
            justify-content: flex-start;
            /* default desktop */
        }

        /* Mobile */
        @media (max-width: 768px) {
            .header-logo {
                justify-content: center;
                /* logo di tengah */
            }
        }

        /* Default: sembunyikan desktop */
        .nav-toggle {
            display: none;
        }

        /* Mobile */
        @media (max-width: 768px) {
            .nav-toggle {
                display: flex;
                align-items: center;
                padding-top: 0;
                margin-top: -10px;
                /* naikkan burger menu supaya sejajar lebih ke atas */
            }

            /* kasih jarak antara tombol dan tulisan */
            .nav-toggle button {
                margin-right: 10px;
                /* ini pasti bikin jarak */
            }

            /* Daftar kategori beranda: tertutup di HP supaya banner & produk
               langsung terlihat (pengunjung iklan); buka lewat tombol "Kategori". */
            #kategori-list {
                display: none;
            }
        }

        /* Desktop: daftar kategori beranda terbuka */
        @media (min-width: 769px) {
            #kategori-list {
                display: block;
            }
        }

        .menu-list a.active {
            font-weight: bold;
            color: #3ea110;
            border-bottom: 2px solid #3ea110;
        }

        .dropdown-backdrop {
            display: none !important;
        }

        .map-responsive {
            position: relative;
            width: 100%;
            padding-bottom: 56.25%;
            /* rasio 16:9 */
            height: 0;
            overflow: hidden;
            border-radius: 8px;
            box-shadow: 0 0 8px rgba(0, 0, 0, 0.1);
        }

        .map-responsive iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: 0;
        }

        /* Search bar mobile di header -- disembunyikan di desktop, search sudah
           ada di halaman "Cari Produk" sendiri. */
        .mobile-search-bar {
            display: none;
            clear: both;
        }

        /* Bottom navigation bar ala aplikasi mobile -- disembunyikan di desktop,
           cuma tampil di layar sempit karena mayoritas pembeli akses lewat HP. */
        .app-bottom-nav {
            display: none;
        }

        @media (max-width: 768px) {
            .mobile-search-bar {
                display: block;
                padding: 10px 0 14px 0;
            }

            .mobile-search-bar form {
                display: flex;
                border: 1px solid #dadada;
                border-radius: 6px;
                overflow: hidden;
            }

            .mobile-search-bar input {
                flex: 1;
                border: 0;
                padding: 10px 12px;
                font-size: 14px;
                outline: none;
            }

            .mobile-search-bar button {
                border: 0;
                background: #3ea110;
                color: #fff;
                padding: 0 16px;
            }

            body {
                padding-bottom: 60px;
                /* ruang supaya konten/footer tidak ketutup bottom nav */
            }

            .app-bottom-nav {
                display: flex;
                position: fixed;
                left: 0;
                right: 0;
                bottom: 0;
                z-index: 1000;
                background: #fff;
                border-top: 1px solid #dadada;
                box-shadow: 0 -2px 6px rgba(0, 0, 0, 0.06);
            }

            .app-bottom-nav .item {
                flex: 1;
                text-align: center;
                padding: 6px 2px 8px 2px;
                font-size: 11px;
                color: #777;
                text-decoration: none;
                position: relative;
            }

            .app-bottom-nav .item i {
                display: block;
                font-size: 18px;
                margin-bottom: 2px;
                position: relative;
            }

            .app-bottom-nav .item.active {
                color: #3ea110;
                font-weight: 700;
            }

            .app-bottom-nav .bn-badge {
                position: absolute;
                top: -6px;
                right: -10px;
                background: #e74c3c;
                color: #fff;
                border-radius: 999px;
                font-size: 10px;
                line-height: 1;
                padding: 2px 5px;
                font-weight: 700;
            }
        }
    </style>

    @include('frontend.partials.meta-pixel')
    @stack('meta-pixel')
</head>

<body>
    <!-- HEADER -->
    @php
        $isHome = request()->routeIs('home-page') || request()->segment(1) == '';
    @endphp
    <header class="nx-header">
        <div class="nx-topbar">
            <div class="container">
                <span><i class="fa fa-map-marker"></i> {{ \Illuminate\Support\Str::limit(strip_tags($companySetting->alamat ?? ''), 80) }}</span>
                <span><i class="fa fa-whatsapp"></i> Konsultasi apoteker: <a href="#" onclick="event.preventDefault(); openWhatsApp();">{{ $companySetting->telepon ?? '' }}</a></span>
            </div>
        </div>
        <div class="container">
            <div class="nx-head-row">
                <a class="nx-logo" href="{{ route('home-page') }}" aria-label="{{ $companySetting->nama_perusahaan ?? 'Beranda' }}">
                    <img src="{{ asset('storage/' . ($companySetting->logo ?? '')) }}" alt="{{ $companySetting->nama_perusahaan ?? '' }}">
                </a>

                <div class="nx-search">
                    <form action="{{ route('produk.search') }}" method="GET" role="search">
                        <i class="fa fa-search"></i>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari obat, vitamin, atau produk kesehatan" aria-label="Cari produk">
                        <button type="submit">Cari</button>
                    </form>
                </div>

                <div class="nx-actions">
                    {{-- Menu akun (My Account, History Pemesanan, History Cek Darah, Testimoni, Logout)
                         tampil di desktop DAN HP -- satu-satunya jalan ke menu-menu tersebut. --}}
                    @if (Auth::check())
                        <div class="nx-account dropdown">
                            <a href="#" class="nx-account-toggle dropdown-toggle" data-toggle="dropdown" role="button" aria-expanded="false" title="Akun saya">
                                <span class="nx-icon-btn"><i class="fa fa-user-o"></i></span>
                                <span class="nx-hello-text">Hai,<b>{{ explode(' ', Auth::user()->name)[0] }}</b></span>
                            </a>
                            <ul class="dropdown-menu list-unstyled">
                                <li class="nx-hello">Halo, <b>{{ explode(' ', Auth::user()->name)[0] }}</b></li>
                                <li><a href="{{ route('customer.akun', ['id' => Auth::user()->id]) }}"><i class="fa fa-user-o"></i> Akun Saya</a></li>
                                <li><a href="{{ route('order.history') }}"><i class="fa fa-shopping-cart"></i> History Pemesanan</a></li>
                                <li><a href="{{ route('customer.cekdarah.index') }}"><i class="fa fa-heartbeat"></i> History Cek Darah</a></li>
                                <li><a href="{{ route('customer.testimoni.form') }}"><i class="fa fa-comment-o"></i> Tulis Testimoni</a></li>
                                <li><a href="#" onclick="event.preventDefault(); document.getElementById('logoutForm').submit();"><i class="fa fa-unlock-alt"></i> Logout</a></li>
                            </ul>
                            <form id="logoutForm" action="{{ route('logout') }}" method="POST" style="display:none">@csrf</form>
                        </div>
                    @endif

                    <a href="{{ route('order.cart') }}" class="nx-icon-btn" title="Keranjang">
                        <i class="fa fa-shopping-cart"></i>
                        @if ($cartCount > 0)<span class="nx-badge">{{ $cartCount }}</span>@endif
                    </a>
                    <span class="nx-cart-total">Keranjang<b>Rp{{ number_format($cartTotal, 0, ',', '.') }}</b></span>

                    @guest
                        <a href="{{ route('login.form') }}" class="nx-login-btn">Masuk</a>
                    @endguest
                </div>
            </div>
        </div>

        <nav class="nx-nav {{ $isHome ? 'nx-nav-home' : '' }}" aria-label="Menu dan kategori">
            <div class="container">
                <a href="{{ route('home-page') }}" class="nx-menu-link {{ request()->routeIs('home-page') ? 'active' : '' }}">Beranda</a>
                <a href="{{ route('produk.all') }}" class="nx-menu-link {{ request()->routeIs('produk.all') ? 'active' : '' }}">Semua Produk</a>
                <a href="{{ route('video-edukasi.all') }}" class="nx-menu-link {{ request()->routeIs('video-edukasi.all', 'video-edukasi.show') ? 'active' : '' }}">Video Edukasi</a>
                <a href="{{ route('artikel.all') }}" class="nx-menu-link {{ request()->routeIs('artikel.all', 'article.show') ? 'active' : '' }}">Artikel</a>
                <span class="nx-sep"></span>
                @foreach ($kategori as $item)
                    <a href="{{ route('produk.kategori', ['id' => $item->id]) }}"
                        class="nx-cat {{ request()->routeIs('produk.kategori') && (string) request()->route('id') === (string) $item->id ? 'active' : '' }}">{{ \Illuminate\Support\Str::title(\Illuminate\Support\Str::lower($item->name)) }}</a>
                @endforeach
            </div>
        </nav>
    </header>
    <!-- /HEADER -->

    @yield('content')

    <!-- FOOTER -->
    @php
        $website = $companySetting->website ?? null;
        if ($website && !\Illuminate\Support\Str::startsWith($website, ['http://', 'https://'])) {
            $website = 'https://' . $website;
        }
    @endphp
    <footer class="nx-footer">
        <div class="container">
            <div class="nx-foot-grid">
                <div>
                    <span class="nx-flogo"><img src="{{ asset('storage/' . ($companySetting->logo ?? '')) }}" alt="Logo"></span>
                    <h4>{{ $companySetting->nama_perusahaan ?? 'Nama Apotek' }}</h4>
                    <p>{{ $companySetting->deskripsi ?? '' }}</p>
                </div>
                <div>
                    <h4>Hubungi Kami</h4>
                    <ul>
                        <li><i class="fa fa-map-marker"></i> {{ strip_tags($companySetting->alamat ?? 'Alamat belum diatur') }}</li>
                        <li><i class="fa fa-whatsapp"></i> <a href="#" onclick="event.preventDefault(); openWhatsApp();">{{ $companySetting->telepon ?? '-' }}</a></li>
                        @if (!empty($companySetting->email))<li><i class="fa fa-envelope-o"></i> {{ $companySetting->email }}</li>@endif
                        @if ($website)<li><i class="fa fa-globe"></i> <a href="{{ $website }}" target="_blank" rel="noopener">{{ $companySetting->website }}</a></li>@endif
                    </ul>
                    <h4 style="margin-top:18px">Belanja</h4>
                    <ul>
                        <li><a href="{{ route('produk.all') }}">Semua Produk</a></li>
                        <li><a href="{{ route('artikel.all') }}">Artikel Kesehatan</a></li>
                        <li><a href="{{ route('video-edukasi.all') }}">Video Edukasi</a></li>
                        <li><a href="{{ route('testimoni.all') }}">Testimoni Pelanggan</a></li>
                    </ul>
                </div>
                <div>
                    <h4>Lokasi</h4>
                    <div class="nx-map">{!! $companySetting->peta_lokasi ?? '' !!}</div>
                </div>
            </div>
            <div class="nx-copy">&copy; {{ date('Y') }} {{ $companySetting->nama_perusahaan ?? '' }} · MYSIFA E-COMMERCE</div>
        </div>
    </footer>




    <!-- /FOOTER -->

    <!-- jQuery Plugins -->

    <script src="{{ asset('eshop/js/jquery.min.js') }}"></script>
    <script src="{{ asset('eshop/js/bootstrap.min.js') }}"></script>
    <script src="{{ asset('eshop/js/slick.min.js') }}"></script>
    <script src="{{ asset('eshop/js/nouislider.min.js') }}"></script>
    <script src="{{ asset('eshop/js/jquery.zoom.min.js') }}"></script>



    <script>
        function toggleKategoriList() {
            const list = document.getElementById('kategori-list');
            // Pakai computed style: default-nya beda di desktop (terbuka) dan mobile (tertutup)
            list.style.display = (window.getComputedStyle(list).display === 'none') ? 'block' : 'none';
        }

        // Optional: jika butuh jQuery ready
        $(document).ready(function() {
            // code yang butuh jQuery
        });
    </script>

    <script src="{{ asset('eshop/js/main.js') }}"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.js"></script>
    <script>
        AOS.init();
    </script>

    <!-- BOTTOM NAV (mobile only) -->
    @php
        $waResepNav = preg_replace('/\D+/', '', $companySetting->telepon ?? '');
        if (\Illuminate\Support\Str::startsWith($waResepNav, '0')) {
            $waResepNav = '62' . substr($waResepNav, 1);
        }
        $waResepText = 'Halo ' . ($companySetting->nama_perusahaan ?? 'Apotek') . ', saya ingin menebus resep dokter. Foto resep saya kirim di sini.';
    @endphp
    <nav class="app-bottom-nav">
        <a href="{{ route('home-page') }}" class="item {{ request()->routeIs('home-page') ? 'active' : '' }}">
            <i class="fa fa-home"></i>
            <span>Beranda</span>
        </a>
        <a href="{{ route('produk.all') }}" class="item {{ request()->routeIs('produk.*') ? 'active' : '' }}">
            <i class="fa fa-th-large"></i>
            <span>Produk</span>
        </a>
        <a href="https://wa.me/{{ $waResepNav }}?text={{ rawurlencode($waResepText) }}" target="_blank" rel="noopener"
            class="item item-resep" onclick="if (window.fbq) fbq('track', 'Contact');">
            <i class="fa fa-file-text-o"></i>
            <span>Kirim Resep</span>
        </a>
        <a href="{{ route('order.cart') }}" class="item {{ request()->routeIs('order.cart') ? 'active' : '' }}">
            <i class="fa fa-shopping-cart">
                @if ($cartCount > 0)
                    <span class="bn-badge">{{ $cartCount }}</span>
                @endif
            </i>
            <span>Keranjang</span>
        </a>
        @auth
            <a href="{{ route('customer.akun', ['id' => Auth::user()->id]) }}"
                class="item {{ request()->routeIs('customer.*', 'order.history') ? 'active' : '' }}">
                <i class="fa fa-user-o"></i>
                <span>Akun</span>
            </a>
        @else
            <a href="{{ route('login.form') }}" class="item {{ request()->routeIs('login.form') ? 'active' : '' }}">
                <i class="fa fa-sign-in"></i>
                <span>Masuk</span>
            </a>
        @endauth
    </nav>
    <!-- /BOTTOM NAV -->

    <!-- 🔽 Tambahkan floating button di sini -->
    <div class="wa-float">
        <button onclick="openWhatsApp()" class="wa-button">
            <img src="https://img.icons8.com/color/48/whatsapp--v1.png" alt="WhatsApp Icon">
        </button>
        <div class="wa-label">Konsultasi</div>
    </div>

    @php
        // wa.me wajib format internasional tanpa "+" / spasi / "-": 0812xxx -> 62812xxx
        $waNumber = preg_replace('/\D+/', '', $companySetting->telepon ?? '');
        if (\Illuminate\Support\Str::startsWith($waNumber, '0')) {
            $waNumber = '62' . substr($waNumber, 1);
        }
        $waText = 'Halo ' . ($companySetting->nama_perusahaan ?? 'Apotek') . ', saya mau konsultasi / tanya obat.';
    @endphp
    <script>
        function openWhatsApp() {
            if (window.fbq) {
                fbq('track', 'Contact');
            }
            window.open("https://wa.me/{{ $waNumber }}?text=" + encodeURIComponent(@json($waText)), "_blank");
        }
    </script>

    @if (session('cart_toast'))
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (!window.Swal) return;
                Swal.fire({
                    icon: 'success',
                    title: @json(session('cart_toast')),
                    showCancelButton: true,
                    confirmButtonText: 'Checkout sekarang',
                    cancelButtonText: 'Lanjut belanja',
                    confirmButtonColor: '#28a745',
                }).then(function(result) {
                    if (result.isConfirmed) {
                        window.location.href = @json(route('order.cart'));
                    }
                });
            });
        </script>
    @endif

    <style>
        .wa-float {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .wa-label {
            margin-top: 4px;
            font-size: 12px;
            font-weight: 600;
            color: #25D366;
            background-color: #fff;
            padding: 2px 8px;
            border-radius: 10px;
            box-shadow: 1px 1px 4px rgba(0, 0, 0, 0.2);
        }

        .wa-button {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            border: none;
            background-color: #25D366;
            box-shadow: 2px 2px 6px rgba(0, 0, 0, 0.3);
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.2s ease-in-out;
        }

        .wa-button:hover {
            transform: scale(1.1);
        }

        .wa-button img {
            width: 35px;
            height: 35px;
        }

        /* Naikkan sedikit di mobile supaya tidak menutupi tombol "Masuk" di
           bottom nav (lihat .app-bottom-nav). */
        @media (max-width: 768px) {
            .wa-float {
                bottom: 90px;
            }
        }
    </style>

</body>

</html>
