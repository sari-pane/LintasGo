<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F9F4E4]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Ticket #{{ $ticket->ticket_code }} - LintasGo</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    @include('partials.payment-ticket-theme')
    <style>
        /* Efek 3D Tilt Kartu Boarding Pass */
        .tilt-card {
            transition: transform 0.3s cubic-bezier(0.25, 0.8, 0.25, 1), box-shadow 0.3s ease;
            transform-style: preserve-3d;
        }
        .tilt-card:hover {
            transform: perspective(1000px) rotateX(1.5deg) rotateY(-1.5deg) translateY(-4px);
            box-shadow: 0 25px 45px rgba(50, 27, 30, 0.18);
        }

        /* Sobekan Tiket Klasik (Ticket Notches & Perforation) */
        .ticket-cutout-left, .ticket-cutout-right {
            width: 24px;
            height: 24px;
            background-color: #F9F4E4;
            border-radius: 9999px;
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 20;
        }
        .ticket-cutout-left { left: -12px; border-right: 2px solid #C78F76; }
        .ticket-cutout-right { right: -12px; border-left: 2px solid #C78F76; }
        .ticket-perforation {
            border-left: 2px dashed #C78F76;
        }

        @media print {
            .tilt-card:hover {
                transform: none !important;
                box-shadow: none !important;
            }
            .ticket-cutout-left, .ticket-cutout-right {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                color: #000000 !important;
            }
        }
    </style>
</head>
<body class="min-h-full font-sans antialiased text-[#321B1E] bg-[#F9F4E4] flex flex-col justify-between">

    {{-- Navigasi Atas Retro --}}
    <header class="no-print bg-[#F9F4E4] border-b-2 border-[#C78F76]/40 sticky top-0 z-30 shadow-xs">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <a href="{{ url('/') }}" class="flex items-center space-x-2">
                    <div class="w-9 h-9 rounded-lg bg-[#7A1B2D] flex items-center justify-center text-[#F9F4E4] font-bold text-lg shadow-sm border border-[#C78F76]">
                        L
                    </div>
                    <span class="text-xl font-black tracking-tight text-[#7A1B2D]" style="font-family: Georgia, serif;">Lintas<span class="text-[#A3243C]">Go</span></span>
                </a>
                <span class="text-[#C78F76]">/</span>
                <span class="text-xs font-bold uppercase tracking-wider text-[#7A1B2D]">E-Ticket Boarding Pass</span>
            </div>
            <div class="flex items-center space-x-3">
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl btn-retro-maroon font-bold text-xs shadow-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak Tiket (PDF)</span>
                </button>
                <a href="{{ route('armada.review') }}" class="text-xs font-bold text-[#7A1B2D] hover:underline px-2 py-1">
                    Review Armada
                </a>
                <a href="{{ url('/') }}" class="text-xs font-medium text-[#321B1E]/70 hover:text-[#7A1B2D] transition px-2 py-1">
                    &larr; Beranda
                </a>
            </div>
        </div>
    </header>

    <main class="retro-container py-8 sm:py-12 w-full flex-1 flex items-center justify-center">

        @php
            $bookingSeat = $ticket->bookingSeat;
            $booking = $bookingSeat->booking;
            $schedule = $booking->schedule;
            $route = $schedule->route;
            $vehicle = $schedule->vehicle;
            $seat = $bookingSeat->seat;
        @endphp

        {{-- Kartu Boarding Pass Klasik-Modern dengan Efek 3D Tilt --}}
        <div class="w-full max-w-4xl bg-white rounded-3xl border-2 border-[#C78F76] shadow-xl overflow-hidden tilt-card relative">

            {{-- Header Tiket Marun Vintage --}}
            <div class="bg-gradient-to-r from-[#7A1B2D] via-[#A3243C] to-[#7A1B2D] text-[#F9F4E4] p-6 sm:p-8 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 border-b-2 border-[#C78F76]">
                <div>
                    <div class="flex items-center gap-3">
                        <span class="text-2xl font-black tracking-tight" style="font-family: Georgia, serif;">Lintas<span class="text-[#D4E4EC]">Go</span></span>
                        <span class="text-[#C78F76]">/</span>
                        <span class="text-xs font-black tracking-widest uppercase bg-[#F9F4E4] text-[#7A1B2D] px-3 py-0.5 rounded-full border border-[#C78F76]">
                            BOARDING PASS RESMI
                        </span>
                    </div>
                    <div class="text-xs text-[#D4E4EC] mt-1 font-medium">Tiket Perjalanan Darat Antar Kota Nasional</div>
                </div>

                <div class="text-left sm:text-right">
                    <div class="text-[11px] text-[#D4E4EC] font-semibold uppercase tracking-wider">Nomor E-Ticket</div>
                    <div class="text-2xl font-mono font-black tracking-wider text-[#F9F4E4]">
                        {{ $ticket->ticket_code }}
                    </div>
                    <div class="text-xs text-[#D4E4EC]/80 mt-0.5">
                        Kode Booking: <span class="font-mono font-bold text-white">{{ $booking->booking_code }}</span>
                    </div>
                </div>
            </div>

            {{-- Badan Tiket --}}
            <div class="p-6 sm:p-8 space-y-6 bg-white">

                {{-- Baris Identitas Penumpang & Status --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b border-[#C78F76]/40 gap-4">
                    <div>
                        <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#86A5BD]">Nama Penumpang</span>
                        <div class="text-xl font-black text-[#7A1B2D] mt-0.5" style="font-family: Georgia, serif;">
                            {{ $bookingSeat->passenger_name }}
                        </div>
                        <div class="text-xs text-[#321B1E]/70 font-mono">
                            Kontak: {{ $bookingSeat->passenger_phone ?? '-' }}
                        </div>
                    </div>

                    <div class="flex items-center gap-3">
                        <div class="text-left sm:text-right">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#86A5BD] block">Status Check-in</span>
                            @if ($ticket->status === 'issued')
                                <span class="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-bold bg-[#D4E4EC] text-[#7A1B2D] border border-[#86A5BD] mt-1">
                                    Siap Digunakan (Issued)
                                </span>
                            @elseif ($ticket->status === 'checked_in')
                                <span class="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-bold bg-[#7A1B2D] text-[#F9F4E4] mt-1">
                                    Sudah Check-in
                                </span>
                            @elseif ($ticket->status === 'cancelled')
                                <span class="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 mt-1">
                                    Dibatalkan
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Detail Rute & Jadwal --}}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center bg-[#F9F4E4] rounded-2xl p-6 border border-[#C78F76]">
                    {{-- Keberangkatan --}}
                    <div class="md:col-span-5">
                        <span class="text-[10px] font-extrabold uppercase tracking-widest text-[#7A1B2D]">Keberangkatan</span>
                        <div class="text-2xl font-black text-[#321B1E] mt-1" style="font-family: Georgia, serif;">
                            {{ $route->origin ?? 'Kota Asal' }}
                        </div>
                        <div class="text-xs font-bold text-[#7A1B2D] mt-1 flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-[#7A1B2D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span>{{ $schedule->departure_time ? $schedule->departure_time->format('l, d F Y') : '-' }}</span>
                        </div>
                        <div class="text-lg font-mono font-black text-[#7A1B2D]">
                            {{ $schedule->departure_time ? $schedule->departure_time->format('H:i') : '-' }} WIB
                        </div>
                    </div>

                    {{-- Panah / Estimasi Durasi --}}
                    <div class="md:col-span-2 text-center flex md:flex-col items-center justify-center gap-1 py-2">
                        <div class="w-full h-0.5 bg-[#C78F76]/40 hidden md:block"></div>
                        <div class="p-2 bg-white rounded-full border border-[#C78F76] text-[#7A1B2D] shadow-xs">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </div>
                        @if ($route->estimated_duration_minutes ?? false)
                            <span class="text-[11px] font-bold text-[#321B1E]/70 whitespace-nowrap">
                                &plusmn; {{ floor($route->estimated_duration_minutes / 60) }}j {{ $route->estimated_duration_minutes % 60 }}m
                            </span>
                        @endif
                        <div class="w-full h-0.5 bg-[#C78F76]/40 hidden md:block"></div>
                    </div>

                    {{-- Kedatangan --}}
                    <div class="md:col-span-5 md:text-right">
                        <span class="text-[10px] font-extrabold uppercase tracking-widest text-[#7A1B2D]">Kedatangan</span>
                        <div class="text-2xl font-black text-[#321B1E] mt-1" style="font-family: Georgia, serif;">
                            {{ $route->destination ?? 'Kota Tujuan' }}
                        </div>
                        <div class="text-xs font-bold text-[#7A1B2D] mt-1 flex items-center md:justify-end gap-1.5">
                            <svg class="w-4 h-4 text-[#7A1B2D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span>{{ $schedule->arrival_time ? $schedule->arrival_time->format('l, d F Y') : '-' }}</span>
                        </div>
                        <div class="text-lg font-mono font-black text-[#7A1B2D]">
                            {{ $schedule->arrival_time ? $schedule->arrival_time->format('H:i') : '-' }} WIB
                        </div>
                    </div>
                </div>

                {{-- Bagian Bawah: Kursi, Armada, dan Sobekan Samping dengan QR Code --}}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 relative">

                    {{-- Info Armada & Kursi (md:col-span-7) --}}
                    <div class="md:col-span-7 space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            {{-- Nomor Kursi --}}
                            <div class="bg-[#F9F4E4] border-2 border-[#7A1B2D] rounded-2xl p-4">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#7A1B2D]">Nomor Kursi</span>
                                <div class="text-3xl font-black text-[#7A1B2D] font-mono mt-1">
                                    {{ $seat->seat_number ?? '-' }}
                                </div>
                                <div class="text-xs text-[#321B1E]/70 mt-0.5">
                                    Posisi: {{ $seat->seat_position ?? 'Standar' }}
                                </div>
                            </div>

                            {{-- Tarif --}}
                            <div class="bg-[#F9F4E4] border border-[#C78F76] rounded-2xl p-4">
                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#86A5BD]">Tarif Tiket</span>
                                <div class="text-2xl font-black text-[#321B1E] font-mono mt-1">
                                    Rp {{ number_format($schedule->price ?? 0, 0, ',', '.') }}
                                </div>
                                <div class="text-xs text-[#7A1B2D] font-bold mt-0.5">Lunas (Confirmed)</div>
                            </div>
                        </div>

                        {{-- Spesifikasi Armada & Sopir --}}
                        <div class="border border-[#C78F76] rounded-2xl p-4 space-y-2 text-xs bg-[#F9F4E4]/50">
                            <div class="flex items-center justify-between">
                                <span class="text-[#321B1E]/70">Armada / Bus:</span>
                                <span class="font-bold text-[#7A1B2D]">{{ $vehicle->brand ?? 'Shuttle LintasGo' }} ({{ $vehicle->plate_number ?? '-' }})</span>
                            </div>
                            @if ($vehicle->facility ?? false)
                                <div class="flex items-center justify-between">
                                    <span class="text-[#321B1E]/70">Fasilitas Onboard:</span>
                                    <span class="font-medium text-[#321B1E]">{{ $vehicle->facility }}</span>
                                </div>
                            @endif
                            @if ($schedule->driver ?? false)
                                <div class="flex items-center justify-between">
                                    <span class="text-[#321B1E]/70">Pengemudi:</span>
                                    <span class="font-medium text-[#321B1E]">{{ $schedule->driver->name }}</span>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Sobekan Samping Tiket Klasik & QR Code (md:col-span-5) --}}
                    <div class="md:col-span-5 md:ticket-perforation md:pl-6 flex flex-col items-center justify-center p-6 bg-[#F9F4E4] rounded-2xl border border-[#C78F76] text-center relative">
                        <span class="text-[10px] font-black text-[#7A1B2D] uppercase tracking-widest mb-3">KODE QR BOARDING</span>

                        {{-- Kontainer QR Code --}}
                        <div class="bg-white p-3 rounded-2xl border-2 border-[#7A1B2D] shadow-xs">
                            <div id="qrcode" class="flex justify-center"></div>
                            <noscript>
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={{ urlencode($ticket->qr_code_identifier) }}" alt="QR Code E-Ticket" class="w-36 h-36">
                            </noscript>
                        </div>

                        <div class="mt-3 text-center">
                            <div class="text-[10px] font-mono text-[#321B1E]/70 font-bold break-all">
                                ID: {{ $ticket->qr_code_identifier }}
                            </div>
                            <p class="text-[10px] text-[#321B1E]/60 mt-1 leading-tight">
                                Tunjukkan ke petugas saat check-in. Kode hanya memuat identifier tiket tanpa data pribadi.
                            </p>
                        </div>
                    </div>

                </div>

            </div>

            {{-- Footer Boarding Pass --}}
            <div class="border-t-2 border-[#C78F76]/40 bg-[#F9F4E4] px-6 py-4 flex flex-col sm:flex-row items-center justify-between text-xs text-[#321B1E]/70 gap-2">
                <div>
                    Diterbitkan oleh <strong>PT Lintas Angkutan Nusantara (LintasGo)</strong>
                </div>
                <div class="font-mono text-[11px]">
                    Dicetak: {{ now()->format('d/m/Y H:i') }} WIB
                </div>
            </div>

        </div>

    </main>

    {{-- Footer Web --}}
    <footer class="no-print bg-[#F9F4E4] border-t-2 border-[#C78F76]/40 py-6 text-center text-xs text-[#321B1E]/60">
        <p>&copy; {{ date('Y') }} LintasGo Indonesia &bull; Seluruh hak cipta dilindungi.</p>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const qrContainer = document.getElementById("qrcode");
            const qrPayload = "{{ $ticket->qr_code_identifier }}";

            if (typeof QRCode !== 'undefined') {
                new QRCode(qrContainer, {
                    text: qrPayload,
                    width: 150,
                    height: 150,
                    colorDark: "#7A1B2D",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.H
                });
            } else {
                const img = document.createElement('img');
                img.src = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' + encodeURIComponent(qrPayload);
                img.alt = 'QR Code E-Ticket';
                img.className = 'w-36 h-36';
                qrContainer.appendChild(img);
            }
        });
    </script>
</body>
</html>
