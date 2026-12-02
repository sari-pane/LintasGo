@extends('layouts.admin')

@section('page-title', 'Manifest Penumpang Resmi #' . $schedule->id)
@section('page-subtitle', ($schedule->route->origin ?? 'Asal') . ' → ' . ($schedule->route->destination ?? 'Tujuan') . ' • ' . ($schedule->departure_time ? $schedule->departure_time->locale('id')->isoFormat('dddd, D MMMM Y • HH:mm') : '-') . ' WIB')

@section('admin-content')
    <div class="flex items-center justify-between flex-wrap gap-2 no-print">
        <a href="{{ route('admin.manifest.index') }}" class="soft-card px-4 py-2 rounded-full text-xs font-bold text-ink hover:text-maroon transition">
            ← Kembali ke Daftar Manifest
        </a>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.checkin.index') }}" class="soft-card px-4 py-2 rounded-full text-xs font-bold text-ink hover:text-maroon transition">
                Pos Check-In QR
            </a>
            <button type="button" onclick="window.print()" class="px-5 py-2 rounded-full bg-maroon hover:bg-vred text-cream text-xs font-bold shadow transition cursor-pointer">
                🖨 Cetak Manifest
            </button>
        </div>
    </div>

    <!-- RINGKASAN STATISTIK MANIFEST -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
        <div class="soft-card rounded-2xl p-4 border border-white">
            <span class="text-[10px] text-ink/65 font-bold uppercase tracking-wider block">Kapasitas Armada</span>
            <div class="font-display text-2xl text-ink mt-0.5">{{ $totalCapacity }} Kursi</div>
        </div>
        <div class="soft-card rounded-2xl p-4 border border-white">
            <span class="text-[10px] text-maroon font-bold uppercase tracking-wider block">Kursi Terisi (Confirmed)</span>
            <div class="font-display text-2xl text-maroon mt-0.5">{{ $totalBooked }} Kursi</div>
        </div>
        <div class="rounded-2xl p-4 bg-maroon text-cream border border-gold/40 shadow-sm">
            <span class="text-[10px] text-cream/80 font-bold uppercase tracking-wider block">Sudah Check-In</span>
            <div class="font-display text-2xl text-cream mt-0.5">{{ $totalCheckedIn }} Orang</div>
        </div>
        <div class="soft-card rounded-2xl p-4 border border-white">
            <span class="text-[10px] text-vred font-bold uppercase tracking-wider block">Belum Check-In</span>
            <div class="font-display text-2xl text-vred mt-0.5">{{ $totalNotCheckedIn }} Orang</div>
        </div>
    </div>

    <!-- LEMBAR DOKUMEN MANIFEST -->
    <div class="soft-card rounded-3xl p-6 sm:p-8 border border-white space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-5 border-b border-gold/35 gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="font-display text-2xl text-maroon">LintasGo</span>
                    <span class="text-[11px] font-bold uppercase tracking-wider bg-cream text-maroon px-3 py-1 rounded-full border border-gold/40">
                        Manifest Penumpang Resmi
                    </span>
                </div>
                <p class="text-xs text-ink/70 mt-1">Rekapitulasi penumpang terkonfirmasi pada jadwal operasional armada.</p>
            </div>
            <div class="text-left sm:text-right text-xs">
                <div class="text-ink/70">ID Jadwal: <strong class="text-maroon font-mono">#{{ $schedule->id }}</strong></div>
                <div class="text-ink/60 mt-0.5">Dicetak: <span class="font-medium text-ink">{{ now('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</span></div>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-2xl bg-cream/75 border border-gold/30 text-xs">
            <div>
                <span class="text-ink/60 block uppercase font-bold text-[10px]">Rute Perjalanan</span>
                <strong class="text-ink text-sm mt-0.5 block">{{ $schedule->route->origin ?? 'Asal' }} → {{ $schedule->route->destination ?? 'Tujuan' }}</strong>
            </div>
            <div>
                <span class="text-ink/60 block uppercase font-bold text-[10px]">Jadwal Berangkat</span>
                <strong class="text-maroon text-sm mt-0.5 block font-mono">{{ $schedule->departure_time ? $schedule->departure_time->format('d M Y, H:i') : '-' }} WIB</strong>
            </div>
            <div>
                <span class="text-ink/60 block uppercase font-bold text-[10px]">Armada & Plat</span>
                <strong class="text-ink text-sm mt-0.5 block">{{ $schedule->vehicle->brand ?? '-' }} ({{ $schedule->vehicle->plate_number ?? '-' }})</strong>
            </div>
            <div>
                <span class="text-ink/60 block uppercase font-bold text-[10px]">Pengemudi (Sopir)</span>
                <strong class="text-ink text-sm mt-0.5 block">{{ $schedule->driver->name ?? 'Belum Ditugaskan' }}</strong>
            </div>
        </div>

        <div class="overflow-x-auto border border-gold/35 rounded-2xl bg-white">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="bg-cream/80 text-maroon font-bold border-b border-gold/35 uppercase text-[10px] tracking-wider">
                        <th class="py-3 px-4 w-20 text-center">Kursi</th>
                        <th class="py-3 px-4">Nama Penumpang</th>
                        <th class="py-3 px-4">No. Telepon</th>
                        <th class="py-3 px-4">Kode Booking</th>
                        <th class="py-3 px-4 font-mono">Kode Tiket</th>
                        <th class="py-3 px-4 text-center">Status Tiket</th>
                        <th class="py-3 px-4">Waktu Check-In</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gold/20">
                    @forelse ($bookingSeats as $bs)
                        <tr class="hover:bg-cream/30 transition">
                            <td class="py-3.5 px-4 text-center font-mono font-black text-sm text-maroon bg-mist/35">
                                {{ $bs->seat->seat_number ?? '-' }}
                            </td>
                            <td class="py-3.5 px-4 font-bold text-ink">{{ $bs->passenger_name }}</td>
                            <td class="py-3.5 px-4 text-ink/70 font-mono">{{ $bs->passenger_phone ?? '-' }}</td>
                            <td class="py-3.5 px-4 font-mono font-semibold text-maroon">{{ $bs->booking->booking_code ?? '-' }}</td>
                            <td class="py-3.5 px-4 font-mono font-bold text-ink">{{ $bs->ticket->ticket_code ?? '-' }}</td>
                            <td class="py-3.5 px-4 text-center">
                                @if ($bs->ticket && $bs->ticket->status === 'checked_in')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-maroon text-cream">
                                        CHECKED IN
                                    </span>
                                @elseif ($bs->ticket && $bs->ticket->status === 'issued')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-mist text-ink border border-dusk/40">
                                        ISSUED (BELUM)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-cream text-ink/70">
                                        {{ strtoupper($bs->ticket->status ?? 'Belum Terbit') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-ink/70">
                                {{ $bs->ticket && $bs->ticket->checked_in_at ? $bs->ticket->checked_in_at->format('d/m/Y H:i') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-8 text-ink/60">
                                Belum ada penumpang terkonfirmasi pada jadwal keberangkatan ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- TANDA TANGAN CETAK -->
        <div class="pt-6 border-t border-gold/30 grid grid-cols-2 sm:grid-cols-3 gap-6 text-xs text-center text-ink">
            <div class="space-y-12">
                <p class="font-bold text-maroon">Petugas Loket / Pos Check-in</p>
                <p class="border-t border-ink/40 pt-1 w-44 mx-auto font-semibold">( ........................................ )</p>
            </div>
            <div class="space-y-12 hidden sm:block">
                <p class="font-bold text-maroon">Pengemudi / Sopir Armada</p>
                <p class="border-t border-ink/40 pt-1 w-44 mx-auto font-semibold">{{ $schedule->driver->name ?? '( ........................................ )' }}</p>
            </div>
            <div class="space-y-12">
                <p class="font-bold text-maroon">Pengawas Terminal</p>
                <p class="border-t border-ink/40 pt-1 w-44 mx-auto font-semibold">( ........................................ )</p>
            </div>
        </div>
    </div>
@endsection
