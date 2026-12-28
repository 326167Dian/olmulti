<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <link rel="icon" href="{{ asset('storage/' . $companySetting->logo) }}" type="image/png">
    <title>@yield('header', 'Inventory') | {{ $companySetting->nama_perusahaan }}</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="{{ asset('newadmin/assets/css/app.min.css') }}" rel="stylesheet">

    @stack('css')
    <style>
        .main .content {
            margin: 0 !important;
            width: 100% !important;
        }

        .main {
            padding-left: 0 !important;
            padding-top: 0 !important;
        }

        .main .container-fluid {
            padding-left: 0 !important;
        }

        /* Nama apotek berjalan dari kanan ke kiri di bawah logo MySIFA (sidebar). */
        .mysifa-marquee {
            width: 100%;
            overflow: hidden;
            white-space: nowrap;
            box-sizing: border-box;
        }

        .mysifa-marquee span {
            display: inline-block;
            padding-left: 100%;
            animation: mysifa-marquee-scroll 12s linear infinite;
            font-size: 0.8rem;
        }

        @keyframes mysifa-marquee-scroll {
            0% {
                transform: translateX(0);
            }

            100% {
                transform: translateX(-100%);
            }
        }

        /*
         * Logo MySIFA sengaja TIDAK memakai class "logo" bawaan Espire: script
         * newadmin/assets/js/app.min.js (fungsi setLogo()) menimpa paksa atribut
         * src pada setiap <img> di dalam ".side-nav .logo" ke path tema
         * (/assets/images/logo/logo.png dkk, yang tidak ada di proyek ini) setiap
         * kali sidebar di-toggle collapse/expand — itulah sebabnya logo hilang
         * setelah hide/unhide berulang. Class custom di bawah ini meniru tata
         * letak ".logo" bawaan tanpa ikut tersasar oleh selector tersebut.
         */
        .nav-logo .mysifa-logo-wrap {
            display: flex;
            align-items: center;
            width: 100%;
        }

        .side-nav.nav-menu-collapse:not(.nav-menu-quick-expand) .nav-logo .mysifa-logo-wrap {
            justify-content: center;
        }

        .side-nav.nav-menu-collapse:not(.nav-menu-quick-expand) .nav-logo .mysifa-logo-wrap img {
            height: 40px;
            max-height: 40px !important;
        }

        /*
         * Label menu sidebar yang panjang (mis. "Barang Masuk dari PBF",
         * "Edit/Retur/Hapus Pembelian") terpotong rata di tepi sidebar pada tema
         * Espire bawaan -- baris item punya tinggi/line-height TETAP (2.8rem) dan
         * teksnya dipaksa satu baris, jadi sisanya ketiban .side-nav{overflow-x:
         * hidden} alih-alih tampil. Dipaksa turun ke baris berikutnya (bukan
         * menembus ke kolom konten di sampingnya) supaya labelnya tetap kebaca.
         */
        .side-nav .nav-menu-item-title {
            white-space: normal !important;
            overflow: visible !important;
            word-break: break-word;
        }

        .side-nav .nav-menu-item>a {
            display: flex !important;
            align-items: center;
            white-space: normal !important;
            height: auto !important;
            min-height: 2.8rem;
            line-height: 1.3 !important;
            padding-top: 0.5rem;
            padding-bottom: 0.5rem;
        }

        .side-nav .nav-menu-item>a>i {
            flex-shrink: 0;
        }

        .side-nav .nav-submenu .nav-menu-item {
            height: auto !important;
        }
    </style>
</head>

<body>
    @php
        /** @var \App\Models\Admin $currentAdmin */
        $currentAdmin = \Illuminate\Support\Facades\Auth::guard('admin')->user();
        $adminAvatar = $currentAdmin->foto ? asset('storage/' . $currentAdmin->foto) : asset('newadmin/assets/images/avatars/default-avatar.jpg');

        // Modul yang sudah punya halaman/route sendiri: kolom flag admin => prefix nama route-nya.
        $columnRoutes = [
            'mpengguna' => 'inventory.admin.',
            'mheader' => 'inventory.setheader.',
            'mjenisbayar' => 'inventory.carabayar.',
            'mpelanggan' => 'inventory.pelanggan.',
            'msupplier' => 'inventory.supplier.',
            'msatuan' => 'inventory.satuan.',
            'mjenisobat' => 'inventory.jenisobat.',
            'mbarang' => 'inventory.barang.',
            'komisi' => 'inventory.komisi.',
            'mstok' => 'inventory.mstok.',
            'stok_kritis' => 'inventory.stok-kritis.',
            'stokopname' => 'inventory.stokopname.',
            'soharian' => 'inventory.soharian.',
            'jurnalkas' => 'inventory.jurnalkas.',
            'ujian' => 'inventory.ujian.',
            'orders' => 'inventory.orders.',
            'tbm' => 'inventory.trbmasuk.',
            'tbmpbf' => 'inventory.trbmasukpbf.',
            'byrkredit' => 'inventory.byrkredit.',
            'shiftkerja' => 'inventory.shiftkerja.',
            'cekdarah' => 'inventory.cekdarah.',
            'tpk' => 'inventory.trkasir.',
            'penjualansebelum' => 'inventory.penjualansebelum.',
            'catatan' => 'inventory.catatan.',
            'kehadiran' => 'inventory.kehadiran.',
            'lpitem' => 'inventory.lpitem.',
            'lpbrgmasuk' => 'inventory.lpbrgmasuk.',
            'lpkasir' => 'inventory.lpkasir.',
            'labapenjualan' => 'inventory.labapenjualan.',
            'labajenisobat' => 'inventory.labajenisobat.',
            'bundle' => 'inventory.bundle.',
            'neraca' => 'inventory.neraca.',
            'lapstokopname' => 'inventory.lapstokopname.',
            'lapbatch' => 'inventory.lapbatch.',
            'lprakobat' => 'inventory.lprakobat.',
            'lapkomisi' => 'inventory.lapkomisi.',
            'evaluasi' => 'inventory.evaluasi.',
            'gaji' => 'inventory.gaji.',
            'fitur' => 'inventory.fitur.',
        ];

        $activeModule = 'home';
        foreach ($columnRoutes as $routedColumn => $routePrefix) {
            if (request()->routeIs($routePrefix . '*')) {
                $activeModule = $routedColumn;
                break;
            }
        }
        if ($activeModule === 'home' && request()->routeIs('inventory.index')) {
            $activeModule = request()->query('module', 'home');
        }
    @endphp

    <div class="layout">
        <div class="vertical-layout">

            <!-- Header START -->
            <div class="header-text-dark header-nav layout-vertical">
                <div class="header-nav-wrap">
                    <div class="header-nav-left d-flex align-items-center">
                        <div class="header-nav-item desktop-toggle">
                            <div class="header-nav-item-select cursor-pointer">
                                <i class="nav-icon feather icon-menu icon-arrow-right"></i>
                            </div>
                        </div>
                        <div class="header-nav-item mobile-toggle">
                            <div class="header-nav-item-select cursor-pointer">
                                <i class="nav-icon feather icon-menu icon-arrow-right"></i>
                            </div>
                        </div>
                        <h4 class="mb-0 ms-2">@yield('header', 'Dashboard')</h4>
                    </div>
                    <div class="header-nav-right">
                        <div class="header-nav-item">
                            <div class="dropdown header-nav-item-select nav-profile">
                                <div class="toggle-wrapper" id="nav-profile-dropdown" data-bs-toggle="dropdown">
                                    <div class="avatar avatar-circle avatar-image" style="width: 35px; height: 35px; line-height: 35px;">
                                        <img src="{{ $adminAvatar }}" alt="">
                                    </div>
                                    <span class="fw-bold mx-1">{{ $currentAdmin->nama_lengkap }}</span>
                                    <i class="feather icon-chevron-down"></i>
                                </div>
                                <div class="dropdown-menu dropdown-menu-end">
                                    <div class="nav-profile-header">
                                        <div class="d-flex align-items-center">
                                            <div class="avatar avatar-circle avatar-image">
                                                <img src="{{ $adminAvatar }}" alt="">
                                            </div>
                                            <div class="d-flex flex-column ms-1">
                                                <span class="fw-bold text-dark">{{ $currentAdmin->nama_lengkap }}</span>
                                                <span class="font-size-sm">{{ ucfirst($currentAdmin->akses_level) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                    @if (\App\Models\Fitur::isEcommerceAktif())
                                        <a href="{{ route('backend.dashboard') }}" class="dropdown-item">
                                            <div class="d-flex align-items-center">
                                                <i class="font-size-lg me-2 feather icon-grid"></i>
                                                <span>Dashboard E-Commerce</span>
                                            </div>
                                        </a>
                                    @endif
                                    <a href="{{ route('admin.profile.edit') }}" class="dropdown-item">
                                        <div class="d-flex align-items-center">
                                            <i class="font-size-lg me-2 feather icon-user"></i>
                                            <span>Edit Profil</span>
                                        </div>
                                    </a>
                                    <a href="javascript:void(0)" class="dropdown-item" onclick="logoutConfirm(event)">
                                        <div class="d-flex align-items-center">
                                            <i class="font-size-lg me-2 feather icon-log-out"></i>
                                            <span>Logout</span>
                                        </div>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Header END -->

            <!-- Side Nav START -->
            <div class="side-nav vertical-menu nav-menu-light scrollable">
                <div class="nav-logo flex-column">
                    <div class="w-100 mysifa-logo-wrap">
                        <img class="img-fluid" id="mysifa-logo"
                            src="{{ asset('newadmin/assets/images/mysifalogo.png') }}" style="max-height: 70px;"
                            alt="MySIFA - Smart Inventory For Apotek">
                    </div>
                    <div class="mobile-close">
                        <i class="icon-arrow-left feather"></i>
                    </div>
                </div>
                <div class="mysifa-marquee px-2 mb-2">
                    <span class="fw-semibold text-muted">{{ \Illuminate\Support\Facades\DB::table('setheader')->value('satu') ?? 'APOTEK' }}</span>
                </div>
                <ul class="nav-menu">
                    @unless (\App\Models\Fitur::isTransisiAktif())
                        <li class="nav-menu-item {{ $activeModule === 'home' ? 'active' : '' }}">
                            <a href="{{ route('inventory.index') }}">
                                <i class="feather icon-home"></i>
                                <span class="nav-menu-item-title">Dashboard</span>
                            </a>
                        </li>
                    @endunless

                    @php
                        $sidebarIcons = [
                            'mpengguna' => 'icon-user',
                            'mheader' => 'icon-align-center',
                            'mjenisbayar' => 'icon-credit-card',
                            'mpelanggan' => 'icon-users',
                            'msupplier' => 'icon-truck',
                            'msatuan' => 'icon-flag',
                            'mjenisobat' => 'icon-tag',
                            'mbarang' => 'icon-package',
                            'komisi' => 'icon-percent',
                            'ujian' => 'icon-file-text',
                            'mstok' => 'icon-bar-chart-2',
                            'stok_kritis' => 'icon-alert-triangle',
                            'stokopname' => 'icon-clipboard',
                            'soharian' => 'icon-printer',
                            // 'kartustok' => 'icon-repeat', -- modul tidak dipakai, lihat Admin::PERMISSION_GROUPS
                            'jurnalkas' => 'icon-book',
                            'orders' => 'icon-send',
                            'tbm' => 'icon-download',
                            'tbmpbf' => 'icon-download',
                            'byrkredit' => 'icon-check-square',
                            'cekdarah' => 'icon-droplet',
                            'shiftkerja' => 'icon-clock',
                            'tpk' => 'icon-shopping-cart',
                            'penjualansebelum' => 'icon-rotate-ccw',
                            'catatan' => 'icon-edit-3',
                            'kehadiran' => 'icon-user-check',
                            'lpitem' => 'icon-printer',
                            'lpbrgmasuk' => 'icon-printer',
                            'lpkasir' => 'icon-printer',
                            'labapenjualan' => 'icon-printer',
                            'labajenisobat' => 'icon-printer', // Detail Jenis Penjualan
                            'bundle' => 'icon-tag',
                            // 'lpsupplier' => 'icon-printer', -- modul dihapus, lihat Admin::PERMISSION_GROUPS
                            // 'lppelanggan' => 'icon-printer', -- modul dihapus, lihat Admin::PERMISSION_GROUPS
                            'neraca' => 'icon-printer',
                            'lapstokopname' => 'icon-printer',
                            'lapbatch' => 'icon-printer',
                            'lprakobat' => 'icon-printer',
                            'lapkomisi' => 'icon-printer',
                            'evaluasi' => 'icon-printer',
                            'gaji' => 'icon-dollar-sign',
                            'fitur' => 'icon-key',
                        ];

                        $groupIcons = [
                            'Data Master' => 'icon-box',
                            'Inventory' => 'icon-shopping-bag',
                            'Transaksi' => 'icon-repeat',
                            'Laporan' => 'icon-file-text',
                        ];

                        // "Laporan > Komisi Pegawai" & "Evaluasi Pegawai" TIDAK ada di
                        // Admin::PERMISSION_GROUPS (tidak ada 1 kolom flag yang cocok untuk
                        // keduanya -- lihat catatan kelas InventoryLapkomisiController/
                        // InventoryEvaluasiController) -- disuntikkan manual ke sini,
                        // bukan lewat mekanisme flag standar.
                        $extraLaporanItems = [];
                        if ($currentAdmin->isPemilik() && strtoupper((string) $currentAdmin->komisi) === 'Y') {
                            $extraLaporanItems['lapkomisi'] = 'Komisi Pegawai';
                        }
                        if ($currentAdmin->isPemilik()) {
                            $extraLaporanItems['evaluasi'] = 'Evaluasi Pegawai';
                        }

                        // "Data Master > Gaji Karyawan" -- TIDAK ada di
                        // Admin::PERMISSION_GROUPS (tidak ada kolom flag admin, modul
                        // ini KHUSUS pemilik mengikuti legacy Yasfi's
                        // `$_SESSION['level'] != 'pemilik'`) -- disuntikkan manual di
                        // sini, sama seperti $extraLaporanItems di atas. Slip Gaji &
                        // Rekap Gaji dijangkau dari dalam halaman Gaji Karyawan sendiri,
                        // tidak jadi entri sidebar terpisah.
                        $extraDataMasterItems = [];
                        if ($currentAdmin->isPemilik()) {
                            $extraDataMasterItems['gaji'] = 'Gaji Karyawan';
                        }

                        // "Data Master > Pengaturan Fitur" -- TIDAK ada di
                        // Admin::PERMISSION_GROUPS, khusus pemilik DENGAN flag vendor
                        // admin.mysifa='Y' (lihat Admin::isMySifa() & catatan class
                        // InventoryFiturController), disuntikkan manual sama seperti
                        // $extraDataMasterItems['gaji'] di atas.
                        if ($currentAdmin->isPemilik() && $currentAdmin->isMySifa()) {
                            $extraDataMasterItems['fitur'] = 'Pengaturan Fitur';
                        }
                    @endphp

                    @foreach (\App\Models\Admin::PERMISSION_GROUPS as $groupName => $items)
                        @php
                            $visibleItems = collect($items)->filter(fn($label, $column) => $currentAdmin->hasModuleAccess($column));
                            if ($groupName === 'Laporan') {
                                $visibleItems = $visibleItems->merge($extraLaporanItems);
                            }
                            if ($groupName === 'Data Master') {
                                $visibleItems = $visibleItems->merge($extraDataMasterItems);
                            }
                            if ($groupName === 'Transaksi') {
                                // "Kehadiran Pegawai" TETAP di kolom flag 'kehadiran' milik
                                // grup Transaksi (dipakai form centang izin Operator), tapi
                                // SENGAJA dikeluarkan dari render submenu Transaksi di sini --
                                // dirender sebagai grup sidebar sendiri sejajar Data
                                // Master/Inventory/Transaksi/Laporan/Program Promo (lihat blok
                                // "KEHADIRAN PEGAWAI" di bawah, setelah Program Promo), bukan
                                // jadi sub-item Transaksi, atas permintaan user 2026-09-17.
                                $visibleItems = $visibleItems->except('kehadiran');
                            }

                            // Masa transisi (lihat EnsureNotInTransisi/Fitur::isTransisiAktif())
                            // -- sidebar dipaksa cuma menyisakan Buka/Tutup Kasir & Penjualan/
                            // Kasir, berapa pun banyaknya flag lain yang admin ini sebenarnya
                            // punya. 'fitur' (Pengaturan Fitur) TETAP disisakan juga -- kalau
                            // tidak, vendor/mysifa yang mengaktifkan masa transisi ini jadi
                            // tidak kelihatan jalan lagi untuk menonaktifkannya lewat sidebar
                            // (hanya muncul untuk akun pemilik+mysifa, lihat
                            // $extraDataMasterItems['fitur'] di atas -- aman disisakan untuk
                            // admin lain karena memang tidak pernah ter-merge untuk mereka).
                            // Ditempatkan PALING TERAKHIR (bukan di awal filter) supaya tetap
                            // berlaku biarpun $extraLaporanItems/$extraDataMasterItems sempat
                            // ikut ter-merge sebelumnya.
                            if (\App\Models\Fitur::isTransisiAktif()) {
                                $visibleItems = $visibleItems->only(['shiftkerja', 'tpk', 'fitur']);
                            }
                        @endphp
                        @if ($visibleItems->isNotEmpty())
                            <li class="nav-group-title">{{ strtoupper($groupName) }}</li>
                            <li class="nav-submenu">
                                <a class="nav-submenu-title" href="javascript:void(0)">
                                    <i class="feather {{ $groupIcons[$groupName] ?? 'icon-folder' }}"></i>
                                    <span>{{ $groupName }}</span>
                                    <i class="nav-submenu-arrow"></i>
                                </a>
                                <ul class="nav-menu menu-collapse">
                                    @foreach ($visibleItems as $column => $label)
                                        <li class="nav-menu-item {{ $activeModule === $column ? 'active' : '' }}">
                                            <a href="{{ isset($columnRoutes[$column]) ? route($columnRoutes[$column] . 'index') : route('inventory.index', ['module' => $column]) }}">
                                                <i class="feather {{ $sidebarIcons[$column] ?? 'icon-circle' }}"></i>
                                                <span class="nav-menu-item-title">{{ $label }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </li>
                        @endif
                    @endforeach

                    {{-- "Program Promo > Bundle/Paket Produk" -- tidak ada di
                    Admin::PERMISSION_GROUPS sama sekali (tidak ada kolom flag untuk
                    modul ini, legacy sendiri menampilkan menu ini tanpa syarat apapun
                    ke semua admin yang login) -- disuntikkan manual di sini sebagai
                    grup sidebar sendiri, bukan lewat mekanisme flag standar. Disembunyikan
                    total saat masa transisi aktif, sama seperti blok lain di bawah. --}}
                    @unless (\App\Models\Fitur::isTransisiAktif())
                        <li class="nav-group-title">PROGRAM PROMO</li>
                        <li class="nav-submenu">
                            <a class="nav-submenu-title" href="javascript:void(0)">
                                <i class="feather icon-percent"></i>
                                <span>Program Promo</span>
                                <i class="nav-submenu-arrow"></i>
                            </a>
                            <ul class="nav-menu menu-collapse">
                                <li class="nav-menu-item {{ $activeModule === 'bundle' ? 'active' : '' }}">
                                    <a href="{{ route('inventory.bundle.index') }}">
                                        <i class="feather icon-tag"></i>
                                        <span class="nav-menu-item-title">Bundle/Paket Produk</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endunless

                    {{-- "Kehadiran Pegawai" -- sejajar Data Master/Inventory/Transaksi/
                    Laporan/Program Promo (grup sidebar sendiri, bukan sub-item Transaksi),
                    atas permintaan user 2026-09-17. Tetap digerbang flag 'kehadiran' yang
                    sama seperti di Admin::PERMISSION_GROUPS -- lihat pengecualian
                    ->except('kehadiran') di render grup Transaksi di atas. --}}
                    @if ($currentAdmin->hasModuleAccess('kehadiran') && ! \App\Models\Fitur::isTransisiAktif())
                        <li class="nav-group-title">KEHADIRAN PEGAWAI</li>
                        <li class="nav-submenu">
                            <a class="nav-submenu-title" href="javascript:void(0)">
                                <i class="feather icon-user-check"></i>
                                <span>Kehadiran Pegawai</span>
                                <i class="nav-submenu-arrow"></i>
                            </a>
                            <ul class="nav-menu menu-collapse">
                                <li class="nav-menu-item {{ $activeModule === 'kehadiran' ? 'active' : '' }}">
                                    <a href="{{ route('inventory.kehadiran.index') }}">
                                        <i class="feather icon-user-check"></i>
                                        <span class="nav-menu-item-title">Kehadiran Pegawai</span>
                                    </a>
                                </li>
                            </ul>
                        </li>
                    @endif

                    {{-- Tutorial modul inventory (17 tutorial bergambar), dibuka di tab baru. --}}
                    <li class="nav-group-title">BANTUAN</li>
                    <li class="nav-menu-item">
                        <a href="{{ route('inventory.tutorial.index') }}" target="_blank" rel="noopener">
                            <i class="feather icon-book-open"></i>
                            <span class="nav-menu-item-title">Tutorial Inventory</span>
                        </a>
                    </li>

                    <li class="nav-menu-item">
                        <a href="javascript:void(0)" onclick="logoutConfirm(event)">
                            <i class="feather icon-log-out"></i>
                            <span class="nav-menu-item-title">Logout</span>
                        </a>
                    </li>
                </ul>
            </div>
            <!-- Side Nav END -->

            <!-- Content START -->
            <div class="content">
                <div class="main">
                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if (session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif

                    @yield('content')
                </div>

                <!-- Footer START -->
                <div class="footer">
                    <div class="footer-content">
                        <p class="mb-0">Copyright &copy; {{ date('Y') }} <a href="#">Apotek E-Commerce</a>. All rights reserved.</p>
                    </div>
                </div>
                <!-- Footer END -->
            </div>
            <!-- Content END -->
        </div>
    </div>
    <!-- ./layout -->

    <form id="keluar-app" action="{{ route('backend.logout') }}" method="POST" class="d-none">
        @csrf
    </form>

    <script src="{{ asset('newadmin/assets/js/vendors.min.js') }}"></script>
    <script src="{{ asset('newadmin/assets/vendors/datatables/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('newadmin/assets/vendors/datatables/dataTables.bootstrap.min.js') }}"></script>
    <script src="{{ asset('newadmin/assets/js/app.min.js') }}"></script>
    <script src="{{ asset('plugins/sweetalert/sweetalert2.all.min.js') }}"></script>

    <script>
        $(function() {
            $('#example1').DataTable({
                responsive: true,
                autoWidth: false
            });
        });

        function logoutConfirm(e) {
            e.preventDefault();
            Swal.fire({
                title: 'Yakin ingin logout?',
                text: "Kamu akan keluar dari aplikasi.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, logout!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('keluar-app').submit();
                }
            });
        }

        function confirmDelete(formId, label) {
            Swal.fire({
                title: 'Konfirmasi Hapus Data?',
                html: "Data yang dihapus <strong>" + label + "</strong> tidak dapat dikembalikan!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, dihapus',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById(formId).submit();
                }
            });
        }

        function confirmRestore(formId, label) {
            Swal.fire({
                title: 'Kembalikan Transaksi Ini?',
                html: "Transaksi <strong>" + label + "</strong> akan aktif lagi dan stok barang akan dikurangi lagi sesuai qty transaksi.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Ya, kembalikan',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById(formId).submit();
                }
            });
        }

        // Perbaikan global: dropdown Bootstrap (mis. kolom "Aksi" di tabel manapun)
        // yang letaknya di dalam `.table-responsive` (overflow-x:auto -- otomatis
        // membuat overflow-y ikut clipping, bukan cuma sumbu horizontal) bisa
        // terpotong/tidak bisa diklik kalau menu-nya jatuh di luar area yang
        // kelihatan -- baru benar-benar terasa di tabel yang KOLOMNYA BANYAK
        // (sampai perlu scroll horizontal), makanya baru ketahuan di modul
        // Penjualan/Kasir & Pesan Barang, bukan di tabel yang lebih sempit. Ini akar
        // masalah "tombol Hapus di dalam dropdown tidak bisa diklik" yang pernah
        // dicoba diperbaiki sebelumnya (2026-09-06) dengan mengganti pola JS-nya --
        // ternyata bukan soal JS, tapi CSS clipping ini. Diperbaiki dengan
        // menghilangkan sementara overflow-nya SELAMA dropdown terbuka saja (supaya
        // scroll horizontal tabel tetap normal saat dropdown tertutup).
        $(document).on('show.bs.dropdown', function (e) {
            $(e.target).closest('.table-responsive').css('overflow', 'visible');
        });
        $(document).on('hide.bs.dropdown', function (e) {
            $(e.target).closest('.table-responsive').css('overflow', '');
        });
    </script>

    @if (request()->routeIs('inventory.trkasir.*') || request()->routeIs('inventory.penjualansebelum.*'))
        {{-- Modul Penjualan/Kasir butuh lebar layar penuh (banyak kolom form/tabel) --
             sidebar otomatis diciutkan begitu modul ini dibuka, meniru persis apa yang
             dilakukan klik tombol collapse (.desktop-toggle) di app.min.js (Core.headerNav()),
             tapi pakai addClass (bukan toggleClass) supaya hasilnya selalu ciut terlepas dari
             state sebelumnya. Halaman modul lain tidak terpengaruh -- ini bukan preferensi
             tersimpan, murni per-kunjungan ke rute inventory.trkasir.* ATAU
             inventory.penjualansebelum.* (layar edit.blade.php yang sama, dipakai bersama
             lewat dua gerbang -- lihat catatan $routePrefix di
             InventoryTrkasirController::edit()). --}}
        <script>
            $(function() {
                $('.side-nav').addClass('nav-menu-collapse');
                $('.header-nav').addClass('is-collapse');
                $('.content').addClass('is-collapse');
            });
        </script>
    @endif

    @stack('scripts')
</body>

</html>
