<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PassengerLoginRequest;
use App\Http\Requests\Auth\PassengerRegisterRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PassengerAuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.passenger-login');
    }

    public function login(PassengerLoginRequest $request): RedirectResponse
    {
        $email = Str::lower(trim((string) $request->input('email')));
        $throttleKey = 'passenger-login:' . Str::transliterate($email . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()->withErrors([
                'email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik.",
            ])->onlyInput('email');
        }

        $credentials = [
            'email' => $email,
            'password' => (string) $request->input('password'),
        ];

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            /** @var User $user */
            $user = Auth::user();

            if ($user->role === 'admin') {
                return redirect()->intended(route('admin.dashboard'));
            }

            if ($user->role !== 'passenger') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Kombinasi email dan password tidak cocok.',
                ])->onlyInput('email');
            }

            return redirect()->intended('/jadwal');
        }

        RateLimiter::hit($throttleKey, 60);

        return back()->withErrors([
            'email' => 'Kombinasi email dan password tidak cocok.',
        ])->onlyInput('email');
    }

    public function showRegisterForm(): View
    {
        return view('auth.passenger-register');
    }

    public function register(PassengerRegisterRequest $request): RedirectResponse
    {
        $user = new User([
            'name' => trim((string) $request->validated('name')),
            'email' => Str::lower(trim((string) $request->validated('email'))),
            'phone' => trim((string) $request->validated('phone')),
            'password' => Hash::make((string) $request->validated('password')),
        ]);

        $user->forceFill(['role' => 'passenger'])->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect('/jadwal')->with('success', 'Pendaftaran berhasil. Selamat datang di LintasGo!');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('success', 'Anda telah berhasil keluar.');
    }
}