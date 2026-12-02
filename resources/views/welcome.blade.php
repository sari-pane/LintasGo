@extends('layouts.app')

@section('title', 'LintasGo — Reservasi Travel Antar Kota Jawa Timur')

@section('content')
<div class="relative z-10 min-h-screen flex flex-col">

    <!-- TOP NAVIGATION -->
    <header class="sticky top-0 z-40 bg-cream/95 border-b border-gold/30 backdrop-blur-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 group shrink-0">
                <span class="w-10 h-10 rounded-xl bg-maroon text-cream font-display text-xl flex items-center justify-center shadow-sm group-hover:bg-vred transition">L</span>
                <div>
                    <span class="font-display text-xl text-maroon leading-none block">LintasGo</span>
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-ink/60">Travel Jawa Timur</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-6 text-xs font-semibold text-ink">
                <a href="#cari-jadwal" class="hover:text-maroon transition">Cari Jadwal</a>
                <a href="#rute-umum" class="hover:text-maroon transition">Rute & Tarif</a>
                <a href="#jadwal-tersedia" class="hover:text-maroon transition">Jadwal & Kursi 3D</a>
                @auth
                    @if (auth()->user()->isPassenger())
                        <a href="{{ route('pemesanan.index') }}" class="hover:text-maroon transition">Pesanan Saya</a>
                        <a href="{{ route('tiket.index') }}" class="hover:text-maroon transition">E-Tiket</a>
                    @elseif (auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="text-maroon font-bold hover:underline">Panel Admin</a>
                    @endif
                @endauth
            </nav>

            <div class="flex items-center gap-2.5 shrink-0">
                @auth
                    @if (auth()->user()->isPassenger())
                        <a href="{{ route('profil.show') }}" class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-white border border-gold/35 text-xs font-semibold text-ink hover:border-maroon transition">
                            <span class="w-2 h-2 rounded-full bg-maroon"></span>
                            <span>{{ auth()->user()->name }}</span>
                        </a>
                        <a href="{{ route('jadwal.index') }}" class="px-4 py-2 rounded-full bg-maroon hover:bg-vred text-cream text-xs font-semibold shadow-sm transition">
                            Dashboard
                        </a>
                    @else
                        <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-full bg-maroon hover:bg-vred text-cream text-xs font-semibold shadow-sm transition">
                            Portal Admin
                        </a>
                    @endif
                    <form method="POST" action="{{ auth()->user()->isAdmin() ? route('admin.logout') : route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="px-3.5 py-2 rounded-full bg-white border border-gold/40 text-xs font-semibold text-vred hover:bg-red-50 transition cursor-pointer">
                            Keluar
                        </button>
                    </form>
                @else
                    <button type="button" onclick="openLoginModal()" class="px-4 py-2 rounded-full bg-white border border-gold/40 text-xs font-semibold text-ink hover:border-maroon transition cursor-pointer">
                        Masuk
                    </button>
                    <a href="{{ route('register') }}" class="px-4 py-2 rounded-full bg-maroon hover:bg-vred text-cream text-xs font-semibold shadow-sm transition">
                        Daftar
                    </a>
                @endauth
            </div>
        </div>

        <!-- Mobile Quick Nav -->
        <div class="md:hidden border-t border-gold/20 px-4 py-2 flex items-center gap-4 overflow-x-auto text-xs font-semibold text-ink">
            <a href="#cari-jadwal" class="shrink-0 hover:text-maroon">Cari Jadwal</a>
            <a href="#rute-umum" class="shrink-0 hover:text-maroon">Rute</a>
            <a href="#jadwal-tersedia" class="shrink-0 hover:text-maroon">Jadwal & 3D</a>
            @auth
                @if (auth()->user()->isPassenger())
                    <a href="{{ route('pemesanan.index') }}" class="shrink-0 hover:text-maroon">Pesanan Saya</a>
                    <a href="{{ route('tiket.index') }}" class="shrink-0 hover:text-maroon">E-Tiket</a>
                    <a href="{{ route('profil.show') }}" class="shrink-0 hover:text-maroon">Profil</a>
                @endif
            @endauth
        </div>
    </header>

    <!-- HERO SECTION -->
    <section id="cari-jadwal" class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-8 pb-6">
        <div class="rounded-3xl bg-maroon text-cream p-7 sm:p-10 lg:p-12 shadow-lg border border-gold/30 relative overflow-hidden">
            <div class="max-w-2xl space-y-4">
                <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-cream/15 border border-cream/25 text-[11px] font-semibold uppercase tracking-wider text-cream">
                    Travel Antar Kota Jawa Timur
                </span>
                <h1 class="font-display text-3xl sm:text-5xl leading-tight">
                    Pilih kursimu sendiri, berangkat tepat waktu tanpa antre.
                </h1>
                <p class="text-sm sm:text-base text-cream/90 leading-relaxed max-w-xl">
                    Periksa rute aktif, pantau ketersediaan kursi secara langsung lewat pratinjau kabin 3D, lalu pesan dan dapatkan E-Tiket QR resmi LintasGo.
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

        <!-- SEARCH CARD -->
        <div class="mt-6 rounded-2xl bg-white p-5 sm:p-6 border border-gold/35 shadow-sm">
            <form id="public-search-form" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                <div>
                    <label for="filter-origin" class="block text-xs font-semibold text-ink mb-1.5">Kota Asal</label>
                    <select id="filter-origin" class="w-full px-3.5 py-2.5 rounded-xl bg-cream/50 border border-gold/40 text-sm text-ink focus:outline-none focus:border-maroon">
                        <option value="">Semua Kota Asal</option>
                        @foreach ($origins as $origin)
                            <option value="{{ $origin }}">{{ $origin }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-destination" class="block text-xs font-semibold text-ink mb-1.5">Kota Tujuan</label>
                    <select id="filter-destination" class="w-full px-3.5 py-2.5 rounded-xl bg-cream/50 border border-gold/40 text-sm text-ink focus:outline-none focus:border-maroon">
                        <option value="">Semua Kota Tujuan</option>
                        @foreach ($destinations as $destination)
                            <option value="{{ $destination }}">{{ $destination }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-date" class="block text-xs font-semibold text-ink mb-1.5">Tanggal Keberangkatan</label>
                    <input type="date" id="filter-date" min="{{ now('Asia/Jakarta')->toDateString() }}" class="w-full px-3.5 py-2.5 rounded-xl bg-cream/50 border border-gold/40 text-sm text-ink focus:outline-none focus:border-maroon">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="flex-1 py-2.5 px-4 rounded-xl bg-maroon hover:bg-vred text-cream text-sm font-semibold transition cursor-pointer">
                        Cari Jadwal
                    </button>
                    <button type="button" id="btn-reset-filter" class="py-2.5 px-3.5 rounded-xl bg-cream hover:bg-mist border border-gold/40 text-xs font-semibold text-ink transition cursor-pointer">
                        Reset
                    </button>
                </div>
            </form>
        </div>
    </section>

    <!-- JADWAL TERSEDIA & PRATINJAU 3D -->
    <section id="jadwal-tersedia" class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-maroon">Jadwal Keberangkatan Aktif</span>
                <h2 class="font-display text-2xl sm:text-3xl text-ink mt-0.5">Jadwal & Ketersediaan Kursi</h2>
            </div>
            <span id="schedule-result-count" class="px-3.5 py-1.5 rounded-full bg-mist text-ink text-xs font-semibold border border-dusk/40">
                {{ $tripsData->count() }} jadwal tersedia
            </span>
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

                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="font-display text-2xl text-ink">{{ $trip['origin'] }} → {{ $trip['destination'] }}</p>
                                <p class="text-xs text-ink/70 mt-0.5">{{ $trip['date_label'] }} • {{ $trip['dep'] }} – {{ $trip['arr'] }} WIB ({{ $trip['duration'] }})</p>
                            </div>
                        </div>

                        <p class="text-xs text-ink/70">{{ $trip['facility'] }}</p>
                    </div>

                    <div class="pt-3 border-t border-cream flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <span class="text-[11px] text-ink/60 block">Tarif per kursi</span>
                            <strong class="font-display text-xl text-maroon">Rp {{ number_format($trip['price'], 0, ',', '.') }}</strong>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="openPublicCabinPreview({{ $trip['id'] }})" class="px-3.5 py-2 rounded-xl bg-cream hover:bg-mist border border-gold/40 text-xs font-semibold text-ink transition cursor-pointer">
                                Pratinjau 3D
                            </button>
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
    </section>

    <!-- RUTE UMUM -->
    <section id="rute-umum" class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="mb-4">
            <span class="text-xs font-bold uppercase tracking-wider text-dusk">Informasi Layanan</span>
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
                    <h3 class="font-bold text-ink text-sm">Pilih Kursi 3D</h3>
                    <p class="text-ink/70 leading-relaxed">Masuk dengan akun atau Google, lalu pilih hingga 3 kursi pada kabin 3D interaktif.</p>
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

    <!-- MODAL PRATINJAU KABIN 3D PUBLIK -->
    <div id="public-cabin-modal" class="hidden fixed inset-0 z-50 bg-ink/55 flex items-center justify-center p-4">
        <div class="bg-cream rounded-3xl border border-gold/50 max-w-3xl w-full p-5 sm:p-6 shadow-2xl space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-maroon">Pratinjau Kabin 3D Live</span>
                    <h3 id="preview-modal-title" class="font-display text-2xl text-ink">Kabinet Armada</h3>
                    <p id="preview-modal-subtitle" class="text-xs text-ink/70"></p>
                </div>
                <button type="button" onclick="closePublicCabinPreview()" class="w-9 h-9 rounded-full bg-white border border-gold/30 text-ink font-bold hover:bg-mist transition cursor-pointer">✕</button>
            </div>

            <div class="relative h-[320px] sm:h-[380px] rounded-2xl overflow-hidden bg-gradient-to-b from-mist/70 to-cream border border-gold/40">
                <div id="public-three-holder" class="w-full h-full"></div>
                <div class="absolute bottom-3 left-3 right-3 flex flex-wrap items-center justify-between gap-2 pointer-events-none">
                    <div class="bg-white/95 px-3.5 py-1.5 rounded-full border border-gold/30 flex items-center gap-3 text-[11px] font-semibold pointer-events-auto">
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#68967B] inline-block"></span> Tersedia</span>
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#9E968E] inline-block"></span> Terisi</span>
                    </div>
                    <span class="bg-white/95 px-3 py-1 rounded-full border border-gold/30 text-[11px] text-ink/75 pointer-events-auto">Seret untuk memutar kabin 3D</span>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <div id="preview-seat-badges" class="flex flex-wrap gap-1.5 text-[11px]"></div>
                @auth
                    <a id="preview-book-link" href="{{ route('jadwal.index') }}" class="px-5 py-2.5 rounded-xl bg-maroon hover:bg-vred text-cream text-xs font-semibold transition shrink-0">
                        Lanjut Pilih Kursi →
                    </a>
                @else
                    <button type="button" onclick="closePublicCabinPreview(); openLoginModal();" class="px-5 py-2.5 rounded-xl bg-maroon hover:bg-vred text-cream text-xs font-semibold transition cursor-pointer shrink-0">
                        Masuk untuk Memesan →
                    </button>
                @endauth
            </div>
        </div>
    </div>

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

@push('scripts')
    @include('partials.three-vehicle-script')
    <script>
        const ALL_TRIPS = @json($tripsData);
        const IS_LOGGED_IN = @json(auth()->check());
        const IS_PASSENGER = @json(auth()->check() && auth()->user()->isPassenger());
        let previewStage = null;

        document.addEventListener('DOMContentLoaded', () => {
            const searchForm = document.getElementById('public-search-form');
            const resetBtn = document.getElementById('btn-reset-filter');

            if (searchForm) {
                searchForm.addEventListener('submit', (e) => {
                    e.preventDefault();
                    applyPublicFilter();
                });
            }

            if (resetBtn) {
                resetBtn.addEventListener('click', () => {
                    document.getElementById('filter-origin').value = '';
                    document.getElementById('filter-destination').value = '';
                    document.getElementById('filter-date').value = '';
                    applyPublicFilter();
                });
            }
        });

        function applyPublicFilter() {
            const origin = document.getElementById('filter-origin').value;
            const destination = document.getElementById('filter-destination').value;
            const date = document.getElementById('filter-date').value;

            const filtered = ALL_TRIPS.filter(t => {
                if (origin && t.origin !== origin) return false;
                if (destination && t.destination !== destination) return false;
                if (date && t.date !== date) return false;
                return true;
            });

            renderFilteredTrips(filtered);
            const target = document.getElementById('jadwal-tersedia');
            if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        function escapePublicHtml(str) {
            return String(str || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
        }

        function renderFilteredTrips(trips) {
            const listEl = document.getElementById('public-schedules-list');
            const countEl = document.getElementById('schedule-result-count');
            if (!listEl || !countEl) return;

            countEl.textContent = `${trips.length} jadwal tersedia`;

            if (trips.length === 0) {
                listEl.innerHTML = `
                    <div class="md:col-span-2 rounded-2xl bg-white p-8 border border-gold/30 text-center space-y-2">
                        <p class="font-display text-xl text-ink">Tidak Ada Jadwal yang Cocok</p>
                        <p class="text-xs text-ink/70">Coba ubah kota asal, kota tujuan, atau reset filter tanggal.</p>
                    </div>
                `;
                return;
            }

            listEl.innerHTML = trips.map(trip => {
                const seatInfo = trip.available_seats > 0
                    ? `Sisa ${trip.available_seats} dari ${trip.total_seats} kursi`
                    : 'Kursi Penuh';

                const actionBtn = IS_PASSENGER
                    ? `<a href="${escapePublicHtml(trip.book_url)}" class="px-4 py-2 rounded-xl bg-maroon hover:bg-vred text-cream text-xs font-semibold transition">Pilih Kursi →</a>`
                    : (!IS_LOGGED_IN
                        ? `<button type="button" onclick="openLoginModal()" class="px-4 py-2 rounded-xl bg-maroon hover:bg-vred text-cream text-xs font-semibold transition cursor-pointer">Pesan Tiket</button>`
                        : '');

                return `
                    <article class="rounded-2xl bg-white p-5 border border-gold/35 shadow-xs hover:border-maroon/50 transition flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <span class="px-2.5 py-1 rounded-full bg-mist/70 text-ink font-semibold border border-dusk/30">
                                    ${escapePublicHtml(trip.brand)} • ${escapePublicHtml(trip.plate)}
                                </span>
                                <span class="font-semibold ${trip.available_seats > 0 ? 'text-maroon' : 'text-ink/50'}">${seatInfo}</span>
                            </div>
                            <div>
                                <p class="font-display text-2xl text-ink">${escapePublicHtml(trip.origin)} → ${escapePublicHtml(trip.destination)}</p>
                                <p class="text-xs text-ink/70 mt-0.5">${escapePublicHtml(trip.date_label)} • ${escapePublicHtml(trip.dep)} – ${escapePublicHtml(trip.arr)} WIB (${escapePublicHtml(trip.duration)})</p>
                            </div>
                            <p class="text-xs text-ink/70">${escapePublicHtml(trip.facility)}</p>
                        </div>
                        <div class="pt-3 border-t border-cream flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <span class="text-[11px] text-ink/60 block">Tarif per kursi</span>
                                <strong class="font-display text-xl text-maroon">Rp ${Number(trip.price).toLocaleString('id-ID')}</strong>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="openPublicCabinPreview(${trip.id})" class="px-3.5 py-2 rounded-xl bg-cream hover:bg-mist border border-gold/40 text-xs font-semibold text-ink transition cursor-pointer">
                                    Pratinjau 3D
                                </button>
                                ${actionBtn}
                            </div>
                        </div>
                    </article>
                `;
            }).join('');
        }

        function openPublicCabinPreview(scheduleId) {
            const trip = ALL_TRIPS.find(t => Number(t.id) === Number(scheduleId));
            if (!trip) return;

            document.getElementById('preview-modal-title').textContent = `${trip.origin} → ${trip.destination}`;
            document.getElementById('preview-modal-subtitle').textContent = `${trip.date_label} • ${trip.dep} WIB • ${trip.brand} (${trip.available_seats}/${trip.total_seats} kursi tersedia)`;

            const bookLink = document.getElementById('preview-book-link');
            if (bookLink) bookLink.href = trip.book_url;

            const badgesEl = document.getElementById('preview-seat-badges');
            badgesEl.innerHTML = (trip.seats || []).map(seat => `
                <span class="px-2 py-1 rounded-lg font-semibold ${seat.is_available ? 'bg-[#68967B]/15 text-ink border border-[#68967B]/40' : 'bg-ink/10 text-ink/40 line-through'}">
                    ${escapePublicHtml(seat.seat_number)}
                </span>
            `).join('');

            const modal = document.getElementById('public-cabin-modal');
            modal.classList.remove('hidden');

            requestAnimationFrame(() => {
                previewStage = initLintasGoThreeStage({
                    containerId: 'public-three-holder',
                    brandName: trip.brand,
                    seatsData: trip.seats,
                    interactiveSeats: false,
                    initialDoorOpen: true,
                    transparentRoof: true,
                    initialPreset: 'top'
                });
            });
        }

        function closePublicCabinPreview() {
            document.getElementById('public-cabin-modal').classList.add('hidden');
            const holder = document.getElementById('public-three-holder');
            if (holder) holder.innerHTML = '';
            previewStage = null;
        }
    </script>
@endpush
