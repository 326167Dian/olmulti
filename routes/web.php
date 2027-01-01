<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerCekDarahController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomepageController;
use App\Http\Controllers\HubQrisWebhookController;
use App\Http\Controllers\BiteshipWebhookController;
use App\Http\Controllers\KurirInstanController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\TestimoniController;
use App\Http\Controllers\VideoEdukasiController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\CompanySettingController;
use App\Http\Controllers\BannerController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\LokasiAntarController;
use App\Http\Controllers\ResellerReportController;
use App\Http\Controllers\ResellerController;
use App\Http\Controllers\AdminProfileController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InventoryAdminController;
use App\Http\Controllers\InventorySetheaderController;
use App\Http\Controllers\InventoryCarabayarController;
use App\Http\Controllers\InventoryPelangganController;
use App\Http\Controllers\InventoryCekdarahController;
use App\Http\Controllers\InventoryKonselingController;
use App\Http\Controllers\InventoryMesoController;
use App\Http\Controllers\InventoryPioController;
use App\Http\Controllers\InventoryPtoController;
use App\Http\Controllers\InventoryCppController;
use App\Http\Controllers\InventoryHomecareController;
use App\Http\Controllers\InventorySwamedikasiController;
use App\Http\Controllers\InventorySupplierController;
use App\Http\Controllers\InventorySatuanController;
use App\Http\Controllers\InventoryJenisobatController;
use App\Http\Controllers\InventoryBarangController;
use App\Http\Controllers\InventorySatuanBarangController;
use App\Http\Controllers\InventoryKomisiController;
use App\Http\Controllers\InventoryUjianController;
use App\Http\Controllers\InventoryPoinController;
use App\Http\Controllers\InventoryOrdersController;
use App\Http\Controllers\InventoryTrbmasukController;
use App\Http\Controllers\InventoryTrbmasukPbfController;
use App\Http\Controllers\InventoryByrkreditController;
use App\Http\Controllers\InventoryShiftkerjaController;
use App\Http\Controllers\InventoryPenjualansebelumController;
use App\Http\Controllers\InventoryTrkasirController;
use App\Http\Controllers\InventoryLpkasirController;
use App\Http\Controllers\InventoryLabapenjualanController;
use App\Http\Controllers\InventoryLabajenisobatController;
use App\Http\Controllers\InventoryBundleController;
use App\Http\Controllers\InventoryNeracaController;
use App\Http\Controllers\InventoryLapkomisiController;
use App\Http\Controllers\InventoryEvaluasiController;
use App\Http\Controllers\InventoryFiturController;
use App\Http\Controllers\InventoryAbsensiController;
use App\Http\Controllers\InventoryCutiController;
use App\Http\Controllers\InventoryGajiController;
use App\Http\Controllers\InventoryGajiDetailController;
use App\Http\Controllers\InventoryJadwalShiftController;
use App\Http\Controllers\InventoryKehadiranController;
use App\Http\Controllers\InventoryLemburController;
use App\Http\Controllers\InventoryMasterShiftController;
use App\Http\Controllers\InventoryRekapGajiController;
use App\Http\Controllers\InventoryLapstokopnameController;
use App\Http\Controllers\InventoryMstokController;
use App\Http\Controllers\InventoryStokKritisController;
use App\Http\Controllers\InventoryStokopnameController;
use App\Http\Controllers\InventoryStokopnameHarianController;
use App\Http\Controllers\InventoryCatatanController;
use App\Http\Controllers\InventoryJurnalkasController;
use App\Http\Controllers\InventoryLpitemController;
use App\Http\Controllers\InventoryLpbrgmasukController;

// Fitur 'E-Commerce' (tabel fitur, lihat Fitur::isEcommerceAktif()) menentukan
// tampilan awal domain: aktif -> /home-page (toko online), nonaktif ->
// /inventory. Diatur lewat halaman inventory/Pengaturan Fitur.
Route::get('/', function () {
    return redirect(\App\Models\Fitur::isEcommerceAktif() ? route('home-page') : '/inventory');
});

// Auto SEO -- sitemap, robots.txt & file kunci IndexNow. Selalu aktif.
Route::get('sitemap.xml', [\App\Http\Controllers\SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->name('seo.robots');
Route::get('{key}.txt', [\App\Http\Controllers\SeoController::class, 'indexNowKey'])
    ->where('key', '[a-f0-9]{32}')
    ->name('seo.indexnow-key');

// Login admin/staf (username & password) -- selalu bisa diakses walau fitur
// e-commerce nonaktif, supaya admin tetap bisa masuk ke /inventory.
Route::get('/staf', [LoginController::class, 'adminLoginForm'])->name('admin.login.form')->middleware('prevent.back.history');
Route::post('/staf', [LoginController::class, 'adminLogin'])->name('admin.login');
Route::post('backend/logout', [LoginController::class, 'logoutBackend'])->name('backend.logout');

// Webhook pembayaran -- dipanggil server Midtrans/hub QRIS GDC, server-to-server
// dan tidak boleh digerbang fitur e-commerce ataupun login.
Route::post('/midtrans-callback', [OrderController::class, 'callback']);
Route::post('/webhooks/hub-qris/notification', [HubQrisWebhookController::class, 'notification'])->name('hub-qris.webhook');
// Status kurir instan (GoSend/Grab) dari Biteship -- lihat BiteshipWebhookController.
Route::post('/webhooks/biteship/{token}', [BiteshipWebhookController::class, 'handle'])->name('biteship.webhook');

// Semua halaman toko online (e-commerce) -- digerbang fitur 'E-Commerce'.
// Jika nonaktif, redirect ke /inventory, lihat App\Http\Middleware\EnsureEcommerceActive.
Route::middleware('ecommerce.active')->group(function () {
    // Login pelanggan/member (Google saja)
    Route::get('/login', [LoginController::class, 'loginForm'])->name('login.form')->middleware('prevent.back.history');
    Route::post('/logout', [LoginController::class, 'logoutFrontend'])->name('logout');

    Route::get('auth/google', [LoginController::class, 'redirectToGoogle'])->name('google.login');
    Route::get('auth/google/callback', [LoginController::class, 'handleGoogleCallback']);

    // Reseller -- masuk lewat akun Google yang sama dengan customer (lihat
    // LoginController::redirectToGoogleForReseller()/handleGoogleCallback()), profil
    // reseller ('resellers' table) terpisah dari data akun 'users'.
    Route::prefix('reseller')->name('reseller.')->group(function () {
        Route::get('/auth/google', [LoginController::class, 'redirectToGoogleForReseller'])->name('google');
        Route::get('/register', [ResellerController::class, 'register'])->name('register');
        Route::post('/register', [ResellerController::class, 'store'])->name('store');
        Route::get('/', [ResellerController::class, 'home'])->name('home');
        Route::get('/pelanggan/{userId}', [ResellerController::class, 'pelangganDetail'])->name('pelanggan.detail');
        Route::get('/profil', [ResellerController::class, 'editProfil'])->name('profil.edit');
        Route::put('/profil', [ResellerController::class, 'updateProfil'])->name('profil.update');
    });

    Route::get('/home-page', [HomepageController::class, 'index'])->name('home-page');

    // Route Product

    Route::get('/produk/detail/{id}', [ProductController::class, 'detail'])->name('produk.detail')->middleware('track.visit');
    Route::get('/produk/kategori/{id}', [ProductController::class, 'produkKategori'])->name('produk.kategori')->middleware('track.visit');
    Route::get('/produk/cari', [ProductController::class, 'search'])->name('produk.search')->middleware('track.visit');
    // Bisa diakses tanpa login (pengunjung dari iklan). Tamu disimpan di keranjang
    // session (App\Services\GuestCart) dan diminta login saat membuka keranjang/checkout.
    Route::get('/produk/all', [ProductController::class, 'index'])->name('produk.all')->middleware('track.visit');
    Route::post('add-to-cart/{id}', [OrderController::class, 'addToCart'])->name('order.addToCart');
    Route::get('cart', [OrderController::class, 'viewCart'])->name('order.cart');

    Route::get('/artikel/all', [ArticleController::class, 'indexFrontend'])->name('artikel.all')->middleware('track.visit');
    Route::get('/artikel/{slug}', [ArticleController::class, 'show'])->name('article.show')->middleware('track.visit');

    Route::get('/testimoni/all', [TestimoniController::class, 'indexFrontend'])->name('testimoni.all')->middleware('track.visit');

    Route::get('/video-edukasi/all', [VideoEdukasiController::class, 'indexFrontend'])->name('video-edukasi.all')->middleware('track.visit');
    Route::get('/video-edukasi/{slug}', [VideoEdukasiController::class, 'show'])->name('video-edukasi.show')->middleware('track.visit');

    Route::middleware('is.customer')->group(function () {
        //route untuk Menampilkan halaman Akun Customer
        Route::get('/customer/akun/{id}', [CustomerController::class, 'akun'])->name('customer.akun');
        Route::put('/customer/updateakun/{id}', [CustomerController::class, 'updateAkun'])->name('customer.updateakun');
        // History Cek Darah (self-service, ditautkan ke tabel pelanggan lewat email)
        Route::get('/customer/cek-darah', [CustomerCekDarahController::class, 'index'])->name('customer.cekdarah.index');
        Route::post('/customer/cek-darah/link', [CustomerCekDarahController::class, 'link'])->name('customer.cekdarah.link');
        Route::get('/customer/cek-darah/{id}', [CustomerCekDarahController::class, 'detail'])->name('customer.cekdarah.detail');
        // Route untuk menambahkan produk ke keranjang
        Route::post('cart/update/{id}', [OrderController::class, 'updateCart'])->name('order.updateCart');
        Route::post('remove/{id}', [OrderController::class, 'removeFromCart'])->name('order.remove');
        Route::post('/order/select-pickup', [OrderController::class, 'selectPickup'])->name('order.selectPickup');
        Route::post('update-ongkir', [OrderController::class, 'updateOngkir'])->name('order.update-ongkir');
        Route::post('/order/kurir-instan/tarif', [KurirInstanController::class, 'rates'])->name('order.kurir-instan.rates');
        Route::match(['get', 'post'], 'select-payment', [OrderController::class, 'selectPayment'])->name('order.selectpayment');
        Route::match(['get', 'post'], 'select-shipping', [OrderController::class, 'selectShipping'])->name('order.selectShipping');

        Route::get('/order/complete', [OrderController::class, 'complete'])->name('order.complete');

        Route::get('history', [OrderController::class, 'orderHistory'])->name('order.history');
        Route::get('order/invoice/{id}', [OrderController::class, 'invoiceFrontend'])->name('order.invoice');
        Route::post('/order/cod', [OrderController::class, 'cod'])->name('order.cod');
        Route::post('/order/bank-transfer', [OrderController::class, 'bankTransfer'])->name('order.bank_transfer');

        // QRIS Otomatis (GDC Pay lewat hub mysifacenter.my.id) -- lihat HubQrisService.
        Route::post('/order/qris-gdc', [OrderController::class, 'createGdcQris'])->name('order.qris-gdc.create');
        Route::get('/order/qris-gdc/{reference}', [OrderController::class, 'showGdcQris'])->name('order.qris-gdc.show');
        Route::get('/order/qris-gdc/{reference}/status', [OrderController::class, 'statusGdcQris'])->name('order.qris-gdc.status');

        // Testimoni (satu testimoni per pelanggan, hanya yang pernah belanja)
        Route::get('/customer/testimoni', [TestimoniController::class, 'form'])->name('customer.testimoni.form');
        Route::post('/customer/testimoni', [TestimoniController::class, 'store'])->name('customer.testimoni.store');
    });
});

// Setting profil perusahaan & profil admin -- SENGAJA di luar gerbang
// 'ecommerce.active': company_settings juga dipakai modul non-ecommerce
// (mis. kehadiran_lat/kehadiran_lng dikonsumsi InventoryKehadiranController),
// dan profil admin harus tetap bisa diubah walau fitur e-commerce nonaktif.
Route::prefix('/backend')->middleware('auth:admin')->group(function () {
    Route::get('/company-setting', [CompanySettingController::class, 'index'])->name('company-setting.index');
    Route::post('/company-setting', [CompanySettingController::class, 'store'])->name('company-setting.store');
    Route::put('/company-setting/{id}', [CompanySettingController::class, 'update'])->name('company-setting.update');

    Route::get('/profile', [AdminProfileController::class, 'edit'])->name('admin.profile.edit');
    Route::put('/profile', [AdminProfileController::class, 'update'])->name('admin.profile.update');
    Route::put('/profile/bank', [AdminProfileController::class, 'updateBank'])->name('admin.profile.update-bank');
    Route::put('/profile/password', [AdminProfileController::class, 'updatePassword'])->name('admin.profile.update-password');
});

// Panel admin e-commerce (kelola produk/pesanan/konten toko online) --
// digerbang fitur 'E-Commerce' juga, supaya user manapun (termasuk admin yang
// sudah login) tidak bisa mengelola ataupun berpindah ke halaman e-commerce
// saat fiturnya nonaktif. Lihat App\Http\Middleware\EnsureEcommerceActive.
Route::prefix('/backend')->middleware(['auth:admin', 'ecommerce.active'])->group(function () {
    // Dashboard backend
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('backend.dashboard');
    Route::get('/dashboard/check-new-order', [DashboardController::class, 'checkNewOrder'])->name('backend.dashboard.checkNewOrder');

    // Customer
    Route::get('/customer', [CustomerController::class, 'index'])->name('customer.index');
    Route::get('/customer/{customer}', [CustomerController::class, 'show'])->name('customer.show');
    Route::get('/customer-data', [CustomerController::class, 'data'])->name('backend.customer.data');
    Route::put('/customer/{customer}/update-komisi', [CustomerController::class, 'updateKomisi'])->name('customer.updateKomisi');
    Route::delete('/customer/{customer}', [CustomerController::class, 'destroy'])->name('customer.destroy');

    // Reseller (laporan, read-only -- tidak ada route store/update/destroy dengan sengaja)
    Route::get('/reseller-report', [ResellerReportController::class, 'index'])->name('reseller-report.index');
    Route::get('/reseller-report/{reseller}', [ResellerReportController::class, 'show'])->name('reseller-report.show');
    Route::get('/reseller-report/{reseller}/pelanggan/{userId}', [ResellerReportController::class, 'pelangganDetail'])->name('reseller-report.pelanggan');

    // Product
    Route::get('/product', [ProductController::class, 'indexbackend'])->name('product.index');
    Route::get('/product/select-category', [ProductController::class, 'selectCategory'])->name('product.selectCategory');
    Route::get('/product-select-category-data', [ProductController::class, 'selectCategoryData'])->name('backend.product.selectCategoryData');
    Route::get('/product/gambar-tidak-lengkap', [ProductController::class, 'missingImage'])->name('product.missingImage');
    Route::get('/product-missing-image-data', [ProductController::class, 'missingImageData'])->name('backend.product.missingImageData');
    Route::get('/product/display-jenis-obat', [ProductController::class, 'displayJenisObat'])->name('product.displayJenisObat');
    Route::get('/product-display-jenis-obat-data', [ProductController::class, 'displayJenisObatData'])->name('backend.product.displayJenisObatData');
    Route::put('/product/{product}/update-display', [ProductController::class, 'updateDisplay'])->name('product.updateDisplay');
    Route::put('/product/{product}/update-image', [ProductController::class, 'updateImage'])->name('product.updateImage');
    Route::put('/product/{product}/update-ket-barang', [ProductController::class, 'updateKetBarangInline'])->name('product.updateKetBarang');
    Route::put('/product/{product}/update-category', [ProductController::class, 'updateCategory'])->name('product.updateCategory');
    Route::put('/product/{product}/update-jenisobat', [ProductController::class, 'updateJenisobat'])->name('product.updateJenisobat');
    Route::get('/product/{product}/edit', [ProductController::class, 'edit'])->name('product.edit');
    Route::put('/product/{product}', [ProductController::class, 'update'])->name('product.update');
    Route::get('/product/{product}', [ProductController::class, 'show'])->name('product.show');
    Route::get('/product-data', [ProductController::class, 'data'])->name('backend.product.data');
    Route::post('/product/multiple-update-status', [ProductController::class, 'multipleUpdateStatus'])->name('backend.product.multipleUpdateStatus');


    // category
    Route::resource('category', CategoryController::class);
    Route::get('/category-data', [CategoryController::class, 'data'])->name('backend.category.data');

    // Order backend
    Route::get('pesanan-proses', [OrderController::class, 'statusProses'])->name('pesanan.proses');
    Route::get('pesanan-selesai', [OrderController::class, 'statusSelesai'])->name('pesanan.selesai');

    // Article
    Route::get('/article', [ArticleController::class, 'index'])->name('article.index');
    Route::get('/article/create', [ArticleController::class, 'create'])->name('article.create');
    Route::post('/article', [ArticleController::class, 'store'])->name('article.store');
    Route::get('/article/{article}/edit', [ArticleController::class, 'edit'])->name('article.edit');
    Route::put('/article/{article}', [ArticleController::class, 'update'])->name('article.update');
    Route::delete('/article/{article}', [ArticleController::class, 'destroy'])->name('article.destroy');
    Route::get('/article-data', [ArticleController::class, 'data'])->name('backend.article.data');

    // Video Edukasi
    Route::get('/video-edukasi', [VideoEdukasiController::class, 'index'])->name('video-edukasi.index');
    Route::get('/video-edukasi/create', [VideoEdukasiController::class, 'create'])->name('video-edukasi.create');
    Route::post('/video-edukasi', [VideoEdukasiController::class, 'store'])->name('video-edukasi.store');
    Route::get('/video-edukasi/{videoEdukasi}/edit', [VideoEdukasiController::class, 'edit'])->name('video-edukasi.edit');
    Route::put('/video-edukasi/{videoEdukasi}', [VideoEdukasiController::class, 'update'])->name('video-edukasi.update');
    Route::delete('/video-edukasi/{videoEdukasi}', [VideoEdukasiController::class, 'destroy'])->name('video-edukasi.destroy');
    Route::get('/video-edukasi-data', [VideoEdukasiController::class, 'data'])->name('video-edukasi.data');

    // Testimoni (admin bisa edit/hapus testimoni pelanggan manapun)
    Route::get('/testimoni', [TestimoniController::class, 'adminIndex'])->name('backend.testimoni.index');
    Route::get('/testimoni-data', [TestimoniController::class, 'data'])->name('backend.testimoni.data');
    Route::get('/testimoni/{testimoni}/edit', [TestimoniController::class, 'edit'])->name('backend.testimoni.edit');
    Route::put('/testimoni/{testimoni}', [TestimoniController::class, 'update'])->name('backend.testimoni.update');
    Route::delete('/testimoni/{testimoni}', [TestimoniController::class, 'destroy'])->name('backend.testimoni.destroy');


    // pesanan proses
    Route::get('/pesanan-proses', [OrderController::class, 'processOrder'])->name('pesanan.proses');
    Route::get('/pesanan-proses/{id}/edit', [OrderController::class, 'statusDetail'])->name('pesanan.proses.detail');
    Route::put('/pesanan-proses/{id}', [OrderController::class, 'statusUpdate'])->name('pesanan.proses.update');
    Route::get('/pesanan-proses/data', [OrderController::class, 'getProcessOrder'])->name('pesanan.proses.data');
    Route::get('/invoice/pesanan/{id}', [OrderController::class, 'invoiceBackend'])->name('invoice.backend');
    Route::delete('/pesanan/batalkan/{id}', [OrderController::class, 'batalkan'])
        ->middleware(['auth:admin']) // jika ada sistem role
        ->name('pesanan.batalkan');

    // Kurir Instan (GoSend/Grab via Biteship)
    Route::post('/pesanan/{id}/kurir-instan/pesan', [KurirInstanController::class, 'pesan'])->name('pesanan.kurir-instan.pesan');
    Route::post('/pesanan/{id}/kurir-instan/refresh', [KurirInstanController::class, 'refresh'])->name('pesanan.kurir-instan.refresh');
    Route::post('/pesanan/{id}/kurir-instan/batal', [KurirInstanController::class, 'batal'])->name('pesanan.kurir-instan.batal');


    // pesanan selesai
    Route::get('/pesanan-selesai', [OrderController::class, 'finishedOrders'])->name('pesanan.selesai');
    Route::get('/pesanan-selesai/data', [OrderController::class, 'getFinishedOrders'])->name('pesanan.selesai.data');
    Route::get('/pesanan-selesai/{id}', [OrderController::class, 'showFinished'])->name('pesanan.selesai.show');

    // Laporan
    Route::get('/report/process', [ReportController::class, 'reportProcess'])->name('report.process');
    Route::get('/report/finished', [ReportController::class, 'reportFinished'])->name('report.finished');
    Route::get('/report/visits', [ReportController::class, 'reportVisits'])->name('report.visits');
    Route::get('/report/shipping-cost', [ReportController::class, 'reportShippingCost'])->name('report.shippingCost');
    Route::match(['get', 'post'], 'backend/laporan/cetak-pesanan-proses', [ReportController::class, 'cetakOrderProses'])->name('backend.laporan.cetakpesananproses')->middleware('auth');
    Route::match(['get', 'post'], 'backend/laporan/cetak-pesanan-selesai', [ReportController::class, 'cetakOrderSelesai'])->name('backend.laporan.cetakpesananselesai')->middleware('auth');
    Route::match(['get', 'post'], 'backend/laporan/cetak-biaya-kirim', [ReportController::class, 'cetakBiayaKirim'])->name('backend.laporan.cetakbiayakirim')->middleware('auth');

    // Meta Pixel (Setting > Input Pixel)
    Route::get('/meta-pixel', [\App\Http\Controllers\MetaPixelSettingController::class, 'index'])->name('meta-pixel.index');
    Route::put('/meta-pixel', [\App\Http\Controllers\MetaPixelSettingController::class, 'update'])->name('meta-pixel.update');

    // Banner
    Route::resource('banner', BannerController::class);

    // Promo
    Route::resource('promo', PromoController::class);

    // Lokasi antar (wilayah pengantaran & biayanya)
    Route::resource('lokasi-antar', LokasiAntarController::class)->except(['show']);

    // Setting > SEO -- override manual per halaman (lihat catatan di SeoMetaController)
    Route::get('/seo-meta', [\App\Http\Controllers\SeoMetaController::class, 'index'])->name('seo-meta.index');
    Route::get('/seo-meta/{type}/{id}/edit', [\App\Http\Controllers\SeoMetaController::class, 'edit'])->name('seo-meta.edit');
    Route::put('/seo-meta/{type}/{id}', [\App\Http\Controllers\SeoMetaController::class, 'update'])->name('seo-meta.update');
    Route::delete('/seo-meta/{type}/{id}', [\App\Http\Controllers\SeoMetaController::class, 'destroy'])->name('seo-meta.destroy');
});

// Sistem Inventory (adaptasi Laravel dari public/apotekberlian, database yang sama)
Route::prefix('inventory')->middleware(['auth:admin', 'admin.active', 'transisi.lock'])->name('inventory.')->group(function () {
    // Bantuan > Tutorial Inventory (halaman & gambar hanya untuk admin yang sudah login)
    Route::get('/tutorial', [\App\Http\Controllers\InventoryTutorialController::class, 'index'])->name('tutorial.index');
    Route::get('/tutorial/img/{file}', [\App\Http\Controllers\InventoryTutorialController::class, 'image'])->where('file', '[A-Za-z0-9_-]+\.jpg')->name('tutorial.img');

    Route::get('/', [InventoryController::class, 'index'])->name('index');
    Route::get('/sales-chart-data', [InventoryController::class, 'salesChartData'])->name('sales-chart-data');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [InventoryAdminController::class, 'index'])->name('index');
        Route::get('/create', [InventoryAdminController::class, 'create'])->name('create');
        Route::post('/', [InventoryAdminController::class, 'store'])->name('store');
        Route::get('/login-logs', [InventoryAdminController::class, 'loginLogs'])->name('login-logs');
        Route::get('/{admin}/edit', [InventoryAdminController::class, 'edit'])->name('edit');
        Route::put('/{admin}', [InventoryAdminController::class, 'update'])->name('update');
        Route::put('/{admin}/toggle-fitur', [InventoryAdminController::class, 'toggleFitur'])->name('toggle-fitur');
        Route::delete('/{admin}', [InventoryAdminController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('setheader')->middleware('inventory.module:mheader')->name('setheader.')->group(function () {
        Route::get('/', [InventorySetheaderController::class, 'index'])->name('index');
        Route::put('/', [InventorySetheaderController::class, 'update'])->name('update');
        Route::put('/kehadiran-lokasi', [InventorySetheaderController::class, 'updateKehadiranLokasi'])->name('kehadiran-lokasi');
    });

    // Tidak digerbang flag Admin::PERMISSION_GROUPS -- khusus pemilik + admin.mysifa='Y',
    // dicek manual di InventoryFiturController (lihat catatan class-nya).
    Route::prefix('fitur')->name('fitur.')->group(function () {
        Route::get('/', [InventoryFiturController::class, 'index'])->name('index');
        Route::put('/{fitur}', [InventoryFiturController::class, 'update'])->name('update');
    });

    Route::prefix('carabayar')->middleware('inventory.module:mjenisbayar')->name('carabayar.')->group(function () {
        Route::get('/', [InventoryCarabayarController::class, 'index'])->name('index');
        Route::get('/create', [InventoryCarabayarController::class, 'create'])->name('create');
        Route::post('/', [InventoryCarabayarController::class, 'store'])->name('store');
        Route::get('/{carabayar}/edit', [InventoryCarabayarController::class, 'edit'])->name('edit');
        Route::put('/{carabayar}', [InventoryCarabayarController::class, 'update'])->name('update');
        Route::delete('/{carabayar}', [InventoryCarabayarController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('pelanggan')->middleware('inventory.module:mpelanggan')->name('pelanggan.')->group(function () {
        Route::get('/', [InventoryPelangganController::class, 'index'])->name('index');
        Route::get('/create', [InventoryPelangganController::class, 'create'])->name('create');
        Route::post('/', [InventoryPelangganController::class, 'store'])->name('store');
        Route::get('/{pelanggan}/edit', [InventoryPelangganController::class, 'edit'])->name('edit');
        Route::put('/{pelanggan}', [InventoryPelangganController::class, 'update'])->name('update');
        Route::delete('/{pelanggan}', [InventoryPelangganController::class, 'destroy'])->name('destroy');
        Route::get('/{pelanggan}/pembelian', [InventoryPelangganController::class, 'pembelian'])->name('pembelian');
    });

    Route::prefix('supplier')->middleware('inventory.module:msupplier')->name('supplier.')->group(function () {
        Route::get('/', [InventorySupplierController::class, 'index'])->name('index');
        Route::get('/create', [InventorySupplierController::class, 'create'])->name('create');
        Route::post('/', [InventorySupplierController::class, 'store'])->name('store');
        Route::get('/print', [InventorySupplierController::class, 'print'])->name('print');
        Route::post('/obat-search', [InventorySupplierController::class, 'obatSearch'])->name('obat-search');
        Route::delete('/barang/{barangSupplier}', [InventorySupplierController::class, 'hapusBarang'])->name('hapus-barang');
        Route::get('/{supplier}/edit', [InventorySupplierController::class, 'edit'])->name('edit');
        Route::put('/{supplier}', [InventorySupplierController::class, 'update'])->name('update');
        Route::delete('/{supplier}', [InventorySupplierController::class, 'destroy'])->name('destroy');
        Route::get('/{supplier}/dataobat', [InventorySupplierController::class, 'dataobat'])->name('dataobat');
        Route::post('/{supplier}/dataobat', [InventorySupplierController::class, 'simpanBarang'])->name('simpan-barang');
        Route::get('/{supplier}/hutang', [InventorySupplierController::class, 'hutang'])->name('hutang');
    });

    Route::prefix('satuan')->middleware('inventory.module:msatuan')->name('satuan.')->group(function () {
        Route::get('/', [InventorySatuanController::class, 'index'])->name('index');
        Route::get('/create', [InventorySatuanController::class, 'create'])->name('create');
        Route::post('/', [InventorySatuanController::class, 'store'])->name('store');
        Route::get('/{satuan}/edit', [InventorySatuanController::class, 'edit'])->name('edit');
        Route::put('/{satuan}', [InventorySatuanController::class, 'update'])->name('update');
        Route::delete('/{satuan}', [InventorySatuanController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('jenisobat')->middleware('inventory.module:mjenisobat')->name('jenisobat.')->group(function () {
        Route::get('/', [InventoryJenisobatController::class, 'index'])->name('index');
        Route::get('/create', [InventoryJenisobatController::class, 'create'])->name('create');
        Route::post('/', [InventoryJenisobatController::class, 'store'])->name('store');
        Route::get('/{jenisobat}/edit', [InventoryJenisobatController::class, 'edit'])->name('edit');
        Route::put('/{jenisobat}', [InventoryJenisobatController::class, 'update'])->name('update');
        Route::delete('/{jenisobat}', [InventoryJenisobatController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('barang')->middleware('inventory.module:mbarang')->name('barang.')->group(function () {
        Route::get('/', [InventoryBarangController::class, 'index'])->name('index');
        Route::get('/data', [InventoryBarangController::class, 'data'])->name('data');
        Route::get('/create', [InventoryBarangController::class, 'create'])->name('create');
        Route::post('/', [InventoryBarangController::class, 'store'])->name('store');

        // Satuan bertingkat (fitur percobaan, lihat SatuanBarang model)
        Route::prefix('satuan-bertingkat')->name('satuan-bertingkat.')->group(function () {
            Route::get('/', [InventorySatuanBarangController::class, 'kelengkapan'])->name('kelengkapan');
            Route::get('/data', [InventorySatuanBarangController::class, 'kelengkapanData'])->name('kelengkapan-data');
            Route::post('/migrate-otomatis', [InventorySatuanBarangController::class, 'migrateOtomatis'])->name('migrate-otomatis');
        });

        Route::get('/{barang}/edit', [InventoryBarangController::class, 'edit'])->name('edit');
        Route::put('/{barang}', [InventoryBarangController::class, 'update'])->name('update');
        Route::delete('/{barang}', [InventoryBarangController::class, 'destroy'])->name('destroy');
        Route::post('/{barang}/indikasi', [InventoryBarangController::class, 'updateIndikasi'])->name('update-indikasi');
        Route::post('/{barang}/zataktif', [InventoryBarangController::class, 'updateZataktif'])->name('update-zataktif');
        Route::post('/{barang}/jenisobat', [InventoryBarangController::class, 'updateJenisobat'])->name('update-jenisobat');
        Route::get('/{barang}/print-barcode', [InventoryBarangController::class, 'printBarcode'])->name('print-barcode');

        Route::get('/{barang}/satuan', [InventorySatuanBarangController::class, 'index'])->name('satuan.index');
        Route::post('/{barang}/satuan', [InventorySatuanBarangController::class, 'store'])->name('satuan.store');
        Route::put('/{barang}/satuan/{satuanBarang}', [InventorySatuanBarangController::class, 'update'])->name('satuan.update');
        Route::delete('/{barang}/satuan/{satuanBarang}', [InventorySatuanBarangController::class, 'destroy'])->name('satuan.destroy');

        Route::get('/{barang}', [InventoryBarangController::class, 'show'])->name('show');
    });

    Route::prefix('komisi')->middleware('inventory.module:komisi')->name('komisi.')->group(function () {
        Route::get('/', [InventoryKomisiController::class, 'index'])->name('index');
        Route::get('/massal', [InventoryKomisiController::class, 'massal'])->name('massal');
        Route::post('/massal', [InventoryKomisiController::class, 'massalUpdate'])->name('massal-update');
        Route::get('/pengaturan', [InventoryKomisiController::class, 'pengaturan'])->name('pengaturan');
        Route::put('/pengaturan', [InventoryKomisiController::class, 'pengaturanUpdate'])->name('pengaturan-update');
        Route::get('/global', [InventoryKomisiController::class, 'global'])->name('global');
        Route::post('/global', [InventoryKomisiController::class, 'globalStore'])->name('global-store');
        Route::get('/history', [InventoryKomisiController::class, 'history'])->name('history');
        Route::post('/history', [InventoryKomisiController::class, 'historyResult'])->name('history-result');
        Route::delete('/all', [InventoryKomisiController::class, 'destroyAll'])->name('destroy-all');
        Route::get('/{barang}/edit', [InventoryKomisiController::class, 'edit'])->name('edit');
        Route::put('/{barang}', [InventoryKomisiController::class, 'update'])->name('update');
        Route::delete('/{barang}', [InventoryKomisiController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('mstok')->middleware('inventory.module:mstok')->name('mstok.')->group(function () {
        Route::get('/', [InventoryMstokController::class, 'index'])->name('index');
        Route::get('/data', [InventoryMstokController::class, 'dataGlobal'])->name('data');
        Route::get('/laku', [InventoryMstokController::class, 'laku'])->name('laku');
        Route::get('/laku/data', [InventoryMstokController::class, 'dataLaku'])->name('laku.data');
        Route::get('/lancar', [InventoryMstokController::class, 'lancar'])->name('lancar');
        Route::get('/lancar/data', [InventoryMstokController::class, 'dataLancar'])->name('lancar.data');
        Route::get('/slow', [InventoryMstokController::class, 'slow'])->name('slow');
        Route::get('/slow/data', [InventoryMstokController::class, 'dataSlow'])->name('slow.data');
        Route::get('/macet', [InventoryMstokController::class, 'macet'])->name('macet');
        Route::get('/macet/data', [InventoryMstokController::class, 'dataMacet'])->name('macet.data');
        Route::get('/macet/excel', [InventoryMstokController::class, 'macetExcel'])->name('macet.excel');
        Route::get('/riwayat/{kdBarang}', [InventoryMstokController::class, 'riwayat'])->name('riwayat');
        Route::get('/riwayat-pesanan/{kdBarang}', [InventoryMstokController::class, 'riwayatPesanan'])->name('riwayat-pesanan');
        Route::post('/recompute', [InventoryMstokController::class, 'recompute'])->name('recompute');
    });

    Route::prefix('stok-kritis')->middleware('inventory.module:stok_kritis')->name('stok-kritis.')->group(function () {
        Route::get('/', [InventoryStokKritisController::class, 'index'])->name('index');
        Route::post('/recompute', [InventoryStokKritisController::class, 'recompute'])->name('recompute');
        Route::get('/estimasi', [InventoryStokKritisController::class, 'estimasi'])->name('estimasi');
        Route::get('/estimasi/excel', [InventoryStokKritisController::class, 'estimasiExcel'])->name('estimasi.excel');
        Route::get('/overstok', [InventoryStokKritisController::class, 'overstok'])->name('overstok');
        Route::post('/add-to-order', [InventoryStokKritisController::class, 'addToOrder'])->name('add-to-order');
        Route::post('/split-to-orders', [InventoryStokKritisController::class, 'splitToOrders'])->name('split-to-orders');
    });

    Route::prefix('stokopname')->middleware('inventory.module:stokopname')->name('stokopname.')->group(function () {
        Route::get('/', [InventoryStokopnameController::class, 'index'])->name('index');
        Route::get('/tampil', [InventoryStokopnameController::class, 'tampil'])->name('tampil');
        Route::get('/grid', [InventoryStokopnameController::class, 'grid'])->name('grid');
        Route::get('/rekap', [InventoryStokopnameController::class, 'rekap'])->name('rekap');
        Route::post('/', [InventoryStokopnameController::class, 'store'])->name('store');
        Route::delete('/{stokOpname}', [InventoryStokopnameController::class, 'destroy'])->name('destroy');
        Route::get('/excel', [InventoryStokopnameController::class, 'excel'])->name('excel');
    });

    // Stok Opname Harian (flag soharian) -- destroy() dialiaskan ke controller Bulanan
    // (tabel & aksi hapus SAMA PERSIS, lihat catatan kelas InventoryStokopnameHarianController)
    // supaya admin yang hanya punya flag `soharian` (tanpa `stokopname`) tidak 403 saat
    // menghapus baris dari rekap Harian -- pola cross-gate yang sama seperti byrkredit/
    // penjualansebelum mengaliaskan endpoint controller lain lewat gerbang sendiri.
    Route::prefix('soharian')->middleware('inventory.module:soharian')->name('soharian.')->group(function () {
        Route::get('/', [InventoryStokopnameHarianController::class, 'index'])->name('index');
        Route::get('/tampil', [InventoryStokopnameHarianController::class, 'tampil'])->name('tampil');
        Route::get('/grid', [InventoryStokopnameHarianController::class, 'grid'])->name('grid');
        Route::get('/rekap', [InventoryStokopnameHarianController::class, 'rekap'])->name('rekap');
        Route::post('/', [InventoryStokopnameHarianController::class, 'store'])->name('store');
        Route::delete('/{stokOpname}', [InventoryStokopnameController::class, 'destroy'])->name('destroy');
        Route::get('/excel', [InventoryStokopnameHarianController::class, 'excel'])->name('excel');
    });

    Route::prefix('jurnalkas')->middleware('inventory.module:jurnalkas')->name('jurnalkas.')->group(function () {
        Route::get('/', [InventoryJurnalkasController::class, 'index'])->name('index');
        Route::get('/create', [InventoryJurnalkasController::class, 'create'])->name('create');
        Route::get('/create-income', [InventoryJurnalkasController::class, 'createIncome'])->name('create-income');
        Route::post('/', [InventoryJurnalkasController::class, 'store'])->name('store');
        Route::get('/kemarin', [InventoryJurnalkasController::class, 'kemarin'])->name('kemarin');
        Route::get('/pilih-hari', [InventoryJurnalkasController::class, 'pilihHari'])->name('pilih-hari');
        Route::get('/tampil-range', [InventoryJurnalkasController::class, 'tampilRange'])->name('tampil-range');
        Route::get('/rekap', [InventoryJurnalkasController::class, 'rekapForm'])->name('rekap');
        Route::get('/rekap/hasil', [InventoryJurnalkasController::class, 'rekapResult'])->name('rekap.hasil');
        Route::get('/rekap/detail', [InventoryJurnalkasController::class, 'rekapDetail'])->name('rekap.detail');
        Route::get('/excel', [InventoryJurnalkasController::class, 'excel'])->name('excel');

        Route::prefix('jenis')->name('jenis.')->group(function () {
            Route::get('/', [InventoryJurnalkasController::class, 'jenisIndex'])->name('index');
            Route::get('/create', [InventoryJurnalkasController::class, 'jenisCreate'])->name('create');
            Route::post('/', [InventoryJurnalkasController::class, 'jenisStore'])->name('store');
            Route::get('/{jenisJurnal}/edit', [InventoryJurnalkasController::class, 'jenisEdit'])->name('edit');
            Route::put('/{jenisJurnal}', [InventoryJurnalkasController::class, 'jenisUpdate'])->name('update');
            Route::delete('/{jenisJurnal}', [InventoryJurnalkasController::class, 'jenisDestroy'])->name('destroy');
        });

        Route::get('/{jurnal}/edit', [InventoryJurnalkasController::class, 'edit'])->name('edit');
        Route::put('/{jurnal}', [InventoryJurnalkasController::class, 'update'])->name('update');
        Route::delete('/{jurnal}', [InventoryJurnalkasController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('ujian')->middleware('inventory.module:ujian')->name('ujian.')->group(function () {
        Route::get('/', [InventoryUjianController::class, 'index'])->name('index');
        Route::post('/submit', [InventoryUjianController::class, 'submit'])->name('submit');
        Route::post('/autosave', [InventoryUjianController::class, 'autosave'])->name('autosave');

        Route::get('/kelola', [InventoryUjianController::class, 'kelola'])->name('kelola');
        Route::post('/kelola/header', [InventoryUjianController::class, 'headerStore'])->name('header-store');
        Route::put('/kelola/header/{soalHeader}', [InventoryUjianController::class, 'headerUpdate'])->name('header-update');

        Route::prefix('soal')->name('soal.')->group(function () {
            Route::get('/create', [InventoryUjianController::class, 'soalCreate'])->name('create');
            Route::post('/', [InventoryUjianController::class, 'soalStore'])->name('store');
            Route::get('/{soal}/edit', [InventoryUjianController::class, 'soalEdit'])->name('edit');
            Route::put('/{soal}', [InventoryUjianController::class, 'soalUpdate'])->name('update');
            Route::delete('/{soal}', [InventoryUjianController::class, 'soalDestroy'])->name('destroy');
        });

        Route::get('/hasil', [InventoryUjianController::class, 'hasil'])->name('hasil');
        Route::get('/hasil/{hasil}', [InventoryUjianController::class, 'hasilDetail'])->name('hasil-detail');
    });

    Route::prefix('cekdarah')->middleware('inventory.module:cekdarah')->name('cekdarah.')->group(function () {
        Route::get('/', [InventoryCekdarahController::class, 'index'])->name('index');
        Route::get('/create', [InventoryCekdarahController::class, 'create'])->name('create');
        Route::post('/', [InventoryCekdarahController::class, 'store'])->name('store');
        Route::get('/{cekdarah}/edit', [InventoryCekdarahController::class, 'edit'])->name('edit');
        Route::put('/{cekdarah}', [InventoryCekdarahController::class, 'update'])->name('update');
        Route::delete('/{cekdarah}', [InventoryCekdarahController::class, 'destroy'])->name('destroy');
        Route::get('/{cekdarah}/print', [InventoryCekdarahController::class, 'print'])->name('print');
    });

    // Tidak digerbang flag admin manapun di legacy (semua admin yang login bisa akses).
    Route::prefix('konseling')->name('konseling.')->group(function () {
        Route::get('/', [InventoryKonselingController::class, 'index'])->name('index');
        Route::get('/create', [InventoryKonselingController::class, 'create'])->name('create');
        Route::post('/', [InventoryKonselingController::class, 'store'])->name('store');
        Route::get('/{konseling}/edit', [InventoryKonselingController::class, 'edit'])->name('edit');
        Route::put('/{konseling}', [InventoryKonselingController::class, 'update'])->name('update');
        Route::delete('/{konseling}', [InventoryKonselingController::class, 'destroy'])->name('destroy');
        Route::get('/{konseling}/print', [InventoryKonselingController::class, 'print'])->name('print');
    });

    // Program Promo > Bundle/Paket Produk -- tidak digerbang flag admin manapun di
    // legacy (media_admin.php me-render link ini tanpa syarat sama sekali, satu-
    // satunya menu top-level yang begitu di seluruh sidebar).
    Route::prefix('bundle')->name('bundle.')->group(function () {
        Route::get('/', [InventoryBundleController::class, 'index'])->name('index');
        Route::get('/create', [InventoryBundleController::class, 'create'])->name('create');
        Route::post('/', [InventoryBundleController::class, 'store'])->name('store');
        Route::post('/item-search', [InventoryBundleController::class, 'itemSearch'])->name('item-search');
        Route::get('/{bundle}/edit', [InventoryBundleController::class, 'edit'])->name('edit');
        Route::put('/{bundle}', [InventoryBundleController::class, 'update'])->name('update');
        Route::get('/{bundle}', [InventoryBundleController::class, 'show'])->name('show');
        Route::delete('/{bundle}', [InventoryBundleController::class, 'destroy'])->name('destroy');
        Route::delete('/detail/{bundleDetail}', [InventoryBundleController::class, 'detailDestroy'])->name('detail.destroy');
    });

    // Tidak digerbang flag admin manapun di legacy (semua admin yang login bisa akses).
    Route::prefix('meso')->name('meso.')->group(function () {
        Route::get('/', [InventoryMesoController::class, 'index'])->name('index');
        Route::get('/create', [InventoryMesoController::class, 'create'])->name('create');
        Route::post('/', [InventoryMesoController::class, 'store'])->name('store');
        Route::get('/{meso}', [InventoryMesoController::class, 'show'])->name('show');
        Route::get('/{meso}/edit', [InventoryMesoController::class, 'edit'])->name('edit');
        Route::put('/{meso}', [InventoryMesoController::class, 'update'])->name('update');
        Route::delete('/{meso}', [InventoryMesoController::class, 'destroy'])->name('destroy');
    });

    // Tidak digerbang flag admin manapun di legacy (semua admin yang login bisa akses).
    Route::prefix('pio')->name('pio.')->group(function () {
        Route::get('/', [InventoryPioController::class, 'index'])->name('index');
        Route::get('/create', [InventoryPioController::class, 'create'])->name('create');
        Route::post('/', [InventoryPioController::class, 'store'])->name('store');
        Route::get('/{pio}', [InventoryPioController::class, 'show'])->name('show');
        Route::get('/{pio}/edit', [InventoryPioController::class, 'edit'])->name('edit');
        Route::put('/{pio}', [InventoryPioController::class, 'update'])->name('update');
        Route::delete('/{pio}', [InventoryPioController::class, 'destroy'])->name('destroy');
    });

    // Tidak digerbang flag admin manapun di legacy (edit/hapus khusus pemilik, dicek di controller).
    Route::prefix('pto')->name('pto.')->group(function () {
        Route::get('/', [InventoryPtoController::class, 'index'])->name('index');
        Route::get('/riwayat', [InventoryPtoController::class, 'riwayat'])->name('riwayat');
        Route::get('/export-pdf', [InventoryPtoController::class, 'exportPdf'])->name('export-pdf');
        Route::get('/create', [InventoryPtoController::class, 'create'])->name('create');
        Route::post('/', [InventoryPtoController::class, 'store'])->name('store');
        Route::get('/{pto}', [InventoryPtoController::class, 'show'])->name('show');
        Route::get('/{pto}/edit', [InventoryPtoController::class, 'edit'])->name('edit');
        Route::put('/{pto}', [InventoryPtoController::class, 'update'])->name('update');
        Route::delete('/{pto}', [InventoryPtoController::class, 'destroy'])->name('destroy');
    });

    // Tidak digerbang flag admin manapun di legacy (semua admin yang login bisa akses).
    Route::prefix('cpp')->name('cpp.')->group(function () {
        Route::get('/', [InventoryCppController::class, 'index'])->name('index');
        Route::get('/create', [InventoryCppController::class, 'create'])->name('create');
        Route::post('/', [InventoryCppController::class, 'store'])->name('store');
        Route::get('/{cpp}', [InventoryCppController::class, 'show'])->name('show');
        Route::get('/{cpp}/edit', [InventoryCppController::class, 'edit'])->name('edit');
        Route::put('/{cpp}', [InventoryCppController::class, 'update'])->name('update');
        Route::delete('/{cpp}', [InventoryCppController::class, 'destroy'])->name('destroy');
    });

    // Tidak digerbang flag admin manapun di legacy (semua admin yang login bisa akses).
    Route::prefix('homecare')->name('homecare.')->group(function () {
        Route::get('/', [InventoryHomecareController::class, 'index'])->name('index');
        Route::get('/create', [InventoryHomecareController::class, 'create'])->name('create');
        Route::post('/', [InventoryHomecareController::class, 'store'])->name('store');
        Route::get('/{homecare}', [InventoryHomecareController::class, 'show'])->name('show');
        Route::get('/{homecare}/edit', [InventoryHomecareController::class, 'edit'])->name('edit');
        Route::put('/{homecare}', [InventoryHomecareController::class, 'update'])->name('update');
        Route::delete('/{homecare}', [InventoryHomecareController::class, 'destroy'])->name('destroy');
    });

    // Tidak digerbang flag admin manapun di legacy (semua admin yang login bisa akses).
    Route::prefix('swamedikasi')->name('swamedikasi.')->group(function () {
        Route::get('/', [InventorySwamedikasiController::class, 'index'])->name('index');
        Route::get('/riwayat', [InventorySwamedikasiController::class, 'riwayat'])->name('riwayat');
        Route::get('/export-pdf', [InventorySwamedikasiController::class, 'exportPdf'])->name('export-pdf');
        Route::post('/obat-search', [InventorySwamedikasiController::class, 'obatSearch'])->name('obat-search');
        Route::post('/', [InventorySwamedikasiController::class, 'store'])->name('store');
        Route::get('/{riwayat}/edit', [InventorySwamedikasiController::class, 'edit'])->name('edit');
        Route::put('/{riwayat}', [InventorySwamedikasiController::class, 'update'])->name('update');
        Route::delete('/{riwayat}', [InventorySwamedikasiController::class, 'destroy'])->name('destroy');
        Route::post('/{riwayat}/followup', [InventorySwamedikasiController::class, 'followup'])->name('followup');
    });

    // Tidak digerbang flag admin manapun di legacy (semua admin yang bisa buka halaman Pelanggan bisa buka modal ini).
    Route::prefix('poin')->name('poin.')->group(function () {
        Route::get('/', [InventoryPoinController::class, 'index'])->name('index');
        Route::put('/', [InventoryPoinController::class, 'update'])->name('update');
    });

    Route::prefix('orders')->middleware('inventory.module:orders')->name('orders.')->group(function () {
        Route::get('/', [InventoryOrdersController::class, 'index'])->name('index');
        Route::get('/data', [InventoryOrdersController::class, 'data'])->name('data');
        Route::get('/create', [InventoryOrdersController::class, 'create'])->name('create');
        Route::post('/', [InventoryOrdersController::class, 'store'])->name('store');

        Route::get('/detail', [InventoryOrdersController::class, 'detailIndex'])->name('detail.index');
        Route::post('/detail', [InventoryOrdersController::class, 'detailStore'])->name('detail.store');
        Route::put('/detail/{detail}/qty-grosir', [InventoryOrdersController::class, 'detailUpdateQty'])->name('detail.update-qty');
        Route::delete('/detail/{detail}', [InventoryOrdersController::class, 'detailDestroy'])->name('detail.destroy');

        Route::post('/item-search', [InventoryOrdersController::class, 'itemSearch'])->name('item-search');
        Route::post('/item-resolve', [InventoryOrdersController::class, 'itemResolve'])->name('item-resolve');
        Route::get('/supplier-items', [InventoryOrdersController::class, 'supplierItems'])->name('supplier-items');

        Route::get('/{order}/edit', [InventoryOrdersController::class, 'edit'])->name('edit');
        Route::put('/{order}', [InventoryOrdersController::class, 'update'])->name('update');
        Route::delete('/{order}', [InventoryOrdersController::class, 'destroy'])->name('destroy');

        Route::get('/{order}/print/reguler', [InventoryOrdersController::class, 'printReguler'])->name('print.reguler');
        Route::get('/{order}/print/alkes', [InventoryOrdersController::class, 'printAlkes'])->name('print.alkes');
        Route::get('/{order}/print/prekursor', [InventoryOrdersController::class, 'printPrekursor'])->name('print.prekursor');
        Route::get('/{order}/print/oot', [InventoryOrdersController::class, 'printOot'])->name('print.oot');
    });

    Route::prefix('trbmasuk')->middleware('inventory.module:tbm')->name('trbmasuk.')->group(function () {
        Route::get('/', [InventoryTrbmasukController::class, 'index'])->name('index');
        Route::get('/data', [InventoryTrbmasukController::class, 'data'])->name('data');
        Route::get('/create', [InventoryTrbmasukController::class, 'create'])->name('create');
        Route::post('/', [InventoryTrbmasukController::class, 'store'])->name('store');
        Route::post('/store-from-order', [InventoryTrbmasukController::class, 'storeFromOrder'])->name('store-from-order');

        Route::get('/detail', [InventoryTrbmasukController::class, 'detailIndex'])->name('detail.index');
        Route::post('/detail', [InventoryTrbmasukController::class, 'detailStore'])->name('detail.store');
        Route::put('/detail/{detail}/qty', [InventoryTrbmasukController::class, 'detailUpdateQty'])->name('detail.update-qty');
        Route::delete('/detail/{detail}', [InventoryTrbmasukController::class, 'detailDestroy'])->name('detail.destroy');

        Route::get('/orders', [InventoryTrbmasukController::class, 'ordersIndex'])->name('orders.index');
        Route::get('/orders/data', [InventoryTrbmasukController::class, 'ordersData'])->name('orders.data');
        Route::get('/orders/detail', [InventoryTrbmasukController::class, 'ordersDetail'])->name('orders-detail');

        Route::get('/receive/detail', [InventoryTrbmasukController::class, 'receiveDetailIndex'])->name('receive.detail.index');
        Route::put('/receive/detail', [InventoryTrbmasukController::class, 'receiveDetailUpdate'])->name('receive.detail.update');
        Route::delete('/receive/detail', [InventoryTrbmasukController::class, 'receiveDetailDestroy'])->name('receive.detail.destroy');

        Route::get('/evaluasi', [InventoryTrbmasukController::class, 'evaluasiIndex'])->name('evaluasi.index');
        Route::get('/evaluasi/data', [InventoryTrbmasukController::class, 'evaluasiData'])->name('evaluasi.data');
        Route::get('/evaluasi/{trbmasuk}', [InventoryTrbmasukController::class, 'evaluasiShow'])->name('evaluasi.show');

        Route::get('/batch-search', [InventoryTrbmasukController::class, 'batchSearchForm'])->name('batch-search.form');
        Route::post('/batch-search', [InventoryTrbmasukController::class, 'batchSearchResult'])->name('batch-search.result');

        Route::post('/item-search', [InventoryTrbmasukController::class, 'itemSearch'])->name('item-search');
        Route::post('/item-resolve', [InventoryTrbmasukController::class, 'itemResolve'])->name('item-resolve');
        Route::get('/item-picker', [InventoryTrbmasukController::class, 'itemPicker'])->name('item-picker');

        Route::get('/{trbmasuk}', [InventoryTrbmasukController::class, 'show'])->name('show');
        Route::delete('/{trbmasuk}', [InventoryTrbmasukController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('trbmasukpbf')->middleware('inventory.module:tbmpbf')->name('trbmasukpbf.')->group(function () {
        Route::get('/', [InventoryTrbmasukPbfController::class, 'index'])->name('index');
        Route::get('/data', [InventoryTrbmasukPbfController::class, 'data'])->name('data');
        Route::get('/create', [InventoryTrbmasukPbfController::class, 'create'])->name('create');
        Route::post('/', [InventoryTrbmasukPbfController::class, 'store'])->name('store');
        Route::post('/store-from-order', [InventoryTrbmasukPbfController::class, 'storeFromOrder'])->name('store-from-order');
        Route::post('/mark-lunas', [InventoryTrbmasukPbfController::class, 'markLunas'])->name('mark-lunas');

        Route::get('/detail', [InventoryTrbmasukPbfController::class, 'detailIndex'])->name('detail.index');
        Route::post('/detail', [InventoryTrbmasukPbfController::class, 'detailStore'])->name('detail.store');
        Route::put('/detail/{detail}/qty', [InventoryTrbmasukPbfController::class, 'detailUpdateQty'])->name('detail.update-qty');
        Route::delete('/detail/{detail}', [InventoryTrbmasukPbfController::class, 'detailDestroy'])->name('detail.destroy');

        Route::get('/orders', [InventoryTrbmasukPbfController::class, 'ordersIndex'])->name('orders.index');
        Route::get('/orders/data', [InventoryTrbmasukPbfController::class, 'ordersData'])->name('orders.data');
        Route::get('/orders/detail', [InventoryTrbmasukPbfController::class, 'ordersDetail'])->name('orders-detail');

        Route::get('/receive/detail', [InventoryTrbmasukPbfController::class, 'receiveDetailIndex'])->name('receive.detail.index');
        Route::put('/receive/detail', [InventoryTrbmasukPbfController::class, 'receiveDetailUpdate'])->name('receive.detail.update');
        Route::delete('/receive/detail', [InventoryTrbmasukPbfController::class, 'receiveDetailDestroy'])->name('receive.detail.destroy');
        Route::post('/receive/detail/cancel', [InventoryTrbmasukPbfController::class, 'orderItemCancel'])->name('receive.detail.cancel');

        Route::get('/evaluasi', [InventoryTrbmasukPbfController::class, 'evaluasiIndex'])->name('evaluasi.index');
        Route::get('/evaluasi/data', [InventoryTrbmasukPbfController::class, 'evaluasiData'])->name('evaluasi.data');
        Route::get('/evaluasi/{trbmasuk}', [InventoryTrbmasukPbfController::class, 'evaluasiShow'])->name('evaluasi.show');

        Route::get('/batch-search', [InventoryTrbmasukPbfController::class, 'batchSearchForm'])->name('batch-search.form');
        Route::post('/batch-search', [InventoryTrbmasukPbfController::class, 'batchSearchResult'])->name('batch-search.result');

        Route::get('/jatuh-tempo', [InventoryTrbmasukPbfController::class, 'jatuhTempoForm'])->name('jatuh-tempo.form');
        Route::post('/jatuh-tempo', [InventoryTrbmasukPbfController::class, 'jatuhTempoResult'])->name('jatuh-tempo.result');
        Route::get('/jatuh-tempo/detail', [InventoryTrbmasukPbfController::class, 'jatuhTempoDetail'])->name('jatuh-tempo.detail');

        Route::get('/pembelian', [InventoryTrbmasukPbfController::class, 'pembelianForm'])->name('pembelian.form');
        Route::post('/pembelian', [InventoryTrbmasukPbfController::class, 'pembelianResult'])->name('pembelian.result');

        Route::get('/distributor', [InventoryTrbmasukPbfController::class, 'distributorForm'])->name('distributor.form');
        Route::post('/distributor', [InventoryTrbmasukPbfController::class, 'distributorResult'])->name('distributor.result');
        Route::get('/distributor/detail', [InventoryTrbmasukPbfController::class, 'distributorDetail'])->name('distributor.detail');

        Route::post('/item-search', [InventoryTrbmasukPbfController::class, 'itemSearch'])->name('item-search');
        Route::post('/item-resolve', [InventoryTrbmasukPbfController::class, 'itemResolve'])->name('item-resolve');
        Route::get('/item-picker', [InventoryTrbmasukPbfController::class, 'itemPicker'])->name('item-picker');

        Route::get('/{trbmasuk}/edit', [InventoryTrbmasukPbfController::class, 'edit'])->name('edit');
        Route::put('/{trbmasuk}', [InventoryTrbmasukPbfController::class, 'update'])->name('update');
        Route::get('/{trbmasuk}', [InventoryTrbmasukPbfController::class, 'show'])->name('show');
        Route::delete('/{trbmasuk}', [InventoryTrbmasukPbfController::class, 'destroy'])->name('destroy');
    });

    // "Edit/Retur/Hapus Pembelian" (module=byrkredit) -- satu-satunya jalan masuk legacy
    // untuk mengedit transaksi Barang Masuk non-PBF yang sudah tersimpan. Daftar/​data()
    // ada di InventoryByrkreditController; edit/update/detail-management memakai ULANG
    // method InventoryTrbmasukController yang sama persis dengan modul trbmasuk (lihat
    // catatan di InventoryByrkreditController), hanya digerbang flag 'byrkredit' di sini.
    Route::prefix('byrkredit')->middleware('inventory.module:byrkredit')->name('byrkredit.')->group(function () {
        Route::get('/', [InventoryByrkreditController::class, 'index'])->name('index');
        Route::get('/data', [InventoryByrkreditController::class, 'data'])->name('data');

        Route::get('/detail', [InventoryTrbmasukController::class, 'detailIndex'])->name('detail.index');
        Route::post('/detail', [InventoryTrbmasukController::class, 'detailStore'])->name('detail.store');
        Route::put('/detail/{detail}/qty', [InventoryTrbmasukController::class, 'detailUpdateQty'])->name('detail.update-qty');
        Route::delete('/detail/{detail}', [InventoryTrbmasukController::class, 'detailDestroy'])->name('detail.destroy');

        Route::post('/item-search', [InventoryTrbmasukController::class, 'itemSearch'])->name('item-search');
        Route::post('/item-resolve', [InventoryTrbmasukController::class, 'itemResolve'])->name('item-resolve');
        Route::get('/item-picker', [InventoryTrbmasukController::class, 'itemPicker'])->name('item-picker');

        Route::get('/{trbmasuk}/edit', [InventoryTrbmasukController::class, 'edit'])->name('edit');
        Route::put('/{trbmasuk}', [InventoryTrbmasukController::class, 'update'])->name('update');
        Route::delete('/{trbmasuk}', [InventoryTrbmasukController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('shiftkerja')->middleware('inventory.module:shiftkerja')->name('shiftkerja.')->group(function () {
        Route::get('/', [InventoryShiftkerjaController::class, 'index'])->name('index');
        Route::get('/data', [InventoryShiftkerjaController::class, 'data'])->name('data');

        Route::get('/buka', [InventoryShiftkerjaController::class, 'create'])->name('buka.form');
        Route::post('/buka', [InventoryShiftkerjaController::class, 'store'])->name('buka.store');

        Route::get('/tutup', [InventoryShiftkerjaController::class, 'closeForm'])->name('tutup.form');
        Route::post('/tutup', [InventoryShiftkerjaController::class, 'close'])->name('tutup.store');

        Route::get('/{waktuKerja}/koreksi', [InventoryShiftkerjaController::class, 'koreksiForm'])->name('koreksi.form');
        Route::put('/{waktuKerja}/koreksi', [InventoryShiftkerjaController::class, 'koreksi'])->name('koreksi.store');

        Route::get('/{waktuKerja}/laporan', [InventoryShiftkerjaController::class, 'laporan'])->name('laporan');

        Route::delete('/{waktuKerja}', [InventoryShiftkerjaController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('trkasir')->middleware('inventory.module:tpk')->name('trkasir.')->group(function () {
        Route::get('/', [InventoryTrkasirController::class, 'index'])->name('index');
        Route::get('/data', [InventoryTrkasirController::class, 'data'])->name('data');
        Route::get('/perubahan', [InventoryTrkasirController::class, 'perubahan'])->name('perubahan');
        Route::get('/item-terhapus', [InventoryTrkasirController::class, 'itemTerhapusIndex'])->name('item-terhapus.index');
        Route::get('/item-terhapus/data', [InventoryTrkasirController::class, 'itemTerhapusData'])->name('item-terhapus.data');
        Route::get('/undo-deleted', [InventoryTrkasirController::class, 'undoDeletedIndex'])->name('undo-deleted.index');
        Route::post('/undo-deleted/restore', [InventoryTrkasirController::class, 'restoreHapus'])->name('undo-deleted.restore');
        Route::get('/create', [InventoryTrkasirController::class, 'create'])->name('create');
        Route::post('/', [InventoryTrkasirController::class, 'store'])->name('store');
        Route::post('/sinkronisasi-stok', [InventoryTrkasirController::class, 'sinkronisasiStok'])->name('sinkronisasi-stok');
        Route::get('/sinkronisasi-stok/riwayat', [InventoryTrkasirController::class, 'sinkronisasiStokRiwayat'])->name('sinkronisasi-stok.riwayat');
        Route::get('/log-stok', [InventoryTrkasirController::class, 'logStokMovement'])->name('log-stok');

        // QRIS Otomatis (GDC Pay lewat hub mysifacenter.my.id) -- lihat HubQrisService.
        // Murni gerbang sebelum store() yang sudah ada; store() sendiri tidak diubah.
        Route::post('/qris-gdc', [InventoryTrkasirController::class, 'createGdcQris'])->name('qris-gdc.create');
        Route::get('/qris-gdc/{reference}/status', [InventoryTrkasirController::class, 'statusGdcQris'])->name('qris-gdc.status');
        Route::get('/{trkasir}/struk', [InventoryTrkasirController::class, 'struk'])->name('struk');
        Route::get('/{trkasir}/kwitansi', [InventoryTrkasirController::class, 'kwitansi'])->name('kwitansi');
        Route::get('/{trkasir}/invoice', [InventoryTrkasirController::class, 'invoice'])->name('invoice');
        Route::get('/{trkasir}/etiket', [InventoryTrkasirController::class, 'etiket'])->name('etiket');
        Route::get('/{trkasir}/edit', [InventoryTrkasirController::class, 'edit'])->name('edit');
        Route::put('/{trkasir}', [InventoryTrkasirController::class, 'update'])->name('update');
        Route::delete('/{trkasir}', [InventoryTrkasirController::class, 'destroy'])->name('destroy');

        Route::get('/detail', [InventoryTrkasirController::class, 'detailIndex'])->name('detail.index');
        Route::post('/detail', [InventoryTrkasirController::class, 'detailStore'])->name('detail.store');
        Route::put('/detail/{detail}/qty', [InventoryTrkasirController::class, 'detailUpdateQty'])->name('detail.update-qty');
        Route::delete('/detail/{detail}', [InventoryTrkasirController::class, 'detailDestroy'])->name('detail.destroy');

        Route::post('/item-search', [InventoryTrkasirController::class, 'itemSearch'])->name('item-search');
        Route::post('/item-resolve', [InventoryTrkasirController::class, 'itemResolve'])->name('item-resolve');
        Route::get('/item-picker', [InventoryTrkasirController::class, 'itemPicker'])->name('item-picker');
        Route::get('/bundle-picker', [InventoryTrkasirController::class, 'bundlePicker'])->name('bundle-picker');
        Route::post('/bundle-resolve', [InventoryTrkasirController::class, 'bundleResolve'])->name('bundle-resolve');
        Route::get('/batch-picker', [InventoryTrkasirController::class, 'batchPicker'])->name('batch-picker');
        Route::get('/pelanggan-picker', [InventoryTrkasirController::class, 'pelangganPicker'])->name('pelanggan-picker');
    });

    // "Edit/Retur/Hapus Penjualan" (module=penjualansebelumnya) -- satu-satunya beda nyata
    // dari modul Penjualan/Kasir utama di atas adalah rentang tanggal yang ditampilkan
    // (kemarin s.d. 360 hari lalu) dan gerbang izinnya. Daftar/data() ada di
    // InventoryPenjualansebelumController; edit/update/destroy/cetak DAN semua endpoint
    // pendukung layar edit memakai ULANG method InventoryTrkasirController yang sama
    // persis (lihat catatan $routePrefix di InventoryTrkasirController::edit()), hanya
    // digerbang flag 'penjualansebelum' di sini -- bukan 'tpk'. Etiket sengaja tidak
    // dialiaskan (legacy sendiri tidak menyediakannya di modul ini).
    Route::prefix('penjualansebelum')->middleware('inventory.module:penjualansebelum')->name('penjualansebelum.')->group(function () {
        Route::get('/', [InventoryPenjualansebelumController::class, 'index'])->name('index');
        Route::get('/data', [InventoryPenjualansebelumController::class, 'data'])->name('data');
        Route::put('/{trkasir}/follow-up', [InventoryPenjualansebelumController::class, 'updateFollowUp'])->name('follow-up');

        Route::get('/{trkasir}/struk', [InventoryTrkasirController::class, 'struk'])->name('struk');
        Route::get('/{trkasir}/kwitansi', [InventoryTrkasirController::class, 'kwitansi'])->name('kwitansi');
        Route::get('/{trkasir}/invoice', [InventoryTrkasirController::class, 'invoice'])->name('invoice');
        Route::get('/{trkasir}/edit', [InventoryTrkasirController::class, 'edit'])->name('edit');
        Route::put('/{trkasir}', [InventoryTrkasirController::class, 'update'])->name('update');
        Route::delete('/{trkasir}', [InventoryTrkasirController::class, 'destroy'])->name('destroy');

        Route::get('/detail', [InventoryTrkasirController::class, 'detailIndex'])->name('detail.index');
        Route::post('/detail', [InventoryTrkasirController::class, 'detailStore'])->name('detail.store');
        Route::put('/detail/{detail}/qty', [InventoryTrkasirController::class, 'detailUpdateQty'])->name('detail.update-qty');
        Route::delete('/detail/{detail}', [InventoryTrkasirController::class, 'detailDestroy'])->name('detail.destroy');

        Route::post('/item-search', [InventoryTrkasirController::class, 'itemSearch'])->name('item-search');
        Route::post('/item-resolve', [InventoryTrkasirController::class, 'itemResolve'])->name('item-resolve');
        Route::get('/item-picker', [InventoryTrkasirController::class, 'itemPicker'])->name('item-picker');
        Route::get('/bundle-picker', [InventoryTrkasirController::class, 'bundlePicker'])->name('bundle-picker');
        Route::post('/bundle-resolve', [InventoryTrkasirController::class, 'bundleResolve'])->name('bundle-resolve');
        Route::get('/batch-picker', [InventoryTrkasirController::class, 'batchPicker'])->name('batch-picker');
        Route::get('/pelanggan-picker', [InventoryTrkasirController::class, 'pelangganPicker'])->name('pelanggan-picker');
    });

    Route::prefix('catatan')->middleware('inventory.module:catatan')->name('catatan.')->group(function () {
        Route::get('/', [InventoryCatatanController::class, 'index'])->name('index');
        Route::get('/create', [InventoryCatatanController::class, 'create'])->name('create');
        Route::post('/', [InventoryCatatanController::class, 'store'])->name('store');
        Route::get('/{catatan}/edit', [InventoryCatatanController::class, 'edit'])->name('edit');
        Route::put('/{catatan}', [InventoryCatatanController::class, 'update'])->name('update');
        Route::delete('/{catatan}', [InventoryCatatanController::class, 'destroy'])->name('destroy');
        Route::get('/{catatan}', [InventoryCatatanController::class, 'show'])->name('show');
    });

    // Laporan > Item Barang (flag lpitem) -- laporan baca-saja atas tabel barang,
    // terpisah dari modul CRUD Item Barang (mbarang).
    Route::prefix('lpitem')->middleware('inventory.module:lpitem')->name('lpitem.')->group(function () {
        Route::get('/', [InventoryLpitemController::class, 'index'])->name('index');
        Route::get('/cetak', [InventoryLpitemController::class, 'cetak'])->name('cetak');
        Route::get('/excel', [InventoryLpitemController::class, 'excel'])->name('excel');
    });

    // Laporan > Barang Masuk (flag lpbrgmasuk) -- laporan baca-saja atas
    // trbmasuk/trbmasuk_detail, terpisah dari modul transaksi tbm/tbmpbf.
    Route::prefix('lpbrgmasuk')->middleware('inventory.module:lpbrgmasuk')->name('lpbrgmasuk.')->group(function () {
        Route::get('/', [InventoryLpbrgmasukController::class, 'index'])->name('index');
        Route::get('/cetak', [InventoryLpbrgmasukController::class, 'cetak'])->name('cetak');
        Route::get('/excel', [InventoryLpbrgmasukController::class, 'excel'])->name('excel');
    });

    // Laporan > Penjualan (flag lpkasir) -- laporan baca-saja atas trkasir/trkasir_detail,
    // terpisah dari modul transaksi Penjualan/Kasir (tpk).
    Route::prefix('lpkasir')->middleware('inventory.module:lpkasir')->name('lpkasir.')->group(function () {
        Route::get('/', [InventoryLpkasirController::class, 'index'])->name('index');
        Route::get('/tampil', [InventoryLpkasirController::class, 'tampil'])->name('tampil');
        Route::get('/cetak', [InventoryLpkasirController::class, 'cetak'])->name('cetak');
        Route::get('/excel', [InventoryLpkasirController::class, 'excel'])->name('excel');
        Route::get('/perbandingan', [InventoryLpkasirController::class, 'perbandingan'])->name('perbandingan');
    });

    // Laporan > Laba Penjualan (flag labapenjualan) -- laporan baca-saja atas
    // trkasir/trkasir_detail, laba dibaca dari trkasir_detail.profit yang sudah
    // dihitung saat barang ditambahkan ke keranjang di modul tpk.
    Route::prefix('labapenjualan')->middleware('inventory.module:labapenjualan')->name('labapenjualan.')->group(function () {
        Route::get('/', [InventoryLabapenjualanController::class, 'index'])->name('index');
        Route::get('/cetak', [InventoryLabapenjualanController::class, 'cetak'])->name('cetak');
        Route::get('/cetak-ringkasan', [InventoryLabapenjualanController::class, 'cetakRingkasan'])->name('cetak-ringkasan');
        Route::get('/excel', [InventoryLabapenjualanController::class, 'excel'])->name('excel');
    });

    // Laporan > Detail Jenis Penjualan (flag labajenisobat, label lama "Jenis
    // Penjualan") -- laporan baca-saja, transaksi dikelompokkan per jenis
    // penjualan (Reguler/Resep/Nakes/SEMUA).
    Route::prefix('labajenisobat')->middleware('inventory.module:labajenisobat')->name('labajenisobat.')->group(function () {
        Route::get('/', [InventoryLabajenisobatController::class, 'index'])->name('index');
        Route::get('/cetak', [InventoryLabajenisobatController::class, 'cetak'])->name('cetak');
        Route::get('/excel', [InventoryLabajenisobatController::class, 'excel'])->name('excel');
    });

    // Laporan > Neraca Laba Rugi (flag neraca) -- satu halaman, form + hasil inline
    // (act=tes legacy) + cetak PDF (FPDF asli). Tidak ada export Excel di legacy.
    Route::prefix('neraca')->middleware('inventory.module:neraca')->name('neraca.')->group(function () {
        Route::get('/', [InventoryNeracaController::class, 'index'])->name('index');
        Route::get('/cetak', [InventoryNeracaController::class, 'cetak'])->name('cetak');
    });

    // Laporan > Stok Opname (flag BARU lapstokopname -- legacy tidak menggerbang
    // halaman ini per-admin sama sekali, lihat catatan kelas InventoryLapstokopnameController).
    Route::prefix('lapstokopname')->middleware('inventory.module:lapstokopname')->name('lapstokopname.')->group(function () {
        Route::get('/', [InventoryLapstokopnameController::class, 'index'])->name('index');
        Route::get('/laporan', [InventoryLapstokopnameController::class, 'laporan'])->name('laporan');
        Route::get('/detail-belum-dicek', [InventoryLapstokopnameController::class, 'detailBelumDicek'])->name('detail-belum-dicek');
        Route::get('/excel', [InventoryLapstokopnameController::class, 'excel'])->name('excel');
        Route::post('/sinkron-minus', [InventoryLapstokopnameController::class, 'sinkronMinus'])->name('sinkron-minus');
        Route::post('/sinkron-plus', [InventoryLapstokopnameController::class, 'sinkronPlus'])->name('sinkron-plus');
    });

    // Laporan > Laporan Dekat Expired (flag BARU lapbatch -- legacy tidak menggerbang
    // halaman ini per-admin sama sekali, lihat catatan kelas InventoryLapbatchController).
    Route::prefix('lapbatch')->middleware('inventory.module:lapbatch')->name('lapbatch.')->group(function () {
        Route::get('/', [\App\Http\Controllers\InventoryLapbatchController::class, 'index'])->name('index');
        Route::post('/tampil', [\App\Http\Controllers\InventoryLapbatchController::class, 'tampil'])->name('tampil');
    });

    // Laporan > Penjualan per Rak Obat (flag BARU lprakobat -- fitur baru, bukan
    // porting dari legacy, lihat catatan kelas InventoryLprakobatController).
    // Filter tanggal/shift/petugas konsepnya sama persis dengan Laporan > Penjualan
    // (lpkasir) di atas.
    Route::prefix('lprakobat')->middleware('inventory.module:lprakobat')->name('lprakobat.')->group(function () {
        Route::get('/', [\App\Http\Controllers\InventoryLprakobatController::class, 'index'])->name('index');
        Route::get('/tampil', [\App\Http\Controllers\InventoryLprakobatController::class, 'tampil'])->name('tampil');
        Route::get('/excel', [\App\Http\Controllers\InventoryLprakobatController::class, 'excel'])->name('excel');
    });

    // Laporan > Komisi Pegawai & Evaluasi Pegawai -- TIDAK digerbang lewat
    // middleware inventory.module:x standar (tidak ada 1 kolom flag yang cocok
    // untuk keduanya, lihat catatan kelas masing-masing controller); setiap
    // method menegakkan abort_unless() sendiri, dan link sidebar-nya dirender
    // manual di app.blade.php, bukan lewat Admin::PERMISSION_GROUPS.
    Route::prefix('lapkomisi')->name('lapkomisi.')->group(function () {
        Route::get('/', [InventoryLapkomisiController::class, 'index'])->name('index');
        Route::get('/tampil', [InventoryLapkomisiController::class, 'tampil'])->name('tampil');
        Route::get('/detail', [InventoryLapkomisiController::class, 'detail'])->name('detail');
        Route::get('/detail/cetak', [InventoryLapkomisiController::class, 'detailCetak'])->name('detail.cetak');
    });

    Route::prefix('evaluasi')->name('evaluasi.')->group(function () {
        Route::get('/', [InventoryEvaluasiController::class, 'index'])->name('index');
        Route::get('/tampil', [InventoryEvaluasiController::class, 'tampil'])->name('tampil');
        Route::get('/detail', [InventoryEvaluasiController::class, 'detail'])->name('detail');
    });

    // Gaji Karyawan / Slip Gaji / Rekap Gaji -- adaptasi public/yasfigrup/masuk/modul/
    // {mod_gaji,mod_gajidetail,mod_rekap_gaji}. KHUSUS pemilik (tidak ada kolom flag
    // admin sendiri, sama seperti legacy Yasfi), digerbang manual lewat gate() di
    // masing-masing controller + disuntik ke sidebar app.blade.php -- pola yang sama
    // dengan lapkomisi/evaluasi di atas.
    Route::prefix('gaji')->name('gaji.')->group(function () {
        Route::get('/', [InventoryGajiController::class, 'index'])->name('index');
        Route::get('/tambah', [InventoryGajiController::class, 'create'])->name('create');
        Route::post('/', [InventoryGajiController::class, 'store'])->name('store');
        Route::get('/{gaji}/edit', [InventoryGajiController::class, 'edit'])->name('edit');
        Route::put('/{gaji}', [InventoryGajiController::class, 'update'])->name('update');
        Route::delete('/{gaji}', [InventoryGajiController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('gaji-detail')->name('gajidetail.')->group(function () {
        Route::get('/', [InventoryGajiDetailController::class, 'index'])->name('index');
        Route::get('/tambah', [InventoryGajiDetailController::class, 'create'])->name('create');
        Route::post('/', [InventoryGajiDetailController::class, 'store'])->name('store');
        Route::get('/jumlah-hari-otomatis', [InventoryGajiDetailController::class, 'jumlahHariOtomatis'])->name('jumlah-hari-otomatis');
        Route::get('/rincian-kehadiran', [InventoryGajiDetailController::class, 'rincianKehadiran'])->name('rincian-kehadiran');
        Route::get('/rincian-kehadiran/cetak', [InventoryGajiDetailController::class, 'rincianKehadiranCetak'])->name('rincian-kehadiran.cetak');
        Route::get('/{gajiDetail}/edit', [InventoryGajiDetailController::class, 'edit'])->name('edit');
        Route::put('/{gajiDetail}', [InventoryGajiDetailController::class, 'update'])->name('update');
        Route::delete('/{gajiDetail}', [InventoryGajiDetailController::class, 'destroy'])->name('destroy');
        Route::get('/{gajiDetail}/cetak', [InventoryGajiDetailController::class, 'cetak'])->name('cetak');
    });

    Route::prefix('rekap-gaji')->name('rekapgaji.')->group(function () {
        Route::get('/', [InventoryRekapGajiController::class, 'index'])->name('index');
        Route::get('/tampil', [InventoryRekapGajiController::class, 'tampil'])->name('tampil');
    });

    // Kehadiran Pegawai (shift, absensi, lembur, cuti) -- digerbang flag
    // `kehadiran` (bukan pemilik-only murni seperti Gaji, lihat catatan kelas
    // InventoryKehadiranController); aksi elevated dikunci abort_unless(isPemilik())
    // per method di controller anak masing-masing.
    Route::prefix('kehadiran')->middleware('inventory.module:kehadiran')->name('kehadiran.')->group(function () {
        Route::get('/', [InventoryKehadiranController::class, 'index'])->name('index');
        Route::get('/skema', [InventoryKehadiranController::class, 'skema'])->name('skema.index');
        Route::get('/checkin', [InventoryKehadiranController::class, 'checkinForm'])->name('checkin.form');
        Route::post('/checkin', [InventoryKehadiranController::class, 'checkin'])->name('checkin.store');
        Route::post('/checkout', [InventoryKehadiranController::class, 'checkout'])->name('checkout');

        Route::prefix('shift')->name('shift.')->group(function () {
            Route::get('/', [InventoryMasterShiftController::class, 'index'])->name('index');
            Route::get('/tambah', [InventoryMasterShiftController::class, 'create'])->name('create');
            Route::post('/', [InventoryMasterShiftController::class, 'store'])->name('store');
            Route::get('/{shift}/edit', [InventoryMasterShiftController::class, 'edit'])->name('edit');
            Route::put('/{shift}', [InventoryMasterShiftController::class, 'update'])->name('update');
            Route::delete('/{shift}', [InventoryMasterShiftController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('jadwal')->name('jadwal.')->group(function () {
            Route::get('/', [InventoryJadwalShiftController::class, 'index'])->name('index');
            Route::get('/tambah', [InventoryJadwalShiftController::class, 'create'])->name('create');
            Route::post('/', [InventoryJadwalShiftController::class, 'store'])->name('store');
            Route::put('/{jadwal}/setujui', [InventoryJadwalShiftController::class, 'approve'])->name('approve');
            Route::put('/{jadwal}/tolak', [InventoryJadwalShiftController::class, 'reject'])->name('reject');
            Route::delete('/{jadwal}', [InventoryJadwalShiftController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('absensi')->name('absensi.')->group(function () {
            Route::get('/', [InventoryAbsensiController::class, 'index'])->name('index');
            Route::get('/tambah', [InventoryAbsensiController::class, 'create'])->name('create');
            Route::post('/', [InventoryAbsensiController::class, 'store'])->name('store');
            Route::get('/{absensi}/edit', [InventoryAbsensiController::class, 'edit'])->name('edit');
            Route::put('/{absensi}', [InventoryAbsensiController::class, 'update'])->name('update');
            Route::delete('/{absensi}', [InventoryAbsensiController::class, 'destroy'])->name('destroy');
            Route::post('/generate-alpha', [InventoryAbsensiController::class, 'generateAlpha'])->name('generate-alpha');
        });

        Route::prefix('lembur')->name('lembur.')->group(function () {
            Route::get('/', [InventoryLemburController::class, 'index'])->name('index');
            Route::get('/tambah', [InventoryLemburController::class, 'create'])->name('create');
            Route::post('/', [InventoryLemburController::class, 'store'])->name('store');
            Route::put('/{lembur}/setujui', [InventoryLemburController::class, 'approve'])->name('approve');
            Route::put('/{lembur}/tolak', [InventoryLemburController::class, 'reject'])->name('reject');
            Route::delete('/{lembur}', [InventoryLemburController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('cuti')->name('cuti.')->group(function () {
            Route::get('/', [InventoryCutiController::class, 'index'])->name('index');
            Route::get('/tambah', [InventoryCutiController::class, 'create'])->name('create');
            Route::post('/', [InventoryCutiController::class, 'store'])->name('store');
            Route::put('/{cuti}/setujui', [InventoryCutiController::class, 'approve'])->name('approve');
            Route::put('/{cuti}/tolak', [InventoryCutiController::class, 'reject'])->name('reject');
            Route::delete('/{cuti}', [InventoryCutiController::class, 'destroy'])->name('destroy');
            Route::get('/kuota', [InventoryCutiController::class, 'kuotaIndex'])->name('kuota.index');
            Route::put('/kuota', [InventoryCutiController::class, 'kuotaUpdate'])->name('kuota.update');
        });
    });
});

// Link referral pendek reseller: domain/{id} -- diletakkan paling akhir dan dibatasi
// hanya angka ([0-9]+) supaya tidak pernah menabrak route lain di atas (mis. /login,
// /staf, /home-page tidak akan cocok dengan pola ini).
Route::get('/{resellerId}', [ResellerController::class, 'referral'])
    ->where('resellerId', '[0-9]+')
    ->name('reseller.referral');
