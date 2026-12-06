    @php
        $u = auth()->user();
        $isPassenger = $u && $u->isPassenger();
        $isAdmin = $u && $u->isAdmin();
    $links = [
        ['Beranda', route('home'), request()->routeIs('home'), false],
        ['Jadwal & Tarif', $isPassenger ? route('jadwal.index') : route('home').'#jadwal', request()->routeIs('jadwal.*', 'passenger.schedules.*', 'passenger.dashboard'), false],
        ];
        if ($isAdmin) {
            $links[] = ['Panel Admin', route('admin.dashboard'), false, false];
        } else {
            $links[] = ['Pesanan Saya', $isPassenger ? route('pemesanan.index') : '#', request()->routeIs('pemesanan.*', 'passenger.bookings.*', 'passenger.payments.*'), ! $isPassenger];
            $links[] = ['E-Tiket', $isPassenger ? route('tiket.index') : '#', request()->routeIs('tiket.*', 'passenger.tickets.*'), ! $isPassenger];
        }
    @endphp
    <header class="sticky top-0 z-40 no-print navbar-glass">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2.5 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 group shrink-0">
                <span class="w-10 h-10 rounded-xl bg-gradient-to-br from-maroon to-vred text-cream font-display font-bold text-xl flex items-center justify-center shadow-md group-hover:scale-105 transition">L</span>
                <span class="leading-none">
                    <span class="font-display font-bold text-xl text-maroon block">LintasGo</span>
                    <span class="text-[10px] font-semibold uppercase tracking-[0.18em] text-ink/55">Travel Jawa Timur</span>
                </span>
            </a>

            <nav class="order-3 md:order-none w-full md:w-auto flex items-center gap-1 overflow-x-auto text-[13px] font-semibold" aria-label="Navigasi utama">
                @foreach ($links as [$label, $url, $active, $locked])
                    <a href="{{ $url }}" @if ($locked) onclick="event.preventDefault(); openLoginModal();" @endif
                    class="nav-pill {{ $active ? 'is-active' : '' }} shrink-0">
                        {{ $label }}
                        @if ($locked)<span class="inline-block w-1.5 h-1.5 rounded-full bg-gold ml-1 align-middle" title="Wajib login"></span>@endif
                    </a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2 shrink-0">
                <button type="button" onclick="toggleAudio()" class="nav-pill !px-3 cursor-pointer" title="Musik latar" aria-label="Musik latar">
                    <span class="flex items-end gap-0.5 h-3.5" aria-hidden="true"><span class="w-0.5 h-2 bg-maroon rounded-full"></span><span class="w-0.5 h-3.5 bg-vred rounded-full"></span><span class="w-0.5 h-2.5 bg-gold rounded-full"></span></span>
                    <span id="audio-status-text" class="sr-only">Musik OFF</span>
                </button>
                @auth
                    <a href="{{ $isAdmin ? route('admin.dashboard') : route('profil.show') }}" class="hidden sm:inline-flex items-center gap-2 nav-pill !bg-white/80 {{ request()->routeIs('profil.*') ? 'is-active' : '' }}">
                        <span class="w-2 h-2 rounded-full bg-maroon"></span><span class="max-w-[9rem] truncate">{{ $u->name }}</span>
                    </a>
                    <form method="POST" action="{{ $isAdmin ? route('admin.logout') : route('logout') }}" class="inline">
                        @csrf
                        <button type="submit" class="nav-pill !text-vred hover:!bg-red-50 cursor-pointer">Keluar</button>
                    </form>
                @else
                    <button type="button" onclick="openLoginModal()" class="nav-pill !bg-white/80 cursor-pointer">Masuk</button>
                    <a href="{{ route('register') }}" class="nav-pill !bg-maroon !text-cream hover:!bg-vred">Daftar</a>
                @endauth
            </div>
        </div>
    </header>