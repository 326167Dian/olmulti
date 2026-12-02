<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\CompanySetting;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use App\Models\JenisObat;
use Illuminate\Support\Facades\Auth;
use App\Models\Order;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Query eager di sini pernah menjalankan boot untuk SEMUA proses (termasuk
        // artisan console, mis. `php artisan migrate`) -- pada database yang benar-benar
        // kosong (belum ada tabel sama sekali, skenario "bangun ulang dari nol"), ini
        // membuat `migrate` sendiri gagal SEBELUM sempat memuat schema dump, karena
        // tabel `company_settings` belum ada. View::share/composer hanya relevan untuk
        // request web sungguhan, jadi dilewati saat runningInConsole().
        if ($this->app->runningInConsole()) {
            return;
        }

        // View::share di sini (boot provider) berjalan SEBELUM middleware IdentifyTenant
        // sempat mengalihkan koneksi DB ke tenant yang benar -- kalau query dijalankan
        // eager di sini, hasilnya selalu data dari koneksi default (.env DB_DATABASE),
        // bukan tenant yang sedang diakses. Makanya dibungkus View::composer('*', ...)
        // supaya query baru jalan saat view dirender, yaitu setelah middleware selesai.
        View::composer('*', function ($view) {
            $view->with('companySetting', CompanySetting::first() ?? new CompanySetting());
            $view->with('jenisobat', JenisObat::get());
            $view->with('kategori', Category::get());
        });
        View::composer('*', function ($view) {
            $cartCount = 0;
            $cartTotal = 0;

            if (Auth::check()) {
                $customer = Auth::user(); // Asumsi relasi user ke customer
                if ($customer) {
                    $order = Order::where('user_id', $customer->id)->where('status', 'pending')->first();
                    if ($order) {
                        // Jumlah item (total quantity)
                        $cartCount = $order->orderItems()->sum('quantity');

                        // Total harga
                        $cartTotal = $order->total_harga;
                    }
                }
            } else {
                // Keranjang tamu (belum login) -- lihat App\Services\GuestCart
                $guest = \App\Services\GuestCart::summary();
                $cartCount = $guest['count'];
                $cartTotal = $guest['total'];
            }

            $view->with('cartCount', $cartCount)->with('cartTotal', $cartTotal);
        });

        View::composer('backend.layouts.app', function ($view) {
            $pendingPaymentCount = Order::where('status', 'Proses konfirmasi pembayaran')->count();
            $latestOrderId = Order::whereNotIn('status', ['Selesai', 'pending', 'Dibatalkan'])->max('id');
            $view->with('pendingPaymentCount', $pendingPaymentCount)
                ->with('latestOrderId', $latestOrderId);
        });
    }
}
