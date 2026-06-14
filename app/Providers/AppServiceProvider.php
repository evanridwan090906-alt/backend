<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
     *
     * Mendefinisikan named rate limiters untuk API Nexora POS Engine.
     * Semua limiter menggunakan respons JSON terstruktur saat limit terlampaui,
     * bukan HTML 429 default Laravel yang tidak sesuai untuk REST API.
     */
    public function boot(): void
    {
        // ─────────────────────────────────────────────────────────────────────
        // RATE LIMITER: api (default global)
        // 60 request/menit per user yang terautentikasi, atau per IP jika guest.
        // ─────────────────────────────────────────────────────────────────────
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)
                ->by($request->user()?->id ?: $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'success' => false,
                        'status'  => 'rate_limited',
                        'message' => 'Terlalu banyak request. Anda telah melampaui batas 60 request/menit. Tunggu sebentar.',
                        'retry_after_seconds' => $headers['Retry-After'] ?? 60,
                    ], 429, $headers);
                });
        });

        // ─────────────────────────────────────────────────────────────────────
        // RATE LIMITER: login
        // 5 request/menit per IP untuk mencegah serangan brute-force kredensial.
        // Jika limit terlampaui, lock IP selama sisa menit berjalan.
        // ─────────────────────────────────────────────────────────────────────
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)
                ->by($request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'success' => false,
                        'status'  => 'too_many_attempts',
                        'message' => 'Terlalu banyak percobaan login. Akses diblokir sementara. Coba lagi dalam ' . ($headers['Retry-After'] ?? 60) . ' detik.',
                        'retry_after_seconds' => $headers['Retry-After'] ?? 60,
                        'security_note'       => 'Sistem mendeteksi aktivitas brute-force. IP Anda telah dicatat.',
                    ], 429, $headers);
                });
        });

        // ─────────────────────────────────────────────────────────────────────
        // RATE LIMITER: checkout
        // 10 request/menit per USER (bukan IP) untuk mencegah:
        //   → Bot spam transaksi yang menguras stok database
        //   → Race condition pada DB::transaction() checkout
        //   → Invoice fraud dari skrip otomatis
        // ─────────────────────────────────────────────────────────────────────
        RateLimiter::for('checkout', function (Request $request) {
            return Limit::perMinute(10)
                ->by('checkout:' . ($request->user()?->id ?: $request->ip()))
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'success' => false,
                        'status'  => 'checkout_throttled',
                        'message' => 'Limit transaksi terlampaui. Anda hanya diizinkan 10 checkout per menit. Mohon tunggu sebelum melanjutkan.',
                        'retry_after_seconds' => $headers['Retry-After'] ?? 60,
                    ], 429, $headers);
                });
        });

        // ─────────────────────────────────────────────────────────────────────
        // RATE LIMITER: register
        // 5 request/menit per IP untuk mencegah pembuatan akun massal
        // oleh bot script (tenant spam registration).
        // ─────────────────────────────────────────────────────────────────────
        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)
                ->by($request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'success' => false,
                        'status'  => 'registration_throttled',
                        'message' => 'Terlalu banyak percobaan registrasi dari IP ini. Coba lagi dalam ' . ($headers['Retry-After'] ?? 60) . ' detik.',
                        'retry_after_seconds' => $headers['Retry-After'] ?? 60,
                    ], 429, $headers);
                });
        });
    }
}
