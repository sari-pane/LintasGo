@extends('layouts.auth')

@section('title', 'Masuk Akun Penumpang — LintasGo')

@section('auth-content')
    <span class="text-[11px] font-bold uppercase tracking-wider text-gold">Portal Penumpang</span>
    <h2 class="font-display text-2xl text-ink mt-0.5 mb-4">Masuk Akun Penumpang</h2>

    @if (session('success'))
        <div class="mb-4 p-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-4 p-3 rounded-2xl bg-red-50 border border-vred/30 text-vred text-xs font-semibold">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->has('email') && !old('email'))
        <div class="mb-4 p-3 rounded-2xl bg-red-50 border border-vred/30 text-vred text-xs font-semibold">
            {{ $errors->first('email') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-xs font-semibold text-ink mb-1">Alamat Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                class="w-full px-4 py-2.5 rounded-2xl bg-white border @error('email') border-vred @else border-gold/40 @enderror text-sm text-ink focus:outline-none focus:border-maroon"
                required
                autofocus
            >
            @error('email')
                <p class="text-xs text-vred mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-xs font-semibold text-ink mb-1">Password</label>
            <input
                id="password"
                type="password"
                name="password"
                maxlength="64"
                class="w-full px-4 py-2.5 rounded-2xl bg-white border @error('password') border-vred @else border-gold/40 @enderror text-sm text-ink focus:outline-none focus:border-maroon"
                required
            >
            @error('password')
                <p class="text-xs text-vred mt-1">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-xs text-ink/75 cursor-pointer">
            <input type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }} class="rounded border-gold/40 text-maroon focus:ring-maroon">
            <span>Ingat saya</span>
        </label>

        <button type="submit" class="w-full py-3 rounded-2xl bg-maroon hover:bg-vred text-cream font-semibold text-sm shadow-lg shadow-maroon/25 transition cursor-pointer">
            Masuk
        </button>
    </form>

    <div class="my-4 flex items-center gap-3">
        <span class="h-px flex-1 bg-gold/30"></span>
        <span class="text-[11px] font-semibold uppercase tracking-wider text-ink/50">atau</span>
        <span class="h-px flex-1 bg-gold/30"></span>
    </div>

    <a href="{{ route('auth.google') }}" class="w-full py-2.5 px-4 rounded-2xl bg-white hover:bg-cream border border-gold/40 text-ink font-semibold text-xs sm:text-sm shadow-sm transition flex items-center justify-center gap-2.5">
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
            <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
        </svg>
        <span>Masuk dengan Google</span>
    </a>
@endsection

@section('footer-links')
    <p>Belum punya akun? <a href="{{ route('register') }}" class="font-bold text-maroon hover:underline">Daftar di sini</a></p>
    <p><a href="{{ route('admin.login') }}" class="text-ink/70 hover:text-maroon font-medium">Login sebagai Admin →</a></p>
@endsection
