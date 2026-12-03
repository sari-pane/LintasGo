@extends('layouts.app')

@section('title', 'LintasGo — Reservasi Travel Antar Kota Jawa Timur')

@section('content')
<div class="relative z-10 min-h-screen flex flex-col">

    <!-- TOP NAVIGATION -->
       @include('partials.navbar')

    <!-- HERO SECTION -->
   <section id="jadwal" class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-6 space-y-6">
        <div class="rounded-3xl bg-maroon text-cream p-7 sm:p-10 lg:p-12 shadow-lg border border-gold/30 relative overflow-hidden">
            <div class="max-w-2xl space-y-4">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-cream/15 border border-cream/25 text-[11px] font-semibold uppercase tracking-wider text-cream">
                    Travel Antar Kota Jawa Timur
                </span>
                <h1 class="font-display text-3xl sm:text-5xl leading-tight">
                    Pilih kursimu sendiri, berangkat tepat waktu tanpa antre.
                </h1>
                <p class="text-sm sm:text-base text-cream/90 leading-relaxed max-w-xl">
                    Periksa rute aktif, pantau ketersediaan kursi, lalu pesan dan dapatkan E-Tiket QR resmi LintasGo.
                </p>
                <div class="pt-2 flex flex-wrap items-center gap-3 text-xs">
                    @auth
                        <a href="{{ route('jadwal.index') }}" class="px-5 py-2.5 rounded-xl bg-cream text-maroon font-bold hover:bg-white transition">
                            Cari & Pesan Jadwal →
                        </a>
                    @else
                        <button type="button" onclick="openLoginModal()" class="px-5 py-2.5 rounded-xl bg-cream text-maroon font-bold hover:bg-white transition cursor-pointer">
                            Masuk / Daftar Penumpang
                        </button>
                        <a href="{{ route('auth.google') }}" class="px-5 py-2.5 rounded-xl bg-white/15 border border-cream/30 text-cream font-semibold hover:bg-white/25 transition">
                            Masuk dengan Google
                        </a>
                    @endauth
                </div>
            </div>
        </div>

        <!-- RINGKASAN JADWAL (maks. 2 card) -->
        <div id="jadwal-tersedia" class="flex flex-wrap items-end justify-between gap-3 pt-2">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-maroon">Jadwal Keberangkatan Terdekat</span>
                <h2 class="font-display text-2xl sm:text-3xl text-ink mt-0.5">Jadwal & Ketersediaan Kursi</h2>
            </div>
            <a href="{{ route('jadwal.index') }}" class="px-4 py-2 rounded-xl bg-white hover:bg-mist border border-gold/40 text-xs font-semibold text-maroon transition">
                Lihat semua →
            </a>
        </div>

        <div id="public-schedules-list" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse ($tripsData as $trip)
                <article class="rounded-2xl bg-white p-5 border border-gold/35 shadow-xs hover:border-maroon/50 transition flex flex-col justify-between gap-4">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="px-2.5 py-1 rounded-full bg-mist/70 text-ink font-semibold border border-dusk/30">
                                {{ $trip['brand'] }} • {{ $trip['plate'] }}
                            </span>
                            <span class="font-semibold {{ $trip['available_seats'] > 0 ? 'text-maroon' : 'text-ink/50' }}">
                                {{ $trip['available_seats'] > 0 ? 'Sisa ' . $trip['available_seats'] . ' dari ' . $trip['total_seats'] . ' kursi' : 'Kursi Penuh' }}
                            </span>
                        </div>

                        <div>
                            <p class="font-display text-2xl text-ink">{{ $trip['origin'] }} → {{ $trip['destination'] }}</p>
                            <p class="text-xs text-ink/70 mt-0.5">{{ $trip['date_label'] }} • {{ $trip['dep'] }} – {{ $trip['arr'] }} WIB ({{ $trip['duration'] }})</p>
                        </div>

                        <p class="text-xs text-ink/70">{{ $trip['facility'] }}</p>
                    </div>

                    <div class="pt-3 border-t border-cream flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <span class="text-[11px] text-ink/60 block">Tarif per kursi</span>
                            <strong class="font-display text-xl text-maroon">Rp {{ number_format($trip['price'], 0, ',', '.') }}</strong>
                        </div>
                        <div class="flex items-center gap-2">
                            @auth
                                @if (auth()->user()->isPassenger())
                                    <a href="{{ $trip['book_url'] }}" class="px-4 py-2 rounded-xl bg-maroon hover:bg-vred text-cream text-xs font-semibold transition">
                                        Pilih Kursi →
                                    </a>
                                @endif
                            @else
                                <button type="button" onclick="openLoginModal()" class="px-4 py-2 rounded-xl bg-maroon hover:bg-vred text-cream text-xs font-semibold transition cursor-pointer">
                                    Pesan Tiket
                                </button>
                            @endauth
                        </div>
                    </div>
                </article>
            @empty
                <div class="md:col-span-2 rounded-2xl bg-white p-8 border border-gold/30 text-center space-y-2">
                    <p class="font-display text-xl text-ink">Belum Ada Jadwal Keberangkatan Aktif</p>
                    <p class="text-xs text-ink/70">Admin belum menerbitkan jadwal keberangkatan mendatang. Silakan periksa kembali nanti.</p>
                </div>
            @endforelse
        </div>

        @if ($tripsData->isNotEmpty())
        @endif
    </section>

    <!-- RUTE UMUM -->
    <section id="rute-umum" class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-0 pb-6">
        <div class="mb-4">
            <span class="text-xs font-bold uppercase tracking-wider text-maroon">Informasi Layanan</span>
            <h2 class="font-display text-2xl sm:text-3xl text-ink mt-0.5">Rute Populer LintasGo</h2>
        </div>

        @if ($publicRoutes->isEmpty())
            <div class="rounded-2xl bg-white p-6 border border-gold/30 text-center text-xs text-ink/70">
                Belum ada rute aktif terdaftar dalam sistem.
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach ($publicRoutes as $route)
                    <div class="rounded-2xl bg-white p-5 border border-gold/30 shadow-xs flex flex-col justify-between gap-3">
                        <div>
                            <h3 class="font-display text-lg text-ink">{{ $route->origin }} → {{ $route->destination }}</h3>
                            <p class="text-xs text-ink/70 mt-1">{{ $route->description ?: 'Layanan shuttle antar kota nyaman & ber-AC.' }}</p>
                        </div>
                        <div class="pt-3 border-t border-cream flex items-center justify-between text-xs">
                            <span class="text-ink/60">{{ $route->estimated_duration }}</span>
                            @if ($route->schedules_min_price)
                                <strong class="text-maroon">Mulai Rp {{ number_format($route->schedules_min_price, 0, ',', '.') }}</strong>
                            @else
                                <span class="text-ink/50">Jadwal menyusul</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <!-- ULASAN ARMADA -->
    @include('partials.home-reviews')

    <!-- CARA PEMESANAN -->
    <section class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 pb-12">
        <div class="rounded-3xl bg-white p-6 sm:p-8 border border-gold/35">
            <h2 class="font-display text-2xl text-ink mb-5">Alur Pemesanan Resmi</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <div class="p-4 rounded-2xl bg-cream/60 border border-gold/25 space-y-1.5">
                    <span class="inline-flex w-7 h-7 rounded-lg bg-maroon text-cream font-bold items-center justify-center">1</span>
                    <h3 class="font-bold text-ink text-sm">Cari Jadwal</h3>
                    <p class="text-ink/70 leading-relaxed">Pilih kota asal, tujuan, dan tanggal keberangkatan sesuai kebutuhan Anda.</p>
                </div>
                <div class="p-4 rounded-2xl bg-cream/60 border border-gold/25 space-y-1.5">
                    <span class="inline-flex w-7 h-7 rounded-lg bg-maroon text-cream font-bold items-center justify-center">2</span>
                    <h3 class="font-bold text-ink text-sm">Pilih Kursi</h3>
                    <p class="text-ink/70 leading-relaxed">Masuk dengan akun atau Google, lalu pilih hingga 3 kursi pada kabin interaktif.</p>
                </div>
                <div class="p-4 rounded-2xl bg-cream/60 border border-gold/25 space-y-1.5">
                    <span class="inline-flex w-7 h-7 rounded-lg bg-maroon text-cream font-bold items-center justify-center">3</span>
                    <h3 class="font-bold text-ink text-sm">Unggah Bukti Bayar</h3>
                    <p class="text-ink/70 leading-relaxed">Transfer via QRIS atau rekening resmi sebelum batas waktu 60 menit berakhir.</p>
                </div>
                <div class="p-4 rounded-2xl bg-cream/60 border border-gold/25 space-y-1.5">
                    <span class="inline-flex w-7 h-7 rounded-lg bg-maroon text-cream font-bold items-center justify-center">4</span>
                    <h3 class="font-bold text-ink text-sm">E-Tiket & Check-In QR</h3>
                    <p class="text-ink/70 leading-relaxed">Setelah verifikasi admin, E-Tiket QR terbit untuk dipindai saat keberangkatan.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer class="mt-auto border-t border-gold/30 bg-white/80 py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-ink/70">
            <p>&copy; {{ date('Y') }} LintasGo — Sistem Informasi Pemesanan & Operasional Travel Antar Kota.</p>
            <div class="flex items-center gap-4 font-semibold">
                <a href="{{ route('login') }}" class="hover:text-maroon">Login Penumpang</a>
                <a href="{{ route('register') }}" class="hover:text-maroon">Daftar Akun</a>
                <a href="{{ route('admin.login') }}" class="hover:text-maroon">Portal Admin</a>
            </div>
        </div>
    </footer>
</div>
@endsection