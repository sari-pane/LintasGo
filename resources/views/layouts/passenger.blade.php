@extends('layouts.app')

@section('title', $title ?? 'LintasGo — Sistem Pemesanan Travel Antar Kota')

@section('content')
<div class="relative z-10 min-h-screen flex flex-col">
    @include('partials.navbar')

    <div class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col gap-5">
        <div class="no-print">
            <h1 class="font-display font-bold text-2xl sm:text-3xl md:text-4xl text-maroon tracking-tight">
                @yield('header-greeting', auth()->check() ? 'Halo, ' . auth()->user()->name : 'Selamat datang di LintasGo')
            </h1>
            <p class="text-xs sm:text-sm text-ink/70 mt-1">
                @yield('header-subtext', 'Jelajahi rute antar kota Jawa Timur dengan armada nyaman dan pilih kursimu sendiri.')
            </p>
        </div>

        @if (session('success'))
            <div class="soft-card rounded-2xl px-4 py-3 border border-emerald-300 bg-emerald-50/90 text-emerald-900 text-xs font-semibold">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="soft-card rounded-2xl px-4 py-3 border border-vred/40 bg-red-50/90 text-vred text-xs font-semibold">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="soft-card rounded-2xl px-4 py-3 border border-vred/40 bg-red-50/90 text-vred text-xs space-y-1">
                @foreach ($errors->all() as $error)<p>• {{ $error }}</p>@endforeach
            </div>
        @endif

        <main class="flex-1 flex flex-col gap-5">
            @yield('main-content')
        </main>
    </div>

    <footer class="py-5 px-4 flex flex-col sm:flex-row items-center justify-center gap-2 sm:gap-6 text-xs text-ink/65 no-print">
        <p>&copy; {{ date('Y') }} LintasGo, travel antar kota Jawa Timur.</p>
        <a href="{{ route('home') }}" class="hover:text-maroon">Beranda</a>
        @auth
            @if (auth()->user()->isPassenger())
                <a href="{{ route('jadwal.index') }}" class="hover:text-maroon">Jadwal</a>
                <a href="{{ route('pemesanan.index') }}" class="hover:text-maroon">Riwayat pesanan</a>
            @endif
        @else
            <a href="{{ route('login') }}" class="hover:text-maroon">Masuk penumpang</a>
            <a href="{{ route('admin.login') }}" class="hover:text-maroon">Portal admin</a>
        @endauth
    </footer>
</div>
@endsection