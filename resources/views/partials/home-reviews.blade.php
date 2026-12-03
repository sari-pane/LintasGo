{{-- ULASAN PENUMPANG (tampil langsung di beranda, tanpa pindah halaman) --}}
@php
    $homeReviews = [
        ['name' => 'Budi Santoso',   'route' => 'Jember → Surabaya', 'date' => '14 Nov 2026', 'text' => 'Perjalanan sangat mulus dan tepat waktu. Kursi reclining empuk sekali dan AC sejuk pas. Sangat cocok untuk perjalanan istirahat.'],
        ['name' => 'Siti Rahmawati', 'route' => 'Jember → Malang',   'date' => '10 Nov 2026', 'text' => 'Colokan USB berfungsi cepat dan armada bersih tanpa bau rokok. Pengemudi sangat berhati-hati. Sangat saya rekomendasikan!'],
        ['name' => 'Hendra Wijaya',  'route' => 'Surabaya → Jember', 'date' => '05 Nov 2026', 'text' => 'Sopir berkendara tenang dan tertib lalu lintas. Bagasi aman terlindungi. Petugas di terminal juga ramah saat scan tiket.'],
        ['name' => 'Dian Permata',   'route' => 'Jember → Banyuwangi','date' => '01 Nov 2026', 'text' => 'E-Tiket via kode QR sangat praktis, tinggal scan saat boarding tanpa perlu antre tukar kertas fisik lagi.'],
        ['name' => 'Rizky Pratama',  'route' => 'Malang → Jember',   'date' => '28 Okt 2026', 'text' => 'Pelayanan istimewa, armada wangi dan kabin senyap. Selalu jadi pilihan andalan saat dinas luar kota.'],
        ['name' => 'Maya Lestari',   'route' => 'Jember → Surabaya', 'date' => '22 Okt 2026', 'text' => 'Perjalanan 4 jam tidak terasa lelah berkat legroom yang luas dan musik instrumental yang menenangkan.'],
    ];
@endphp

<section id="ulasan" class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-2 pb-6">
    <div class="rounded-3xl bg-white p-6 sm:p-8 border border-gold/35">
        <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-maroon">Katalog &amp; Ulasan Armada</span>
                <h2 class="font-display text-2xl sm:text-3xl text-ink mt-0.5">Ulasan Penumpang LintasGo</h2>
                <p class="text-xs text-ink/70 mt-1">Lihat fasilitas armada dan baca pengalaman penumpang lain sebelum memesan.</p>
            </div>
            <span class="px-3.5 py-1.5 rounded-full bg-maroon text-cream text-xs font-bold">★ 4.9 / 5.0</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($homeReviews as $review)
                <article class="p-4 rounded-2xl bg-cream/60 border border-gold/25 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-bold text-sm text-ink">{{ $review['name'] }}</div>
                        <div class="text-amber-500 text-xs">★★★★★</div>
                    </div>
                    <div class="text-[11px] text-dusk font-medium">{{ $review['route'] }} • {{ $review['date'] }}</div>
                    <p class="text-xs text-ink/80 italic leading-relaxed">"{{ $review['text'] }}"</p>
                </article>
            @endforeach
        </div>
    </div>
</section>