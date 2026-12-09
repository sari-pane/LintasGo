<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        try {
            return Socialite::driver('google')->redirect();
        } catch (\Throwable $e) {
            Log::warning('Google OAuth redirect gagal: ' . $e->getMessage());

            return redirect()->route('login')
                ->with('error', 'Layanan login Google belum dikonfigurasi atau sedang tidak tersedia.');
        }
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return redirect()->route('login')
                ->with('error', 'Login menggunakan akun Google dibatalkan.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException $e) {
            Log::warning('Google OAuth invalid state: ' . $e->getMessage());

            return redirect()->route('login')
                ->with('error', 'Sesi autentikasi Google telah kedaluwarsa atau tidak valid. Silakan coba lagi.');
        } catch (\Throwable $e) {
            Log::warning('Google OAuth callback gagal: ' . $e->getMessage());

            return redirect()->route('login')
                ->with('error', 'Autentikasi Google gagal diproses. Silakan coba lagi.');
        }

        $googleId = trim((string) $googleUser->getId());
        $email = Str::lower(trim((string) $googleUser->getEmail()));
        $name = trim((string) ($googleUser->getName() ?: $googleUser->getNickname() ?: 'Penumpang LintasGo'));

        if ($googleId === '' || $email === '') {
            return redirect()->route('login')
                ->with('error', 'Data akun Google tidak lengkap. Pastikan izin email diberikan.');
        }

        $rawAttributes = method_exists($googleUser, 'getRaw')
            ? (array) $googleUser->getRaw()
            : (array) ($googleUser->user ?? []);

        $emailVerifiedRaw = $rawAttributes['email_verified'] ?? $rawAttributes['verified_email'] ?? null;
        $isEmailVerified = filter_var($emailVerifiedRaw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        if ($isEmailVerified !== true) {
            return redirect()->route('login')
                ->with('error', 'Alamat email pada akun Google Anda belum terverifikasi.');
        }

        $result = DB::transaction(function () use ($googleId, $email, $name) {
            $userByGoogle = User::where('google_id', $googleId)->lockForUpdate()->first();

            if ($userByGoogle) {
                if ($userByGoogle->role !== 'passenger') {
                    return ['error' => 'Login Google hanya tersedia untuk akun Penumpang. Administrator harus masuk lewat Portal Admin.'];
                }

                if ($userByGoogle->email_verified_at === null) {
                    $userByGoogle->email_verified_at = now();
                    $userByGoogle->save();
                }

                return ['user' => $userByGoogle];
            }

            $userByEmail = User::whereRaw('LOWER(email) = ?', [$email])->lockForUpdate()->first();

            if ($userByEmail) {
                if ($userByEmail->role !== 'passenger') {
                    return ['error' => 'Akun administrator tidak diizinkan masuk melalui Google OAuth. Gunakan Portal Login Admin.'];
                }

                if (! empty($userByEmail->google_id) && $userByEmail->google_id !== $googleId) {
                    return ['error' => 'Email ini sudah terhubung dengan akun Google lain.'];
                }

                $userByEmail->google_id = $googleId;
                if ($userByEmail->email_verified_at === null) {
                    $userByEmail->email_verified_at = now();
                }
                if (trim((string) $userByEmail->name) === '') {
                    $userByEmail->name = $name;
                }
                $userByEmail->save();

                return ['user' => $userByEmail];
            }

            $newUser = new User([
                'name' => $name,
                'email' => $email,
                'google_id' => $googleId,
                'password' => null,
            ]);
            $newUser->forceFill([
                'role' => 'passenger',
                'email_verified_at' => now(),
            ])->save();

            return ['user' => $newUser];
        });

        if (isset($result['error'])) {
            return redirect()->route('login')->with('error', $result['error']);
        }

        $user = $result['user'];

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->intended('/jadwal')
            ->with('success', 'Berhasil masuk dengan Google. Selamat datang di LintasGo!');
    }
}
