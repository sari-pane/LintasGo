<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F9F4E4]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Jadwal & Manifest Penumpang - Admin LintasGo</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    @include('partials.payment-ticket-theme')
</head>
<body class="min-h-full font-sans antialiased text-[#321B1E] bg-[#F9F4E4]">

    {{-- Navigasi Atas Admin Retro --}}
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
                <span class="text-xs font-bold uppercase tracking-wider text-[#7A1B2D] bg-[#D4E4EC] px-2.5 py-0.5 rounded-md border border-[#86A5BD]">
                    Manifest Armada
                </span>
            </div>
            <div class="flex items-center space-x-4 text-xs font-semibold">
                <a href="{{ route('admin.checkin.index') }}" class="text-[#7A1B2D] hover:underline">Pos Check-in</a>
                <a href="{{ route('admin.payments.index') }}" class="text-[#7A1B2D] hover:underline">Verifikasi Pembayaran</a>
                <a href="{{ url('/') }}" class="text-[#321B1E]/70 hover:text-[#7A1B2D]">&larr; Beranda</a>
            </div>
        </div>
    </header>

    <main class="retro-container py-8">

        {{-- Header Halaman --}}
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-[#7A1B2D] tracking-tight" style="font-family: Georgia, serif;">
                    Daftar Jadwal & Rekapitulasi Manifest
                </h1>
                <p class="text-xs text-[#321B1E]/70 mt-1">Pilih jadwal perjalanan armada untuk melihat dan mencetak manifest penumpang terkonfirmasi.</p>
            </div>
            <div>
                <a href="{{ route('admin.checkin.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl btn-retro-maroon font-bold text-xs shadow-xs uppercase tracking-wider">
                    <span>Pos Check-in QR</span> &rarr;
                </a>
            </div>
        </div>

        {{-- Filter Tanggal & Status --}}
        <div class="bg-white rounded-3xl border-2 border-[#C78F76] p-4 mb-6 shadow-xs">
            <form method="GET" action="{{ route('admin.manifest.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="date" class="block text-[11px] font-bold uppercase tracking-wider text-[#7A1B2D] mb-1">Tanggal Keberangkatan</label>
                    <input type="date" id="date" name="date" value="{{ request('date') }}"
                           class="w-full text-xs rounded-xl border border-[#C78F76] p-2.5 text-[#321B1E] focus:ring-2 focus:ring-[#7A1B2D] focus:outline-hidden">
                </div>
                <div>
                    <label for="status" class="block text-[11px] font-bold uppercase tracking-wider text-[#7A1B2D] mb-1">Status Perjalanan</label>
                    <select id="status" name="status" class="w-full text-xs rounded-xl border border-[#C78F76] p-2.5 text-[#321B1E] focus:ring-2 focus:ring-[#7A1B2D] focus:outline-hidden">
                        <option value="">Semua Status</option>
                        <option value="scheduled" {{ request('status') === 'scheduled' ? 'selected' : '' }}>Scheduled (Terjadwal)</option>
                        <option value="boarding" {{ request('status') === 'boarding' ? 'selected' : '' }}>Boarding</option>
                        <option value="departed" {{ request('status') === 'departed' ? 'selected' : '' }}>Departed (Berangkat)</option>
                        <option value="completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed (Selesai)</option>
                        <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled (Dibatalkan)</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="flex-1 py-2.5 px-4 rounded-xl btn-retro-maroon font-bold text-xs shadow-xs">
                        Terapkan Filter
                    </button>
                    @if (request()->hasAny(['date', 'status']))
                        <a href="{{ route('admin.manifest.index') }}" class="py-2.5 px-3 rounded-xl border border-[#C78F76] hover:bg-[#F9F4E4] text-[#321B1E] text-xs font-bold transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Tabel Jadwal --}}
        <div class="bg-white border-2 border-[#C78F76] rounded-3xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#F9F4E4] border-b-2 border-[#C78F76]/40 text-[#7A1B2D] font-bold uppercase tracking-wider">
                            <th class="py-3.5 px-4">Rute Perjalanan</th>
                            <th class="py-3.5 px-4">Keberangkatan</th>
                            <th class="py-3.5 px-4">Armada & Plat</th>
                            <th class="py-3.5 px-4">Pengemudi</th>
                            <th class="py-3.5 px-4 text-center">Kursi Terisi</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C78F76]/30">
                        @forelse ($schedules as $sch)
                            <tr class="hover:bg-[#F9F4E4]/40 transition">
                                <td class="py-4 px-4 font-bold text-[#321B1E]">
                                    <div class="flex items-center gap-1.5 text-sm">
                                        <span>{{ $sch->route->origin ?? 'Asal' }}</span>
                                        <span class="text-[#7A1B2D]">&rarr;</span>
                                        <span>{{ $sch->route->destination ?? 'Tujuan' }}</span>
                                    </div>
                                    @if ($sch->route->distance_km ?? false)
                                        <div class="text-[10px] text-[#321B1E]/60 font-normal mt-0.5">
                                            Jarak: {{ $sch->route->distance_km }} km
                                        </div>
                                    @endif
                                </td>
                                <td class="py-4 px-4">
                                    <div class="font-bold text-[#7A1B2D]">
                                        {{ $sch->departure_time ? $sch->departure_time->format('d M Y, H:i') : '-' }} WIB
                                    </div>
                                    <div class="text-[10px] text-[#321B1E]/60">
                                        Tiba: {{ $sch->arrival_time ? $sch->arrival_time->format('H:i') . ' WIB' : '-' }}
                                    </div>
                                </td>
                                <td class="py-4 px-4">
                                    <div class="font-bold text-[#321B1E]">
                                        {{ $sch->vehicle->brand ?? '-' }}
                                    </div>
                                    <div class="text-[10px] font-mono text-[#7A1B2D] font-semibold">
                                        {{ $sch->vehicle->plate_number ?? '-' }}
                                    </div>
                                </td>
                                <td class="py-4 px-4 text-[#321B1E] font-medium">
                                    {{ $sch->driver->name ?? '-' }}
                                </td>
                                <td class="py-4 px-4 text-center">
                                    @php
                                        $capacity = $sch->vehicle->total_seats ?? 0;
                                        $booked = $sch->confirmed_seats_count ?? 0;
                                    @endphp
                                    <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-mono font-bold {{ $booked >= $capacity ? 'bg-[#A3243C] text-white' : 'bg-[#D4E4EC] text-[#7A1B2D] border border-[#86A5BD]' }}">
                                        {{ $booked }} / {{ $capacity }} Kursi
                                    </span>
                                </td>
                                <td class="py-4 px-4">
                                    @if ($sch->status === 'scheduled')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#D4E4EC] text-[#321B1E] border border-[#86A5BD]">
                                            Scheduled
                                        </span>
                                    @elseif ($sch->status === 'boarding')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#F9F4E4] text-[#7A1B2D] border border-[#7A1B2D]">
                                            Boarding
                                        </span>
                                    @elseif ($sch->status === 'departed')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#7A1B2D] text-white">
                                            Departed
                                        </span>
                                    @elseif ($sch->status === 'completed')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800">
                                            Completed
                                        </span>
                                    @elseif ($sch->status === 'cancelled')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#A3243C] text-white">
                                            Cancelled
                                        </span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right">
                                    <a href="{{ route('admin.manifest.show', $sch) }}"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-[#7A1B2D] bg-[#D4E4EC] hover:bg-[#86A5BD]/40 border border-[#86A5BD] transition">
                                        Lihat Manifest &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-10 text-slate-400 text-xs">
                                    Tidak ada jadwal perjalanan yang ditemukan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($schedules->hasPages())
                <div class="px-6 py-4 border-t-2 border-[#C78F76]/40 bg-[#F9F4E4]/40">
                    {{ $schedules->links() }}
                </div>
            @endif
        </div>

    </main>
</body>
</html>
