@extends('layouts.app')

@section('title', $title ?? 'Panel Operasional — LintasGo Admin')
@section('backdrop-photo', 'https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?auto=format&fit=crop&w=1800&q=80')

@section('content')
@php
    $adminLinks = [
        ['Buku Ledger',       route('admin.dashboard'),         request()->routeIs('admin.dashboard')],
        ['Rute',              route('admin.rute.index'),        request()->routeIs('admin.rute.*', 'admin.routes.*')],
        ['Armada & Kursi',    route('admin.armada.index'),      request()->routeIs('admin.armada.*', 'admin.vehicles.*')],
        ['Sopir',             route('admin.sopir.index'),       request()->routeIs('admin.sopir.*', 'admin.drivers.*')],
        ['Jadwal',            route('admin.jadwal.index'),      request()->routeIs('admin.jadwal.*', 'admin.schedules.*')],
        ['Verifikasi Bayar',  route('admin.pembayaran.index'),  request()->routeIs('admin.pembayaran.*', 'admin.payments.*')],
        ['Rekening & QRIS',   route('admin.rekening.index'),    request()->routeIs('admin.rekening.*')],
        ['Pemesanan',         route('admin.pemesanan.index'),   request()->routeIs('admin.pemesanan.*', 'admin.bookings.*')],
        ['Check-In QR',       route('admin.checkin.index'),     request()->routeIs('admin.checkin.*', 'admin.check-in.*')],
        ['Manifest',          route('admin.manifest.index'),    request()->routeIs('admin.manifest.*')],
        ['Laporan',           route('admin.laporan.index'),     request()->routeIs('admin.laporan.*')],
    ];
@endphp

<div class="relative z-10 min-h-screen flex flex-col">

           <!-- TOP ADMIN NAVBAR -->
    <header class="sticky top-0 z-40 no-print navbar-glass">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">

            <!-- Baris 1 kiri: logo -->
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 group shrink-0">
                <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-maroon to-vred text-cream font-display font-bold text-xl flex items-center justify-center shadow-md group-hover:scale-105 transition">L</span>
                <span class="leading-none">
                    <span class="font-display font-bold text-xl text-maroon block">LintasGo</span>
                    <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-ink/55">Operasional Admin</span>
                </span>
            </a>

            <!-- Baris 1 kanan: Web Publik, nama admin, Keluar (dikecilkan) -->
            <div class="flex items-center gap-1.5 shrink-0 text-xs">
                <a href="{{ route('home') }}" class="nav-pill !bg-white/80 !px-3 !py-1.5">Web Publik</a>
                <span class="hidden sm:inline-flex items-center gap-1.5 nav-pill !bg-white/80 !px-3 !py-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-maroon"></span>
                    <span class="max-w-[8rem] truncate">{{ auth()->user()->name ?? 'Administrator' }}</span>
                </span>
                <form method="POST" action="{{ route('admin.logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="nav-pill !text-vred hover:!bg-red-50 !px-3 !py-1.5 cursor-pointer">Keluar</button>
                </form>
            </div>

            <!-- Baris 2: menu admin (di tengah) -->
            <nav class="w-full flex items-center justify-start md:justify-center gap-1 overflow-x-auto text-[13px] font-semibold" aria-label="Navigasi admin">
                @foreach ($adminLinks as [$label, $url, $active])
                    <a href="{{ $url }}" class="nav-pill {{ $active ? 'is-active' : '' }} shrink-0">{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </header>

    <!-- MAIN ADMIN WORKSPACE -->
    <div class="flex-1 w-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6 flex flex-col gap-5 min-w-0">
        <div class="no-print">
            <h1 class="font-display text-2xl sm:text-3xl text-black tracking-tight">
                @yield('page-title', 'Buku Pencatatan Hardcover Operasional')
            </h1>
            <p class="text-xs sm:text-sm text-black/70 mt-0.5">
                @yield('page-subtitle', 'Pantau manifest penumpang, verifikasi struk pembayaran, dan kelola jadwal armada LintasGo.')
            </p>
        </div>

        @if (session('success'))
            <div class="soft-card rounded-2xl px-4 py-3 border border-emerald-300 bg-emerald-50/95 text-emerald-900 text-xs font-semibold">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="soft-card rounded-2xl px-4 py-3 border border-vred/40 bg-red-50/95 text-vred text-xs font-semibold">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="soft-card rounded-2xl px-4 py-3 border border-vred/40 bg-red-50/95 text-vred text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <main class="flex-1 flex flex-col gap-5">
            @yield('admin-content')
        </main>
    </div>
</div>
@endsection