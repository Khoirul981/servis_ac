<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        $this->configureRateLimiters();
    }

    /**
     * Define named rate limiters untuk endpoint sensitif (login & order publik).
     */
    private function configureRateLimiters(): void
    {
        // Batasi percobaan login (brute-force) per kombinasi identifier + IP.
        RateLimiter::for('login', function (Request $request) {
            $key = Str::lower((string) $request->input('login')) . '|' . $request->ip();

            return Limit::perMinute(5)->by($key)->response(function () {
                return back()->withInput()->withErrors([
                    'login' => 'Terlalu banyak percobaan masuk. Silakan tunggu 1 menit lalu coba kembali.',
                ]);
            });
        });

        // Batasi akses endpoint publik (lacak/status/kuitansi/autocomplete) per IP
        // untuk memperlambat enumerasi nomor pesanan & scraping data masjid.
        RateLimiter::for('public-order', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        // Perlakuan khusus endpoint sensitif (lebih ketat dari throttle grup publik).
        RateLimiter::for('order_track', function (Request $request) {
            return Limit::perHour(20)->by($request->ip());
        });

        RateLimiter::for('order_status', function (Request $request) {
            return Limit::perHour(30)->by($request->ip());
        });

        RateLimiter::for('order_public_receipt', function (Request $request) {
            return Limit::perHour(20)->by($request->ip());
        });

        RateLimiter::for('api_masjid_autocomplete', function (Request $request) {
            return Limit::perMinute(30)->by($request->ip());
        });
    }
}
