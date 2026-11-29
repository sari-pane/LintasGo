<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F9F4E4]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manifest Penumpang #{{ $schedule->id }} - Admin LintasGo</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    @include('partials.payment-ticket-theme')
    <style>
        @media print {
            body {
                background-color: #ffffff !important;
                color: #000000 !important;
            }
            .no-print {
                display: none !important;
            }
            .page-break {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body class="min-h-full font-sans antialiased text-[#321B1E] bg-[#F9F4E4]">

    {{-- Navigasi Atas Retro (Sembunyi saat cetak) --}}
    <header class="no-print bg-[#F9F4E4] border-b-2 border-[#C78F76]/40 sticky top-0 z-30 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <a href="{{ url('/') }}" class="flex items-center space-x-2">
                    <div class="w-9 h-9 rounded-lg bg-[#7A1B2D] flex items-center justify-center text-[#F9F4E4] font-bold text-lg shadow-sm border border-[#C78F76]">
                        L
                    </div>
                    <span class="text-xl font-black tracking-tight text-[#7A1B2D]" style="font-family: Georgia, serif;">Lintas<span class="text-[#A3243C]">Go</span></span>
                </a>
                <span class="text-[#C78F76]">|</span>
                <span class="text-xs font-bold uppercase tracking-wider text-[#7A1B2D]">Manifest Resmi</span>
            </div>
            <div class="flex items-center space-x-3">
                <button type="button" onclick="window.print()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl btn-retro-maroon font-bold text-xs shadow-xs">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak Manifest (PDF)</span>
                </button>
                <a href="{{ route('admin.manifest.index') }}" class="text-xs font-bold text-[#7A1B2D] hover:underline px-2 py-1">
                    &larr; Kembali ke Jadwal
                </a>
            </div>
        </div>
    </header>

    <main class="retro-container py-8">

        {{-- Lembar Dokumen Manifest --}}
        <div class="bg-white rounded-3xl border-2 border-[#C78F76] shadow-sm p-6 sm:p-8 space-y-6">

            {{-- Header Dokumen --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-6 border-b-2 border-[#C78F76]/40 gap-4">
                <div>
                    <div class="flex items-center gap-3">
                        <span class="text-2xl font-black text-[#7A1B2D] tracking-tight" style="font-family: Georgia, serif;">Lintas<span class="text-[#A3243C]">Go</span></span>
                        <span class="text-xs font-black uppercase tracking-widest bg-[#F9F4E4] text-[#7A1B2D] px-3 py-1 rounded border border-[#C78F76]">
                            MANIFEST PENUMPANG RESMI
                        </span>
                    </div>
                    <p class="text-xs text-[#321B1E]/70 mt-1">Dokumen rekapitulasi manifes resmi operasional armada bus antar kota.</p>
                </div>
                <div class="text-left sm:text-right text-xs">
                    <div class="text-[#321B1E]/70">ID Jadwal: <strong class="text-[#7A1B2D] font-mono">#{{ $schedule->id }}</strong></div>
                    <div class="text-[#321B1E]/60 mt-0.5">Dicetak: <span class="font-medium text-[#321B1E]">{{ now()->format('d/m/Y H:i') }} WIB</span></div>
                </div>
            </div>

            {{-- Detail Rute & Armada --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-5 rounded-2xl bg-[#F9F4E4] border border-[#C78F76] text-xs">
                <div>
                    <span class="text-[#86A5BD] block uppercase font-bold text-[10px]">Rute Perjalanan</span>
                    <strong class="text-[#321B1E] text-sm mt-0.5 block font-serif">
                        {{ $schedule->route->origin ?? 'Asal' }} &rarr; {{ $schedule->route->destination ?? 'Tujuan' }}
                    </strong>
                </div>
                <div>
                    <span class="text-[#86A5BD] block uppercase font-bold text-[10px]">Jadwal Berangkat</span>
                    <strong class="text-[#7A1B2D] text-sm mt-0.5 block font-mono">
                        {{ $schedule->departure_time ? $schedule->departure_time->format('d M Y, H:i') : '-' }} WIB
                    </strong>
                </div>
                <div>
                    <span class="text-[#86A5BD] block uppercase font-bold text-[10px]">Armada & Plat</span>
                    <strong class="text-[#321B1E] text-sm mt-0.5 block">
                        {{ $schedule->vehicle->brand ?? '-' }} ({{ $schedule->vehicle->plate_number ?? '-' }})
                    </strong>
                </div>
                <div>
                    <span class="text-[#86A5BD] block uppercase font-bold text-[10px]">Pengemudi (Sopir)</span>
                    <strong class="text-[#321B1E] text-sm mt-0.5 block">
                        {{ $schedule->driver->name ?? 'Belum Ditugaskan' }}
                    </strong>
                </div>
            </div>

            {{-- Ringkasan Statistik Manifest --}}
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                <div class="p-3.5 rounded-2xl border border-[#C78F76] bg-white">
                    <span class="text-[10px] text-[#321B1E]/70 font-bold uppercase tracking-wider">Kapasitas Armada</span>
                    <div class="text-xl font-bold text-[#321B1E] font-mono mt-0.5">{{ $totalCapacity }} Kursi</div>
                </div>
                <div class="p-3.5 rounded-2xl border border-[#7A1B2D] bg-[#D4E4EC]/40">
                    <span class="text-[10px] text-[#7A1B2D] font-bold uppercase tracking-wider">Kursi Terisi (Confirmed)</span>
                    <div class="text-xl font-bold text-[#7A1B2D] font-mono mt-0.5">{{ $totalBooked }} Kursi</div>
                </div>
                <div class="p-3.5 rounded-2xl border border-[#7A1B2D] bg-[#7A1B2D] text-[#F9F4E4]">
                    <span class="text-[10px] text-[#D4E4EC] font-bold uppercase tracking-wider">Sudah Check-In</span>
                    <div class="text-xl font-bold text-white font-mono mt-0.5">{{ $totalCheckedIn }} Orang</div>
                </div>
                <div class="p-3.5 rounded-2xl border border-[#C78F76] bg-[#F9F4E4]">
                    <span class="text-[10px] text-[#A3243C] font-bold uppercase tracking-wider">Belum Check-In</span>
                    <div class="text-xl font-bold text-[#A3243C] font-mono mt-0.5">{{ $totalNotCheckedIn }} Orang</div>
                </div>
            </div>

            {{-- Tabel Daftar Penumpang --}}
            <div class="border-2 border-[#C78F76] rounded-2xl overflow-hidden">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#F9F4E4] text-[#7A1B2D] font-bold border-b border-[#C78F76] uppercase tracking-wider">
                            <th class="py-3 px-4 w-20 text-center">Kursi</th>
                            <th class="py-3 px-4">Nama Penumpang</th>
                            <th class="py-3 px-4">No. Telepon</th>
                            <th class="py-3 px-4">Kode Booking</th>
                            <th class="py-3 px-4 font-mono">Kode Tiket</th>
                            <th class="py-3 px-4 text-center">Status Tiket</th>
                            <th class="py-3 px-4">Waktu Check-In</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C78F76]/30">
                        @forelse ($bookingSeats as $bs)
                            <tr class="hover:bg-[#F9F4E4]/40 transition">
                                <td class="py-3.5 px-4 text-center font-mono font-black text-sm text-[#7A1B2D] bg-[#D4E4EC]/30">
                                    {{ $bs->seat->seat_number ?? '-' }}
                                </td>
                                <td class="py-3.5 px-4 font-bold text-[#321B1E]">
                                    {{ $bs->passenger_name }}
                                </td>
                                <td class="py-3.5 px-4 text-[#321B1E]/70 font-mono">
                                    {{ $bs->passenger_phone ?? '-' }}
                                </td>
                                <td class="py-3.5 px-4 font-mono font-semibold text-[#7A1B2D]">
                                    {{ $bs->booking->booking_code ?? '-' }}
                                </td>
                                <td class="py-3.5 px-4 font-mono font-bold text-[#321B1E]">
                                    {{ $bs->ticket->ticket_code ?? '-' }}
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    @if ($bs->ticket && $bs->ticket->status === 'checked_in')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#7A1B2D] text-white">
                                            CHECKED IN
                                        </span>
                                    @elseif ($bs->ticket && $bs->ticket->status === 'issued')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#D4E4EC] text-[#7A1B2D] border border-[#86A5BD]">
                                            Issued (Belum)
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-slate-100 text-slate-700">
                                            {{ $bs->ticket->status ?? 'Belum Terbit' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 text-[#321B1E]/70">
                                    {{ $bs->ticket && $bs->ticket->checked_in_at ? $bs->ticket->checked_in_at->format('d/m/Y H:i') : '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-8 text-slate-400">
                                    Belum ada penumpang terkonfirmasi pada jadwal keberangkatan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Tanda Tangan Cetak Fisik --}}
            <div class="pt-8 border-t-2 border-[#C78F76]/40 grid grid-cols-2 sm:grid-cols-3 gap-6 text-xs text-center text-[#321B1E] page-break">
                <div class="space-y-14">
                    <p class="font-bold text-[#7A1B2D]">Petugas Loket / Pos Check-in</p>
                    <p class="border-t border-[#321B1E]/50 pt-1 w-44 mx-auto font-bold">( ........................................ )</p>
                </div>
                <div class="space-y-14 hidden sm:block">
                    <p class="font-bold text-[#7A1B2D]">Pengemudi / Sopir Armada</p>
                    <p class="border-t border-[#321B1E]/50 pt-1 w-44 mx-auto font-bold">{{ $schedule->driver->name ?? '( ........................................ )' }}</p>
                </div>
                <div class="space-y-14">
                    <p class="font-bold text-[#7A1B2D]">Pengawas Terminal</p>
                    <p class="border-t border-[#321B1E]/50 pt-1 w-44 mx-auto font-bold">( ........................................ )</p>
                </div>
            </div>

        </div>

    </main>
</body>
</html>

