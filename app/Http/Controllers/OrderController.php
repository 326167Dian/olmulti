<?php

namespace App\Http\Controllers;

use App\Models\CaraBayar;
use App\Models\CompanySetting;
use App\Models\LokasiAntar;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Promo;
use App\Models\QrisPayment;
use App\Models\User;
use App\Models\UserAddress;
use App\Services\BiteshipService;
use App\Services\DeliveryPricingService;
use App\Services\GuestCart;
use App\Services\HubQrisService;
use App\Support\MetaPixel;
use Endroid\QrCode\Builder\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Midtrans\Snap;
use Midtrans\Config;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\DB;
use carbon\Carbon;


class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('backend.v_pesanan.proses', [
            'judul' => 'Pesanan',
            'subJudul' => 'Pesanan Proses',
        ]);
    }

    public function addToCart(Request $request, $id)
    {
        $produk = Product::findOrFail($id);

        // Pengunjung belum login (mis. dari iklan Meta): simpan di keranjang session.
        if (!Auth::check()) {
            if ($produk->stok_barang <= 0) {
                return redirect()->back()->with('error', 'Stok produk tidak mencukupi');
            }
            GuestCart::add($produk);
            $this->pixelAddToCart($produk);

            // Tetap di halaman yang sama; login baru diminta saat buka keranjang/checkout.
            return redirect()->back()->with('cart_toast', 'Produk ditambahkan ke keranjang');
        }

        $customer = User::where('id', Auth::id())->first();

        // Hitung harga setelah diskon (jika ada diskon)
        $hargaFinal = $produk->hrgjual_barang2;
        if ($produk->diskon > 0) {
            $hargaFinal -= ($produk->hrgjual_barang2 * $produk->diskon / 100);
        }

        // Cek apakah stok mencukupi
        if ($produk->stok_barang <= 0) {
            return redirect()->back()->with('error', 'Stok produk tidak mencukupi');
        }

        // Ambil atau buat order
        $order = Order::firstOrCreate(
            ['user_id' => $customer->id, 'status' => 'pending'],
        );

        // Ambil atau buat item order
        $orderItem = OrderItem::firstOrCreate(
            ['order_id' => $order->id, 'produk_id' => $produk->id_barang],
            ['quantity' => 1, 'harga' => $hargaFinal]
        );

        if (!$orderItem->wasRecentlyCreated) {
            if ($produk->stok_barang < 1) {
                return redirect()->back()->with('error', 'Stok produk tidak mencukupi');
            }

            $orderItem->quantity++;
            $orderItem->save();
        }

        // Tambahkan harga final ke total
        $order->total_harga += $hargaFinal;
        $order->save();

        $this->pixelAddToCart($produk);

        // Cek redirect
        if ($request->input('redirect') == '0') {
            return redirect()->back()->with('cart_toast', 'Produk ditambahkan ke keranjang');
        } else {
            return redirect()->route('order.cart')->with('success', 'Produk berhasil ditambahkan ke keranjang');
        }
    }




    /** Event AddToCart untuk Meta Pixel (tanpa nama produk -- data kesehatan sensitif). */
    private function pixelAddToCart(Product $produk): void
    {
        MetaPixel::flash('AddToCart', [
            'content_ids' => [(string) $produk->id_barang],
            'content_type' => 'product',
            'value' => (float) GuestCart::hargaFinal($produk),
            'currency' => 'IDR',
        ]);
    }

    /** Event Purchase untuk Meta Pixel; eventID = kode pesanan (untuk dedup Conversions API nanti). */
    private function pixelPurchase(Order $order): void
    {
        $order->loadMissing('orderItems');
        MetaPixel::flash('Purchase', [
            'content_ids' => $order->orderItems->pluck('produk_id')->map(fn ($id) => (string) $id)->values()->all(),
            'content_type' => 'product',
            'num_items' => (int) $order->orderItems->sum('quantity'),
            'value' => (float) ($order->total_harga + ($order->biaya_ongkir ?? 0)),
            'currency' => 'IDR',
        ], $order->kode_pesanan);
    }

    /** Tamu yang mau checkout: arahkan ke login, lalu kembali ke keranjang. */
    private function guestToLogin()
    {
        session(['url.intended' => route('order.cart')]);

        return redirect()->route('login.form')
            ->with('info', 'Produk sudah tersimpan di keranjang. Masuk dengan Google sekali saja untuk melanjutkan checkout.');
    }

    public function viewCart()
    {
        if (!Auth::check()) {
            return $this->guestToLogin();
        }

        $jarak = 12;
        $customer = User::where('id', Auth::id())->first();
        $order = Order::where('user_id', $customer->id)->where('status', ['pending', 'paid'])->first();
        if ($order) {
            $order->load('orderItems.produk');
        }
        return view('frontend.v_order.cart', compact('order', 'jarak'));
    }



    public function removeFromCart(Request $request, $id)
    {
        $customer = User::where('id', Auth::id())->first();
        $order = Order::where('user_id', $customer->id)->where('status', 'pending')->first();
        if ($order) {
            $orderItem = OrderItem::where('order_id', $order->id)->where('produk_id', $id)->first();
            if ($orderItem) {
                $order->total_harga -= $orderItem->harga * $orderItem->quantity;
                $orderItem->delete();

                if ($order->total_harga <= 0) {
                    $order->delete();
                } else {
                    $order->save();
                }
            }
        }
        return redirect()->route('order.cart')->with('success', 'Produk berhasil dihapus dari keranjang');
    }

    public function updateCart(Request $request, $id)
    {
        $customer = User::where('id', Auth::id())->first();

        $order = Order::where('user_id', $customer->id)
            ->where('status', 'pending')
            ->first();

        if (!$order) {
            return redirect()->route('order.cart')->with('error', 'Order tidak ditemukan');
        }

        $orderItem = $order->orderItems()->where('id', $id)->first();

        if (!$orderItem) {
            return redirect()->route('order.cart')->with('error', 'Item tidak ditemukan di keranjang');
        }

        $orderItem->load('produk');

        $stok = $orderItem->produk->stok_barang ?? 0;

        $quantity = (int) $request->input('quantity');

        // Cek manual apakah quantity melebihi stok
        if ($quantity > $stok) {
            return redirect()->route('order.cart')->with('error', 'Jumlah produk melebihi stok yang tersedia');
        }

        // Validasi input quantity min 1
        $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        // Update total harga
        $order->total_harga -= $orderItem->harga * $orderItem->quantity;

        $orderItem->quantity = $quantity;
        $orderItem->save();

        $order->total_harga += $orderItem->harga * $orderItem->quantity;
        $order->save();

        return redirect()->route('order.cart')->with('success', 'Keranjang berhasil diperbarui');
    }


    public function selectShipping(Request $request)
    {

        $customer = User::where('id', Auth::id())->first();
        $order = Order::where('user_id', $customer->id)->where('status', 'pending')->first();
        if (!$order || $order->orderItems->count() == 0) {
            return redirect()->route('order.cart')->with('error', 'Keranjang belanja kosong.');
        }
        $lokasiAntar = LokasiAntar::orderBy('jarak_min')->get();
        $alamatLain = UserAddress::where('user_id', $customer->id)->orderByDesc('id')->get();
        $regulerTersedia = (new DeliveryPricingService(CompanySetting::first() ?? new CompanySetting()))
            ->regulerTersediaHariIni();
        $kurirInstanAktif = app(BiteshipService::class)->isConfigured();

        return view('frontend.v_order.shipping', compact(
            'order',
            'customer',
            'lokasiAntar',
            'alamatLain',
            'regulerTersedia',
            'kurirInstanAktif'
        ));
    }

    public function selectPayment()
    {
        $customer = Auth::user();
        $order = Order::where('user_id', Auth::id())
            ->where('status', 'pending')
            ->first();


        $origin = session('origin');        // Kode kota asal
        $originName = session('originName'); // Nama kota asal

        if (!$order) {
            return redirect()->route('order.cart')->with('error', 'Keranjang belanja kosong.');
        }

        // Muat relasi orderItems dan produk terkait
        $order->load('orderItems.produk');

        // Midtrans dinonaktifkan — UI pembayaran sekarang hanya menawarkan QRIS manual.
        // Kode di bawah ini disimpan (bukan dihapus) untuk diaktifkan lagi jika Midtrans dipakai kembali.
        //
        // $grossAmount = $totalHarga + $order->biaya_ongkir;
        // Config::$serverKey = config('midtrans.server_key');
        // Config::$isProduction = false;
        // Config::$isSanitized = true;
        // Config::$is3ds = true;
        // $orderId = $order->id . '-' . time();
        // $params = [
        //     'transaction_details' => [
        //         'order_id' => $orderId,
        //         'gross_amount' => (int) $grossAmount,
        //     ],
        //     'customer_details' => [
        //         'first_name' => $customer->nama,
        //         'email' => $customer->email,
        //         'phone' => $customer->hp,
        //     ],
        //     'enabled_payments' => ['gopay', 'bank_transfer', 'credit_card'],
        // ];
        // $snapToken = Snap::getSnapToken($params);
        $snapToken = null;

        return view('frontend.v_order.payment', [
            'order' => $order,
            'origin' => $origin,
            'originName' => $originName,
            'snapToken' => $snapToken,
            'activePromo' => $this->getActivePromo(),
        ]);
    }

    public function updateOngkir(Request $request)
    {
        $customer = User::where('id', Auth::id())->first();
        $order = Order::where('user_id', $customer->id)->where('status', 'pending')->first();

        if (!$order) {
            return back()->with('error', 'Gagal menyimpan data ongkir');
        }

        $validator = Validator::make($request->all(), [
            'no_tlp' => 'required|string|max:20',
            'tipe_alamat' => 'required|in:rumah,lain',
            'metode_antar' => 'required|in:reguler,express,kurir_instan',
            'kurir_instan_pilihan' => 'required_if:metode_antar,kurir_instan|nullable|string|max:100',
            'rumah_lat' => 'nullable|numeric|between:-90,90',
            'rumah_lng' => 'nullable|numeric|between:-180,180',
            'alamat_lain_pilihan' => 'required_if:tipe_alamat,lain|nullable|string',
            'alamat_baru_label' => 'required_if:alamat_lain_pilihan,baru|nullable|string|max:100',
            'alamat_baru_teks' => 'required_if:alamat_lain_pilihan,baru|nullable|string|max:500',
            'alamat_baru_lat' => 'required_if:alamat_lain_pilihan,baru|nullable|numeric|between:-90,90',
            'alamat_baru_lng' => 'required_if:alamat_lain_pilihan,baru|nullable|numeric|between:-180,180',
        ]);

        $validator->after(function ($validator) use ($request, $customer) {
            $belumPunyaPin = $customer->latitude === null || $customer->longitude === null;
            $pinBaruKosong = !$request->filled('rumah_lat') || !$request->filled('rumah_lng');

            if ($request->input('tipe_alamat') === 'rumah' && $belumPunyaPin && $pinBaruKosong) {
                $validator->errors()->add('rumah_lat', 'Silakan tentukan pin lokasi rumah Anda di peta.');
            }
        });

        $validator->validate();

        if ($request->input('tipe_alamat') === 'rumah') {
            if ($customer->latitude === null || $customer->longitude === null) {
                $customer->latitude = $request->input('rumah_lat');
                $customer->longitude = $request->input('rumah_lng');
                $customer->save();
            }

            $lat = $customer->latitude;
            $lng = $customer->longitude;
            $alamatTeks = $customer->alamat;
            $alamatLabel = null;
        } else {
            if ($request->input('alamat_lain_pilihan') === 'baru') {
                $userAddress = UserAddress::create([
                    'user_id' => $customer->id,
                    'label' => $request->input('alamat_baru_label'),
                    'alamat' => $request->input('alamat_baru_teks'),
                    'latitude' => $request->input('alamat_baru_lat'),
                    'longitude' => $request->input('alamat_baru_lng'),
                ]);
            } else {
                $userAddress = UserAddress::where('user_id', $customer->id)
                    ->find($request->input('alamat_lain_pilihan'));

                if (!$userAddress) {
                    return back()->withInput()->with('error', 'Alamat tidak ditemukan.');
                }
            }

            $lat = $userAddress->latitude;
            $lng = $userAddress->longitude;
            $alamatTeks = $userAddress->alamat;
            $alamatLabel = $userAddress->label;
        }

        $pricing = new DeliveryPricingService(CompanySetting::first() ?? new CompanySetting());

        if ($request->input('metode_antar') === 'kurir_instan') {
            return $this->simpanKurirInstan($request, $order, (float) $lat, (float) $lng, $alamatTeks, $alamatLabel);
        }

        $quote = $pricing->quote((float) $lat, (float) $lng, $request->input('metode_antar'));

        if (!$quote['ok']) {
            return back()->withInput()->with('error', $quote['error']);
        }

        if ($request->input('metode_antar') === 'reguler' && !$pricing->regulerTersediaHariIni()) {
            return back()->withInput()->with('error', 'Pengantaran Reguler sudah tutup untuk hari ini (order setelah jam 15:00 atau hari Minggu tidak ada slot reguler). Silakan pilih Express.');
        }

        $order->tipe_alamat = $request->input('tipe_alamat');
        $order->alamat_label = $alamatLabel;
        $order->alamat = $alamatTeks;
        $order->alamat_lat = $lat;
        $order->alamat_lng = $lng;
        $order->jarak_km = $quote['km'];
        $order->lokasi_antar_id = $quote['tier']->id;
        $order->biaya_ongkir = $quote['biaya'];
        $order->layanan_pengiriman = $request->input('metode_antar') === 'express' ? 'Instan' : 'Reguler';
        $order->kurir_company = null;
        $order->kurir_type = null;
        $order->estimasi_antar = $request->input('metode_antar') === 'express'
            ? $pricing->estimasiAntarExpress()
            : $pricing->estimasiAntarReguler();
        $order->no_tlp = $request->input('no_tlp');
        $order->save();

        return redirect()->route('order.selectpayment');
    }

    /**
     * Kurir Instan (GoSend/Grab via Biteship): tarif diambil ulang dari Biteship di
     * server -- harga dari browser tidak dipakai. Radius tetap dibatasi
     * DeliveryPricingService::MAX_RADIUS_KM, tapi tidak butuh tier lokasi_antar.
     */
    private function simpanKurirInstan(Request $request, Order $order, float $lat, float $lng, ?string $alamatTeks, ?string $alamatLabel)
    {
        $biteship = app(BiteshipService::class);

        if (!$biteship->isConfigured()) {
            return back()->withInput()->with('error', 'Kurir Instan belum tersedia. Silakan pilih Reguler/Express.');
        }

        $km = (CompanySetting::first() ?? new CompanySetting())->jarakKmDari($lat, $lng);

        if ($km === null) {
            return back()->withInput()->with('error', 'Lokasi apotek belum diatur. Hubungi admin.');
        }

        if ($km > DeliveryPricingService::MAX_RADIUS_KM) {
            return back()->withInput()->with('error', sprintf(
                'Alamat berada di luar radius pengantaran maksimal %g km (jarak %.2f km).',
                DeliveryPricingService::MAX_RADIUS_KM,
                $km
            ));
        }

        try {
            $rate = $biteship->findRate($lat, $lng, $order, (string) $request->input('kurir_instan_pilihan'));
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput()->with('error', 'Tarif kurir instan sedang tidak bisa diambil. Silakan coba lagi atau pilih Reguler/Express.');
        }

        if (!$rate) {
            return back()->withInput()->with('error', 'Layanan kurir yang dipilih sudah tidak tersedia. Silakan pilih ulang.');
        }

        $order->tipe_alamat = $request->input('tipe_alamat');
        $order->alamat_label = $alamatLabel;
        $order->alamat = $alamatTeks;
        $order->alamat_lat = $lat;
        $order->alamat_lng = $lng;
        $order->jarak_km = round($km, 2);
        $order->lokasi_antar_id = null;
        $order->biaya_ongkir = $rate['price'];
        $order->layanan_pengiriman = $rate['label'];
        $order->kurir_company = $rate['company'];
        $order->kurir_type = $rate['type'];
        $order->estimasi_antar = now()->addHours(2);
        $order->no_tlp = $request->input('no_tlp');
        $order->save();

        return redirect()->route('order.selectpayment');
    }

    public function orderHistory()
    {
        $customer = User::where('id', Auth::id())->first();;;
        // $orders = Order::where('customer_id', $customer->id)->where('status', 'completed')->get();
        $statuses = ['Paid', 'Kirim', 'Barang Siap Diambil', 'Selesai', 'Proses COD', 'Proses konfirmasi pembayaran', 'Ditolak', 'Dibatalkan'];
        $orders = Order::where('user_id', $customer->id)
            ->whereIn('status', $statuses)
            ->orderBy('id', 'desc')
            ->get();
        return view('frontend.v_order.history', compact('orders'));
    }

    public function invoiceFrontend($id)
    {
        $order = Order::findOrFail($id);
        return view('frontend.v_order.invoice', [
            'judul' => 'Pesanan',
            'subJudul' => 'Pesanan Proses',
            'judul' => 'Data Transaksi',
            'order' => $order,
        ]);
    }

    public function invoiceBackend($id)
    {
        $order = Order::with('orderItems.produk')->findOrFail($id);

        return view('backend.order.invoice', [
            'judul' => 'Pesanan',
            'subJudul' => 'Pesanan Proses',
            'judul' => 'Data Transaksi',
            'order' => $order,
        ]);
    }


    /**
     * Ambil promo yang sedang berlangsung (tanggal_awal <= hari ini <= tanggal_akhir).
     */
    private function getActivePromo(): ?Promo
    {
        $today = now()->toDateString();

        return Promo::where('status', 'active')
            ->whereDate('tanggal_awal', '<=', $today)
            ->whereDate('tanggal_akhir', '>=', $today)
            ->orderByDesc('tanggal_awal')
            ->first();
    }

    /**
     * Terapkan promo yang sedang berlangsung ke order: kurangi total_harga sebesar
     * nilai_diskon promo dan simpan snapshot promonya agar tetap konsisten meski
     * promo diubah/dihapus di kemudian hari.
     */
    private function applyActivePromo(Order $order): void
    {
        $promo = $this->getActivePromo();

        if (!$promo) {
            return;
        }

        $totalDiskon = round($order->total_harga * $promo->nilai_diskon / 100, 2);

        $order->promo_id = $promo->id;
        $order->nama_promo = $promo->nama_promo;
        $order->nilai_diskon_promo = $promo->nilai_diskon;
        $order->total_diskon = $totalDiskon;
        $order->total_harga -= $totalDiskon;
    }

    public function complete()
    {
        $customer = Auth::user();
        // Menggunakan whereIn untuk mencari status 'pending' ATAU 'Proses COD'
        $order = Order::where('user_id', $customer->id)
            ->whereIn('status', ['pending']) // Koreksi di sini
            ->with('orderItems.produk') // Pastikan relasi orderItems dan produk terkait dimuat
            ->first();

        // Jika tidak ada order yang ditemukan dengan status pending/Proses COD
        if (!$order) {
            return redirect()->route('order.history')->with('error', 'Tidak ada pesanan yang perlu diselesaikan atau status tidak valid.');
        }

        $today = date('Y-m-d');
        // Pastikan Anda hanya menghitung order yang sudah paid atau completed untuk nomor invoice
        $todayOrderCount = Order::whereDate('created_at', $today)->where('status', 'Paid')->count();
        $nextOrderNumber = $todayOrderCount + 1;
        $invoice = 'ORD-' . date('Ymd') . '-' . str_pad($nextOrderNumber, 4, '0', STR_PAD_LEFT);

        // Update status order dan kode pesanan
        $order->tipe_pembayaran = 'Midtrans';
        $order->status = 'Paid'; // Atau 'Completed' jika itu status akhir Anda
        $order->kode_pesanan = $invoice;
        // Order bisa tertahan lama di keranjang (status pending) sebelum dibayar --
        // majukan created_at ke saat pembayaran dikonfirmasi ini supaya tanggal
        // transaksi di laporan/pembukuan tidak terbaca di bulan keranjang dibuat.
        $order->created_at = now();

        // Layanan pengiriman untuk "Dikirim ke alamat" sudah ditentukan pelanggan
        // (Reguler/Express) saat mengisi form alamat -- lihat updateOngkir(). Jangan
        // timpa lagi di sini berdasarkan nominal transaksi (skema itu sudah dihapus).
        if ($order->tipe_layanan === 'Ambil di toko') {
            $order->layanan_pengiriman = 'Ambil ditempat';
        }

        // --- Logika Pengurangan Stok ---
        foreach ($order->orderItems as $item) {
            $product = $item->produk; // Akses model Produk melalui relasi
            if ($product) {
                // Pastikan stok tidak menjadi negatif (opsional, tergantung kebijakan Anda)
                if ($product->stok_barang >= $item->quantity) {
                    $product->stok_barang -= $item->quantity; // Kurangi stok
                    $product->save(); // Simpan perubahan stok ke database
                } else {
                    // Opsional: Tangani kasus stok tidak mencukupi
                    // Ini bisa terjadi jika stok berkurang di antara waktu user checkout dan complete
                    // Anda bisa log error, mengembalikan pembayaran, atau memberi tahu user
                    return redirect()->route('order.cart')->with('error', 'Stok barang ' . $product->nm_barang . ' tidak mencukupi.');
                }
            }
        }
        // --- Akhir Logika Pengurangan Stok ---

        $this->applyActivePromo($order);

        $order->save(); // Simpan perubahan status dan kode_pesanan order
        $this->pixelPurchase($order);

        return redirect()->route('order.history')->with('success', 'Checkout berhasil. Pesanan Anda telah diproses.');
    }

    public function callback(Request $request)
    {
        // dd($request->all());
        $serverKey = config('midtrans.server_key');
        $hashed = hash("sha512", $request->order_id . $request->status_code . $request->gross_amount . $serverKey);
        if ($hashed == $request->signature_key) {
            $order = Order::find($request->order_id);
            if ($order) {
                $order->update(['status' => 'Paid']);
            }
        }
    }

    public function processOrder()
    {
        //backend 
        $order = Order::whereIn('status', ['Paid', 'Kirim'])->orderBy('id', 'desc')->get();
        return view('backend.order.process', [
            'index' => $order
        ]);
    }

    public function getProcessOrder(Request $request)
    {
        if ($request->ajax()) {
            $data = Order::with('user')
                ->whereIn('status', ['Proses COD', 'Paid', 'Kirim', 'Barang Siap Diambil', 'Proses konfirmasi pembayaran'])
                ->orderBy('id', 'desc');

            return DataTables::of($data)
                ->addIndexColumn()
                ->editColumn('created_at', fn($row) => $row->created_at->format('Y-m-d H:i'))
                ->editColumn('total_harga', fn($row) => 'Rp ' . number_format($row->total_harga, 0, ',', '.'))
                ->editColumn('status', function ($row) {
                    if ($row->status === 'Proses konfirmasi pembayaran') {
                        return '<span class="badge bg-warning text-dark">' . e($row->status) . '</span>';
                    }
                    return e($row->status);
                })
                ->addColumn('bukti_pembayaran_thumb', function ($row) {
                    if (empty($row->bukti_pembayaran)) {
                        return '-';
                    }
                    $url = asset('storage/' . $row->bukti_pembayaran);
                    return '<a href="' . $url . '" target="_blank" title="Lihat bukti pembayaran">'
                        . '<img src="' . $url . '" alt="Bukti pembayaran" class="img-thumbnail" '
                        . 'style="width:50px;height:50px;object-fit:cover;">'
                        . '</a>';
                })
                ->addColumn('pelanggan', fn($row) => $row->user->name ?? '-')
                ->addColumn('petugas_approval', function ($row) {
                    if (empty($row->petugas_approval)) {
                        return '-';
                    }
                    $waktu = $row->waktu_approval ? $row->waktu_approval->format('Y-m-d H:i') : '';
                    return e($row->petugas_approval) . ($waktu ? '<br><small class="text-muted">' . $waktu . '</small>' : '');
                })
                ->addColumn('aksi', function ($row) {
                    $btn = '<div class="dropdown position-relative d-inline-block">
                    <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        Action
                    </button>
                    <div class="dropdown-menu center-below p-2 shadow" style="min-width: 160px;">
                        <a href="' . route('pesanan.proses.detail', $row->id) . '" class="btn btn-primary btn-sm w-100 mb-1">
                             Update Pesanan
                        </a>
                        <button onclick=\'batalkanPesanan("' . route('pesanan.batalkan', $row->id) . '")\' class="btn btn-danger btn-sm w-100 mb-1">
                            Batalkan Pesanan
                        </button>
                        <a href="' . route('invoice.backend', $row->id) . '" target="_blank" class="btn btn-success btn-sm w-100 mb-1">
                            Cetak Invoice
                        </a>';

                    // Tambahkan tombol WhatsApp
                    if (!empty($row->user?->no_tlp)) {
                        // ubah 08xxx menjadi 628xxx
                        $phone = preg_replace('/^0/', '62', $row->user->no_tlp);

                        // bisa ditambah template pesan otomatis
                        $message = urlencode("Halo {$row->user->name}, pesanan Anda dengan ID #{$row->id} sedang diproses.");

                        $btn .= '<a href="https://wa.me/' . $phone . '?text=' . $message . '" target="_blank" class="btn btn-outline-success btn-sm w-100 mt-1">
                                <i class="fab fa-whatsapp"></i> WhatsApp
                             </a>';
                    }

                    $btn .= '</div></div>';
                    return $btn;
                })
                ->rawColumns(['aksi', 'status', 'bukti_pembayaran_thumb', 'petugas_approval'])
                ->make(true);
        }
    }

    public function finishedOrders()
    {
        //backend 
        $order = Order::where('status', 'Selesai')->orderBy('id', 'desc')->get();
        return view('backend.order.finished', [
            'judul' => 'Pesanan',
            'subJudul' => 'Pesanan Selesai',
            'judul' => 'Data Transaksi',
            'index' => $order
        ]);
    }

    public function getFinishedOrders(Request $request)
    {
        if ($request->ajax()) {
            $data = Order::with('user')
                ->where('status', 'Selesai')
                ->orWhere('status', 'Dibatalkan')
                ->orderBy('id', 'desc');

            return DataTables::of($data)
                ->addIndexColumn()
                ->editColumn('created_at', fn($row) => $row->created_at->format('Y-m-d H:i'))
                ->editColumn('total_harga', fn($row) => 'Rp ' . number_format($row->total_harga, 0, ',', '.'))
                ->addColumn('pelanggan', fn($row) => $row->user->name ?? '-')
                ->addColumn('penyerahan', function ($row) {
                    if (empty($row->image)) {
                        return $row->catatan ? e($row->catatan) : '-';
                    }
                    $url = asset('storage/' . $row->image);
                    $thumb = '<a href="' . $url . '" target="_blank" title="Lihat foto penyerahan">'
                        . '<img src="' . $url . '" alt="Foto penyerahan" class="img-thumbnail" '
                        . 'style="width:50px;height:50px;object-fit:cover;">'
                        . '</a>';
                    return $thumb . ($row->catatan ? '<br><small>' . e($row->catatan) . '</small>' : '');
                })
                ->addColumn('aksi', function ($row) {
                    $btn = '<div class="dropdown position-relative d-inline-block">
                        <button class="btn btn-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            Action
                        </button>
                        <div class="dropdown-menu center-below p-2 shadow" style="min-width: 140px;">
                            <a href="' . route('pesanan.proses.detail', $row->id) . '" class="btn btn-primary btn-sm w-100 mb-1">
                                 Detail Pesanan
                            </a>
                            <a href=" ' . route('invoice.backend', $row->id) . ' " target="_blank" class="btn btn-success btn-sm w-100">
                                Cetak Invoice
                            </a>
                        </div>
                    </div>';
                    return $btn;
                })
                ->rawColumns(['aksi', 'penyerahan'])
                ->make(true);
        }
    }


    public function statusDetail($id)
    {
        $order = Order::findOrFail($id);
        return view('backend.order.show', [
            'judul' => 'Pesanan',
            'subJudul' => 'Pesanan Proses',
            'judul' => 'Data Transaksi',
            'order' => $order,
        ]);
    }

    public function statusUpdate(Request $request, string $id)
    {
        $order = Order::findOrFail($id);

        $validatedData = $request->validate([
            'status' => 'required|in:Paid,Kirim,Selesai,Barang Siap Diambil,Dibatalkan,Proses COD,Ditolak',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
            'catatan' => 'nullable|string|max:255',
        ]);

        $oldStatus = $order->status;
        $tglharini = Carbon::now()->format('Y-m-d');

        // Approve/reject pembayaran QRIS ('Proses konfirmasi pembayaran' <-> 'Paid'/'Ditolak') tidak
        // menyentuh data kasir (trkasir), jadi tidak perlu shift kasir aktif seperti transisi status lain.
        $isPaymentVerification = $oldStatus === 'Proses konfirmasi pembayaran'
            && in_array($validatedData['status'], ['Paid', 'Ditolak']);

        $shift = null;
        if (!$isPaymentVerification) {
            $activeShift = DB::table('waktukerja')
                ->where('status', 'ON')
                ->where('tanggal', $tglharini)
                ->orderBy('id_shift', 'desc')
                ->first();

            if (!$activeShift) {
                return redirect()->route('pesanan.proses')
                    ->with('error', 'Tidak ada shift aktif. Silakan buka shift terlebih dahulu.');
            }

            $shift = $activeShift->shift;
        }

        try {
            DB::beginTransaction();

            // Jika pembayaran QRIS ditolak, kembalikan stok yang sudah dikurangi saat bukti bayar dikirim
            if ($validatedData['status'] === 'Ditolak' && $oldStatus !== 'Ditolak') {
                $order->load('orderItems.produk');
                foreach ($order->orderItems as $item) {
                    $produk = $item->produk;
                    if ($produk) {
                        $produk->stok_barang += $item->quantity;
                        $produk->save();
                    }
                }
            }

            // Catat petugas yang approve/reject pembayaran QRIS
            if ($isPaymentVerification) {
                $admin = Auth::user();
                $order->petugas_approval = $admin->nama_lengkap ?? $admin->username ?? '-';
                $order->waktu_approval = now();
            }

            // Foto & catatan penyerahan (opsional) saat pesanan ditandai Selesai
            if ($validatedData['status'] === 'Selesai') {
                if ($request->hasFile('image')) {
                    if (!Storage::disk('public')->exists(tenant_storage_dir('penyerahan'))) {
                        Storage::disk('public')->makeDirectory(tenant_storage_dir('penyerahan'));
                    }
                    if ($order->image && Storage::disk('public')->exists($order->image)) {
                        Storage::disk('public')->delete($order->image);
                    }
                    $order->image = $request->file('image')->store(tenant_storage_dir('penyerahan'), 'public');
                }
                if ($request->filled('catatan')) {
                    $order->catatan = $request->input('catatan');
                }
            }

            // Jika status berubah ke "Selesai", insert ke trkasir
            if ($validatedData['status'] === 'Selesai' && $oldStatus !== 'Selesai') {
                $user = $order->user;
                $idReseller = $user->referred_by_reseller_id;

                // insert ke trkasir
                DB::table('trkasir')->insertGetId([
                    'kd_trkasir'       => $order->kode_pesanan,
                    'id_user'          => Auth::id(),
                    'petugas'          => Auth::user()->username,
                    'shift'            => $shift,
                    'tgl_trkasir'      => now(),
                    'id_pelanggan'     => 0,
                    'nm_pelanggan'     => $user->name,
                    'tlp_pelanggan'    => $user->no_tlp ?? '-',
                    'alamat_pelanggan' => $user->alamat ?? '-',
                    'ttl_trkasir'      => $order->total_harga,
                    // 1=Tunai (COD). 'QRIS GDC' = QRIS Dinamis (GDC Pay, otomatis) --
                    // pakai id carabayar "QRIS" yang sebenarnya (lihat migration
                    // seed_qris_carabayar_row), bukan angka hardcode. Selain itu (Qris
                    // manual upload bukti, Midtrans, dll) dianggap Transfer biasa.
                    'id_carabayar'     => match ($order->tipe_pembayaran) {
                        'COD' => 1,
                        'QRIS GDC' => CaraBayar::where('nm_carabayar', 'QRIS')->value('id_carabayar') ?? 2,
                        default => 2,
                    },
                    'jenistx'          => 3,
                    'poin_awal'        => 0,
                    'tambahan_poin'    => 0,
                    'redeem_poin'      => 0,
                ]);

                // insert detail barang
                foreach ($order->orderItems as $item) {
                    $barang = DB::table('barang')->where('id_barang', $item->produk_id)->first();
                    if (!$barang) {
                        throw new \Exception("Barang dengan ID {$item->produk_id} tidak ditemukan");
                    }

                    $modal = $barang->hrgsat_barang ?? 0;

                    DB::table('trkasir_detail')->insert([
                        'kd_trkasir'       => $order->kode_pesanan,
                        'id_barang'        => $barang->id_barang,
                        'kd_barang'        => $barang->kd_barang,
                        'nmbrg_dtrkasir'   => $barang->nm_barang,
                        'qty_dtrkasir'     => $item->quantity,
                        'sat_dtrkasir'     => $barang->sat_barang,
                        'hrgjual_dtrkasir' => $item->harga,
                        'modal'            => $modal,
                        'profit'           => ($item->harga - $modal) * $item->quantity,
                        'hrgttl_dtrkasir'  => $item->quantity * $item->harga,
                        'kd_bundle'        => '',
                        'nm_bundle'        => '',
                        'tipe'             => 3,
                        'idadmin'          => Auth::id(),
                        'id_reseller'      => $idReseller,
                        'waktu'            => now(),
                    ]);
                }
            }

            // Update status order hanya kalau semua berhasil
            $order->update([
                'status' => $validatedData['status']
            ]);

            DB::commit();

            return redirect()->route('pesanan.proses')
                ->with('success', 'Status pesanan berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();

            return redirect()->route('pesanan.proses')
                ->with('error', 'Gagal memperbarui status: ' . $e->getMessage());
        }
    }



    public function batalkan($id)
    {
        DB::beginTransaction();

        try {
            // Ambil pesanan beserta item dan produk
            $order = Order::with('orderItems.produk')->findOrFail($id);

            // Validasi status
            if (in_array($order->status, ['Paid', 'Kirim'])) {
                return response()->json([
                    'status' => false,
                    'message' => match ($order->status) {
                        'Paid'  => 'Pesanan tidak bisa dibatalkan karena status pesanan sudah dibayar.',
                        'Kirim' => 'Pesanan tidak bisa dibatalkan karena status pesanan sedang dikirim.',
                        default => 'Pesanan tidak bisa dibatalkan karena status pesanan sudah di ' . $order->status . '.',
                    }
                ]);
            }

            // Kembalikan stok setiap produk dari order items
            foreach ($order->orderItems as $item) {
                $produk = $item->produk;

                // Jika produk ditemukan
                if ($produk) {
                    $produk->stok_barang += $item->quantity;
                    $produk->save(); // Eloquent ORM save
                }
            }

            // Update status pesanan
            $order->status = 'Dibatalkan';
            $order->save();

            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Pesanan berhasil dibatalkan dan stok dikembalikan.'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ]);
        }
    }

    public function cod()
    {
        $customer = Auth::user();

        $order = Order::where('user_id', $customer->id)
            ->where('status', 'pending') // hanya order yang belum dibayar
            ->with('orderItems.produk')
            ->first();

        if (!$order) {
            return redirect()->route('order.history')->with('error', 'Tidak ada pesanan yang bisa diproses COD.');
        }

        // Driver GoSend/Grab tidak menagihkan pembayaran untuk apotek.
        if ($order->tipe_layanan === 'Dikirim ke alamat' && $order->isKurirInstan()) {
            return redirect()->route('order.selectpayment')->with('error', 'COD tidak tersedia untuk Kurir Instan (GoSend/Grab). Silakan bayar dengan QRIS.');
        }

        DB::beginTransaction();
        try {
            $alamat = $customer->alamat;

            // Update status dan tipe pembayaran lebih dulu
            $order->tipe_pembayaran = 'COD';
            $order->status = 'Proses COD';

            // Layanan pengiriman untuk "Dikirim ke alamat" sudah ditentukan pelanggan
            // (Gratis Ongkir/Reguler atau Express/Instan) saat mengisi form alamat.
            if ($order->tipe_layanan === 'Ambil di toko') {
                $order->layanan_pengiriman = 'Ambil ditempat';
            }

            // Kurangi stok barang
            foreach ($order->orderItems as $item) {
                $product = $item->produk;
                if ($product) {
                    if ($product->stok_barang >= $item->quantity) {
                        $product->stok_barang -= $item->quantity;
                        $product->save();
                    } else {
                        DB::rollBack();
                        return redirect()->route('order.cart')->with('error', 'Stok barang ' . $product->nm_barang . ' tidak mencukupi.');
                    }
                }
            }

            $this->applyActivePromo($order);

            // Simpan dulu biar dapat ID
            $order->save();

            // Generate kode pesanan berdasarkan ID (auto increment)
            $invoice = 'ORD-' . date('Ymd') . '-' . str_pad($order->id, 6, '0', STR_PAD_LEFT);
            $order->kode_pesanan = $invoice;
            // Order bisa tertahan lama di keranjang (status pending) sebelum COD
            // dikonfirmasi -- majukan created_at ke saat ini supaya tanggal transaksi
            // di laporan/pembukuan tidak terbaca di bulan keranjang dibuat.
            $order->created_at = now();
            $order->save();

            DB::commit();
            $this->pixelPurchase($order);

            return redirect()->route('order.history')->with('success', 'Pesanan COD berhasil dibuat. Silakan tunggu kurir kami.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('order.cart')->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    public function bankTransfer(Request $request)
    {
        $customer = Auth::user();

        $request->validate([
            'bukti_pembayaran' => 'required|image|mimes:jpg,jpeg,png|max:5120',
        ], [
            'bukti_pembayaran.required' => 'Silakan upload screenshot bukti pembayaran QRIS.',
        ]);

        $order = Order::where('user_id', $customer->id)
            ->where('status', 'pending') // hanya order yang belum dibayar
            ->with('orderItems.produk')
            ->first();

        if (!$order) {
            return redirect()->route('order.history')->with('error', 'Tidak ada pesanan yang bisa diproses.');
        }
        DB::beginTransaction();
        try {
            // Simpan bukti pembayaran yang diupload pelanggan
            if (!Storage::disk('public')->exists(tenant_storage_dir('bukti-pembayaran'))) {
                Storage::disk('public')->makeDirectory(tenant_storage_dir('bukti-pembayaran'));
            }
            $order->bukti_pembayaran = $request->file('bukti_pembayaran')->store(tenant_storage_dir('bukti-pembayaran'), 'public');

            // Update status dan tipe pembayaran lebih dulu
            $order->tipe_pembayaran = 'Qris';
            $order->status = 'Proses konfirmasi pembayaran'; // tetap pending sampai pembayaran dikonfirmasi admin

            // Kurangi stok barang
            foreach ($order->orderItems as $item) {
                $product = $item->produk;
                if ($product) {
                    if ($product->stok_barang >= $item->quantity) {
                        $product->stok_barang -= $item->quantity;
                        $product->save();
                    } else {
                        DB::rollBack();
                        return redirect()->route('order.cart')->with('error', 'Stok barang ' . $product->nm_barang . ' tidak mencukupi.');
                    }
                }
            }

            $this->applyActivePromo($order);

            // Simpan dulu biar dapat ID
            $order->save();
            // Generate kode pesanan berdasarkan ID (auto increment)
            $invoice = 'ORD-' . date('Ymd') . '-' . str_pad($order->id, 6, '0', STR_PAD_LEFT);
            $order->kode_pesanan = $invoice;
            // Order bisa tertahan lama di keranjang (status pending) sebelum bukti
            // bayar dikirim -- majukan created_at ke saat ini supaya tanggal transaksi
            // di laporan/pembukuan tidak terbaca di bulan keranjang dibuat.
            $order->created_at = now();
            $order->save();
            DB::commit();
            $this->pixelPurchase($order);
            return redirect()->route('order.history')->with('success', 'Bukti pembayaran berhasil dikirim. Pesanan Anda menunggu verifikasi admin.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->route('order.cart')->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * QRIS Otomatis (GDC Pay, lewat hub mysifacenter.my.id -- lihat HubQrisService).
     * Beda dari bankTransfer() (QRIS manual + upload bukti + approve admin): di sini
     * stok & promo diterapkan di titik yang SAMA (saat QR dibuat, sebelum dibayar,
     * sama seperti bankTransfer()), tapi status order baru pindah ke 'Paid' setelah
     * GDC betul-betul mengonfirmasi (lewat polling di statusGdcQris() ATAU webhook
     * hub, lihat HubQrisWebhookController) -- tidak ada langkah approve manual.
     */
    public function createGdcQris(Request $request)
    {
        $customer = Auth::user();
        $order = Order::where('user_id', $customer->id)
            ->where('status', 'pending')
            ->with('orderItems.produk')
            ->first();

        if (!$order || $order->orderItems->isEmpty()) {
            return redirect()->route('order.cart')->with('error', 'Keranjang belanja kosong.');
        }

        $hubQris = app(HubQrisService::class);
        if (!$hubQris->isConfigured()) {
            return back()->with('error', 'QRIS Otomatis sedang tidak tersedia. Silakan gunakan QRIS Manual.');
        }

        DB::beginTransaction();
        try {
            // Kurangi stok lebih dulu (sama seperti bankTransfer()) -- dikembalikan
            // oleh QrisPayment::markAsFailed() kalau QR ini gagal/kedaluwarsa.
            foreach ($order->orderItems as $item) {
                $product = $item->produk;
                if ($product) {
                    if ($product->stok_barang >= $item->quantity) {
                        $product->stok_barang -= $item->quantity;
                        $product->save();
                    } else {
                        DB::rollBack();
                        return redirect()->route('order.cart')->with('error', 'Stok barang ' . $product->nm_barang . ' tidak mencukupi.');
                    }
                }
            }

            $this->applyActivePromo($order);
            $order->tipe_pembayaran = 'QRIS GDC';
            $order->save();

            $invoice = 'ORD-' . date('Ymd') . '-' . str_pad($order->id, 6, '0', STR_PAD_LEFT);
            $order->kode_pesanan = $invoice;
            // Order bisa tertahan lama di keranjang (status pending) sebelum QR dibuat
            // -- majukan created_at ke saat ini supaya tanggal transaksi di
            // laporan/pembukuan tidak terbaca di bulan keranjang dibuat.
            $order->created_at = now();
            $order->save();

            $totalBayar = (int) round($order->total_harga + ($order->biaya_ongkir ?? 0));
            $referenceNo = (string) Str::uuid();

            $qrisPayment = QrisPayment::create([
                'source' => 'marketplace',
                'reference_no' => $referenceNo,
                'order_id' => $order->id,
                'amount' => $totalBayar,
                'status' => 'pending',
                'expires_at' => now()->addMinutes((int) config('hubqris.qr_expiry_minutes', 15)),
            ]);

            $result = $hubQris->generateQr($referenceNo, $totalBayar);

            $qrisPayment->update([
                'hub_reference_no' => $result['reference_no'] ?? null,
                'qr_content' => $result['qr_content'] ?? null,
            ]);

            DB::commit();

            return redirect()->route('order.qris-gdc.show', $qrisPayment->reference_no);
        } catch (\Throwable $e) {
            DB::rollBack();

            return redirect()->route('order.cart')->with('error', 'QRIS Otomatis sedang tidak tersedia, silakan gunakan QRIS Manual. (' . $e->getMessage() . ')');
        }
    }

    public function showGdcQris(string $reference)
    {
        $qrisPayment = QrisPayment::where('reference_no', $reference)->where('source', 'marketplace')->firstOrFail();

        if ($qrisPayment->isExpired()) {
            $qrisPayment->markAsFailed('expired');
        }

        if ($qrisPayment->status === 'paid') {
            return redirect()->route('order.history')->with('success', 'Pembayaran QRIS berhasil. Terima kasih!');
        }

        $qrDataUri = null;
        if ($qrisPayment->status === 'pending' && $qrisPayment->qr_content) {
            try {
                $qrDataUri = (new Builder())->build(data: $qrisPayment->qr_content, size: 320, margin: 10)->getDataUri();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return view('frontend.v_order.qris-gdc-show', [
            'qrisPayment' => $qrisPayment,
            'qrDataUri' => $qrDataUri,
        ]);
    }

    public function statusGdcQris(string $reference)
    {
        $qrisPayment = QrisPayment::where('reference_no', $reference)->where('source', 'marketplace')->firstOrFail();

        if ($qrisPayment->status === 'paid') {
            return response()->json(['status' => 'paid']);
        }

        if ($qrisPayment->isExpired()) {
            $qrisPayment->markAsFailed('expired');

            return response()->json(['status' => 'expired']);
        }

        // Throttle polling ke hub ke paling cepat sekali tiap 3 detik.
        if (!$qrisPayment->last_checked_at || $qrisPayment->last_checked_at->diffInSeconds(now()) >= 3) {
            try {
                $result = app(HubQrisService::class)->queryStatus($qrisPayment->reference_no);
                $qrisPayment->update(['last_checked_at' => now()]);

                if (($result['status'] ?? '') === 'paid') {
                    $qrisPayment->markAsPaid();
                    $this->pixelPurchase($qrisPayment->order);

                    return response()->json(['status' => 'paid']);
                }

                if (in_array($result['status'] ?? '', ['failed', 'expired'], true)) {
                    $qrisPayment->markAsFailed($result['status']);
                }
            } catch (\Throwable $e) {
                // Biarkan status tetap pending, polling berikutnya akan coba lagi.
            }
        }

        return response()->json(['status' => $qrisPayment->fresh()->status]);
    }


    public function selectPickup(Request $request)
    {
        $request->validate([
            'tipe_layanan' => 'required|in:Dikirim ke alamat,Ambil di toko',
        ]);

        $customer = Auth::user();
        $order = Order::where('user_id', $customer->id)->where('status', 'pending')->first();

        if (!$order) {
            return redirect()->route('order.cart')->with('error', 'Pesanan tidak ditemukan.');
        }

        // simpan pilihan user
        $order->tipe_layanan = $request->tipe_layanan;
        if ($request->tipe_layanan === 'Ambil di toko') {
            // Buang sisa pilihan Kurir Instan kalau pelanggan sempat memilihnya lalu kembali.
            $order->kurir_company = null;
            $order->kurir_type = null;
        }
        $order->save();

        $order->loadMissing('orderItems');
        MetaPixel::flash('InitiateCheckout', [
            'content_ids' => $order->orderItems->pluck('produk_id')->map(fn ($id) => (string) $id)->values()->all(),
            'content_type' => 'product',
            'num_items' => (int) $order->orderItems->sum('quantity'),
            'value' => (float) $order->total_harga,
            'currency' => 'IDR',
        ]);

        // arahkan sesuai pilihan
        if ($request->tipe_layanan === 'Dikirim ke alamat') {
            return redirect()->route('order.selectShipping');
        }

        return redirect()->route('order.selectpayment');
    }
}
