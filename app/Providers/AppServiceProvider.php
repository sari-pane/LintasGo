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
     */
    public function boot(): void
    {
        $tooManyAttempts = static function (string $message): \Closure {
            return static function (Request $request, array $headers) use ($message) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                    ], 429, $headers);
                }

                return response($message, 429, $headers);
            };
        };

        RateLimiter::for('oauth', function (Request $request) use ($tooManyAttempts) {
            return Limit::perMinute(10)
                ->by($request->ip())
                ->response($tooManyAttempts('Terlalu banyak permintaan autentikasi Google. Silakan coba lagi dalam 1 menit.'));
        });

        RateLimiter::for('booking-submit', function (Request $request) use ($tooManyAttempts) {
            return Limit::perMinute(10)
                ->by((string) ($request->user()?->id ?: $request->ip()))
                ->response($tooManyAttempts('Terlalu banyak percobaan pemesanan. Silakan tunggu beberapa saat sebelum mencoba lagi.'));
        });

        RateLimiter::for('payment-upload', function (Request $request) use ($tooManyAttempts) {
            return Limit::perMinute(10)
                ->by((string) ($request->user()?->id ?: $request->ip()))
                ->response($tooManyAttempts('Terlalu banyak percobaan unggah bukti pembayaran. Silakan tunggu 1 menit.'));
        });

        RateLimiter::for('admin-payment-verify', function (Request $request) use ($tooManyAttempts) {
            return Limit::perMinute(30)
                ->by((string) ($request->user()?->id ?: $request->ip()))
                ->response($tooManyAttempts('Terlalu banyak permintaan verifikasi pembayaran. Silakan tunggu sejenak.'));
        });

        RateLimiter::for('admin-checkin', function (Request $request) use ($tooManyAttempts) {
            return Limit::perMinute(60)
                ->by((string) ($request->user()?->id ?: $request->ip()))
                ->response($tooManyAttempts('Terlalu banyak percobaan check-in. Silakan tunggu beberapa saat sebelum memindai ulang.'));
        });
    }
}
