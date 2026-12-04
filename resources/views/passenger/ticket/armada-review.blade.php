<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F9F4E4]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Panduan & Review Fasilitas Armada - LintasGo</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    @include('partials.payment-ticket-theme')
    <style>
        /* Desain Buku Terbuka Retro Vintage */
        .vintage-book-container {
            background-color: #F9F4E4;
            border: 2px solid #C78F76;
            outline: 1px dashed #C78F76;
            outline-offset: -8px;
            box-shadow: 0 20px 45px rgba(50, 27, 30, 0.2), inset 0 0 80px rgba(199, 143, 118, 0.15);
        }
        .book-spine-shadow {
            background: linear-gradient(90deg, rgba(50, 27, 30, 0.08) 0%, rgba(50, 27, 30, 0.22) 50%, rgba(50, 27, 30, 0.08) 100%);
        }
        .font-vintage-serif {
            font-family: 'Georgia', 'Cambria', serif;
        }
    </style>
</head>
<body class="min-h-full font-sans antialiased text-[#321B1E] bg-[#F9F4E4] flex flex-col justify-between">

    {{-- Navigasi Atas Retro --}}
    <header class="no-print bg-[#F9F4E4] border-b border-[#C78F76]/40 sticky top-0 z-30 shadow-xs">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <a href="{{ url('/') }}" class="flex items-center space-x-2">
                    <div class="w-9 h-9 rounded-lg bg-[#7A1B2D] flex items-center justify-center text-[#F9F4E4] font-bold text-lg shadow-sm border border-[#C78F76]">
                        L
                    </div>
                    <span class="text-xl font-black tracking-tight text-[#7A1B2D] font-vintage-serif">Lintas<span class="text-[#A3243C]">Go</span></span>
                </a>
                <span class="text-[#C78F76]">/</span>
                <span class="text-xs font-bold uppercase tracking-wider text-[#7A1B2D]">Katalog & Ulasan Armada</span>
            </div>
            <div class="flex items-center space-x-3">
                <button type="button" onclick="window.history.back()"
                        class="text-xs font-bold text-[#7A1B2D] hover:text-[#A3243C] transition px-3 py-1.5 rounded-lg border border-[#C78F76]/60 hover:bg-[#D4E4EC]/30">
                    &larr; Kembali
                </button>
            </div>
        </div>
    </header>

    <main class="retro-container py-10 w-full flex-1 flex items-center justify-center">

        {{-- Buku Menu Terbuka Dua Halaman --}}
        <div class="w-full max-w-5xl vintage-book-container rounded-3xl p-6 sm:p-10 relative overflow-hidden">

            {{-- Bayangan Tulang Buku Tengah (Spine) --}}
            <div class="hidden md:block absolute top-0 bottom-0 left-1/2 -translate-x-1/2 w-8 book-spine-shadow pointer-events-none z-10"></div>

            {{-- Header Buku Menu --}}
            <div class="text-center pb-8 border-b-2 border-dashed border-[#C78F76]/50 mb-8">
                <span class="text-xs font-extrabold uppercase tracking-widest text-[#7A1B2D] bg-[#D4E4EC] px-3 py-1 rounded-full border border-[#86A5BD]">
                    EDISI TRANSPORTASI DARAT VINTAGE
                </span>
                <h1 class="text-3xl sm:text-4xl font-black text-[#7A1B2D] font-vintage-serif mt-2 tracking-tight">
                    Buku Panduan & Review Armada
                </h1>
                <p class="text-xs sm:text-sm text-[#321B1E]/80 mt-1 max-w-xl mx-auto font-medium">
                    Standar kenyamanan perjalanan antar kota dengan armada kelas Royal Executive & Comfort Shuttle LintasGo.
                </p>
            </div>

            {{-- Dua Halaman Terbuka --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8 md:gap-14 relative">

                {{-- Halaman Kiri: Profil & Fasilitas Armada --}}
                <div class="space-y-6 md:pr-4">
                    <div class="border-b border-[#C78F76]/40 pb-3 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#86A5BD]">Halaman Kiri</span>
                            <h2 class="text-xl font-black text-[#7A1B2D] font-vintage-serif">Profil & Spesifikasi Armada</h2>
                        </div>
                        <span class="px-2.5 py-1 rounded-md text-xs font-bold bg-[#7A1B2D] text-[#F9F4E4]">
                            ★ 4.9 / 5.0
                        </span>
                    </div>

                    {{-- Ilustrasi Shuttle Darat Minimalis Retro --}}
                    <div class="rounded-2xl border border-[#C78F76] bg-white p-5 shadow-xs text-center space-y-3">
                        <svg class="w-44 h-24 mx-auto text-[#7A1B2D]" viewBox="0 0 200 100" fill="none" stroke="currentColor" stroke-width="2.5">
                            <!-- Bodi Bus Retro -->
                            <rect x="20" y="25" width="160" height="50" rx="8" fill="#F9F4E4" stroke="#7A1B2D" stroke-width="3"/>
                            <!-- Kaca Depan & Jendela -->
                            <rect x="140" y="32" width="32" height="22" rx="3" fill="#86A5BD" stroke="#321B1E" stroke-width="2"/>
                            <rect x="100" y="32" width="30" height="20" rx="2" fill="#D4E4EC" stroke="#321B1E" stroke-width="1.5"/>
                            <rect x="65" y="32" width="28" height="20" rx="2" fill="#D4E4EC" stroke="#321B1E" stroke-width="1.5"/>
                            <rect x="30" y="32" width="28" height="20" rx="2" fill="#D4E4EC" stroke="#321B1E" stroke-width="1.5"/>
                            <!-- Strip Vintage -->
                            <line x1="20" y1="58" x2="180" y2="58" stroke="#C78F76" stroke-width="4"/>
                            <!-- Roda -->
                            <circle cx="55" cy="75" r="14" fill="#321B1E" stroke="#7A1B2D" stroke-width="3"/>
                            <circle cx="55" cy="75" r="5" fill="#F9F4E4"/>
                            <circle cx="145" cy="75" r="14" fill="#321B1E" stroke="#7A1B2D" stroke-width="3"/>
                            <circle cx="145" cy="75" r="5" fill="#F9F4E4"/>
                        </svg>
                        <div>
                            <div class="font-bold text-base text-[#7A1B2D] font-vintage-serif">Royal Executive Shuttle</div>
                            <div class="text-xs text-[#321B1E]/70 font-mono">Kapasitas: 18 - 24 Kursi Ergonomis</div>
                        </div>
                    </div>

                    {{-- Daftar Fasilitas Unggulan --}}
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#7A1B2D] mb-3">Fasilitas Onboard Resmi</h3>
                        <div class="grid grid-cols-2 gap-2.5 text-xs">
                            <div class="p-2.5 rounded-xl border border-[#C78F76]/60 bg-white/70 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-[#D4E4EC] text-[#7A1B2D] flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                                <span class="font-semibold text-[#321B1E]">Full AC Thermoking</span>
                            </div>
                            <div class="p-2.5 rounded-xl border border-[#C78F76]/60 bg-white/70 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-[#D4E4EC] text-[#7A1B2D] flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                                <span class="font-semibold text-[#321B1E]">Reclining Seat 120°</span>
                            </div>
                            <div class="p-2.5 rounded-xl border border-[#C78F76]/60 bg-white/70 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-[#D4E4EC] text-[#7A1B2D] flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                                <span class="font-semibold text-[#321B1E]">USB Charger di Kursi</span>
                            </div>
                            <div class="p-2.5 rounded-xl border border-[#C78F76]/60 bg-white/70 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-[#D4E4EC] text-[#7A1B2D] flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                                <span class="font-semibold text-[#321B1E]">Bagasi Luas 20 Kg</span>
                            </div>
                            <div class="p-2.5 rounded-xl border border-[#C78F76]/60 bg-white/70 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-[#D4E4EC] text-[#7A1B2D] flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                                <span class="font-semibold text-[#321B1E]">Air Mineral & Snack</span>
                            </div>
                            <div class="p-2.5 rounded-xl border border-[#C78F76]/60 bg-white/70 flex items-center gap-2">
                                <span class="w-6 h-6 rounded-lg bg-[#D4E4EC] text-[#7A1B2D] flex items-center justify-center font-bold text-xs shrink-0">✓</span>
                                <span class="font-semibold text-[#321B1E]">Audio Vintage Tenang</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Halaman Kanan: Ulasan Penumpang (Interaktif Ganti Halaman) --}}
                <div class="space-y-6 md:pl-4">
                    <div class="border-b border-[#C78F76]/40 pb-3 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-[#86A5BD]">Halaman Kanan</span>
                            <h2 class="text-xl font-black text-[#7A1B2D] font-vintage-serif">Ulasan Penumpang Nyata</h2>
                        </div>
                        <span id="page-indicator" class="text-xs font-mono font-bold text-[#7A1B2D] bg-[#D4E4EC] px-2.5 py-1 rounded">
                            Hal 1 / 3
                        </span>
                    </div>

                    {{-- Kontainer Ulasan Berhalaman --}}
                    <div id="reviews-container" class="space-y-4 min-h-[310px]">
                        {{-- Halaman 1 --}}
                        <div id="review-page-1" class="review-page space-y-3">
                            <div class="p-4 rounded-xl border border-[#C78F76] bg-white shadow-xs space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <div class="font-bold text-sm text-[#7A1B2D]">Budi Santoso</div>
                                    <div class="text-amber-500 text-xs">★★★★★</div>
                                </div>
                                <div class="text-[11px] text-[#86A5BD] font-medium">Jakarta &rarr; Bandung &bull; 14 Nov 2026</div>
                                <p class="text-xs text-[#321B1E]/90 italic leading-relaxed">
                                    "Perjalanan sangat mulus dan tepat waktu. Kursi reclining empuk sekali dan AC sejuk pas. Sangat cocok untuk perjalanan istirahat."
                                </p>
                            </div>

                            <div class="p-4 rounded-xl border border-[#C78F76] bg-white shadow-xs space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <div class="font-bold text-sm text-[#7A1B2D]">Siti Rahmawati</div>
                                    <div class="text-amber-500 text-xs">★★★★★</div>
                                </div>
                                <div class="text-[11px] text-[#86A5BD] font-medium">Surabaya &rarr; Malang &bull; 10 Nov 2026</div>
                                <p class="text-xs text-[#321B1E]/90 italic leading-relaxed">
                                    "Colokan USB berfungsi cepat dan armada bersih tanpa bau rokok. Pengemudi sangat berhati-hati. Sangat saya rekomendasikan!"
                                </p>
                            </div>
                        </div>

                        {{-- Halaman 2 --}}
                        <div id="review-page-2" class="review-page space-y-3 hidden">
                            <div class="p-4 rounded-xl border border-[#C78F76] bg-white shadow-xs space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <div class="font-bold text-sm text-[#7A1B2D]">Hendra Wijaya</div>
                                    <div class="text-amber-500 text-xs">★★★★★</div>
                                </div>
                                <div class="text-[11px] text-[#86A5BD] font-medium">Semarang &rarr; Solo &bull; 05 Nov 2026</div>
                                <p class="text-xs text-[#321B1E]/90 italic leading-relaxed">
                                    "Sopir berkendara tenang dan tertib lalu lintas. Bagasi aman terlindungi. Petugas di terminal juga ramah saat scan tiket."
                                </p>
                            </div>

                            <div class="p-4 rounded-xl border border-[#C78F76] bg-white shadow-xs space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <div class="font-bold text-sm text-[#7A1B2D]">Dian Permata</div>
                                    <div class="text-amber-500 text-xs">★★★★★</div>
                                </div>
                                <div class="text-[11px] text-[#86A5BD] font-medium">Yogyakarta &rarr; Purwokerto &bull; 01 Nov 2026</div>
                                <p class="text-xs text-[#321B1E]/90 italic leading-relaxed">
                                    "E-Ticket via kode QR sangat praktis, tinggal scan saat boarding tanpa perlu antre tukar kertas fisik lagi."
                                </p>
                            </div>
                        </div>

                        {{-- Halaman 3 --}}
                        <div id="review-page-3" class="review-page space-y-3 hidden">
                            <div class="p-4 rounded-xl border border-[#C78F76] bg-white shadow-xs space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <div class="font-bold text-sm text-[#7A1B2D]">Rizky Pratama</div>
                                    <div class="text-amber-500 text-xs">★★★★★</div>
                                </div>
                                <div class="text-[11px] text-[#86A5BD] font-medium">Bandung &rarr; Cirebon &bull; 28 Okt 2026</div>
                                <p class="text-xs text-[#321B1E]/90 italic leading-relaxed">
                                    "Pelayanan istimewa, armada wangi dan kabin senyap. Selalu jadi pilihan andalan saat dinas luar kota."
                                </p>
                            </div>

                            <div class="p-4 rounded-xl border border-[#C78F76] bg-white shadow-xs space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <div class="font-bold text-sm text-[#7A1B2D]">Maya Lestari</div>
                                    <div class="text-amber-500 text-xs">★★★★★</div>
                                </div>
                                <div class="text-[11px] text-[#86A5BD] font-medium">Malang &rarr; Jogja &bull; 22 Okt 2026</div>
                                <p class="text-xs text-[#321B1E]/90 italic leading-relaxed">
                                    "Perjalanan 6 jam tidak terasa lelah berkat legroom yang luas dan musik instrumental di bus yang menenangkan."
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Kontrol Navigasi Buku Menu --}}
                    <div class="pt-4 border-t border-[#C78F76]/40 flex items-center justify-between">
                        <button type="button" id="btn-prev" onclick="changeReviewPage(-1)" disabled
                                class="px-3.5 py-1.5 rounded-lg border border-[#C78F76] text-xs font-bold text-[#7A1B2D] disabled:opacity-40 disabled:cursor-not-allowed hover:bg-[#D4E4EC]/40 transition">
                            &larr; Halaman Sebelumnya
                        </button>
                        <button type="button" id="btn-next" onclick="changeReviewPage(1)"
                                class="px-3.5 py-1.5 rounded-lg bg-[#7A1B2D] text-white text-xs font-bold hover:bg-[#A3243C] transition">
                            Halaman Berikutnya &rarr;
                        </button>
                    </div>
                </div>

            </div>

            {{-- Footer Buku Menu --}}
            <div class="mt-8 pt-4 border-t border-[#C78F76]/40 flex flex-col sm:flex-row items-center justify-between text-xs text-[#321B1E]/60 gap-3">
                <div>
                    PT Lintas Angkutan Nusantara &bull; Standar Pelayanan Transportasi Darat Nasional
                </div>
                <div>
                    <button type="button" onclick="window.print()" class="text-[#7A1B2D] font-bold hover:underline">
                        Cetak Brosur Armada (PDF)
                    </button>
                </div>
            </div>

        </div>

    </main>

    {{-- Script Interaksi Ganti Halaman Buku Menu --}}
    <script>
        let currentReviewPage = 1;
        const totalReviewPages = 3;

        function changeReviewPage(direction) {
            const newPage = currentReviewPage + direction;
            if (newPage < 1 || newPage > totalReviewPages) return;

            document.getElementById('review-page-' + currentReviewPage).classList.add('hidden');
            document.getElementById('review-page-' + newPage).classList.remove('hidden');

            currentReviewPage = newPage;
            document.getElementById('page-indicator').innerText = 'Hal ' + currentReviewPage + ' / ' + totalReviewPages;

            document.getElementById('btn-prev').disabled = (currentReviewPage === 1);
            document.getElementById('btn-next').disabled = (currentReviewPage === totalReviewPages);
        }
    </script>
</body>
</html>
