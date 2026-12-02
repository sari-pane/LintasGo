@extends('layouts.admin')

@section('page-title', 'Daftar Jadwal & Manifest Penumpang')
@section('page-subtitle', 'Pilih jadwal perjalanan armada untuk melihat dan mencetak manifest penumpang terkonfirmasi.')

@section('admin-content')
    <div class="soft-card rounded-3xl p-5 sm:p-6 border border-white space-y-5">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('admin.manifest.index') }}" class="flex flex-wrap items-end gap-3 text-xs">
                <div>
                    <label for="date" class="block font-semibold text-ink mb-1">Tanggal Keberangkatan</label>
                    <input type="date" id="date" name="date" value="{{ request('date') }}" class="px-3.5 py-2 rounded-2xl bg-white border border-gold/40 text-ink focus:outline-none focus:border-maroon">
                </div>
                <div>
                    <label for="status" class="block font-semibold text-ink mb-1">Status Perjalanan</label>
                    <select id="status" name="status" class="px-3.5 py-2 rounded-2xl bg-white border border-gold/40 text-ink focus:outline-none focus:border-maroon">
                        <option value="">Semua Status</option>
                        <option value="scheduled" @selected(request('status') === 'scheduled')>Scheduled (Terjadwal)</option>
                        <option value="boarding" @selected(request('status') === 'boarding')>Boarding</option>
                        <option value="departed" @selected(request('status') === 'departed')>Departed (Berangkat)</option>
                        <option value="completed" @selected(request('status') === 'completed')>Completed (Selesai)</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled (Dibatalkan)</option>
                    </select>
                </div>
                <button type="submit" class="px-4 py-2.5 rounded-2xl bg-maroon hover:bg-vred text-cream font-bold transition cursor-pointer">
                    Terapkan Filter
                </button>
                @if (request()->hasAny(['date', 'status']))
                    <a href="{{ route('admin.manifest.index') }}" class="px-4 py-2.5 rounded-2xl bg-cream border border-gold/40 text-ink font-bold hover:bg-mist transition">
                        Reset
                    </a>
                @endif
            </form>

            <a href="{{ route('admin.checkin.index') }}" class="px-4 py-2.5 rounded-full bg-cream border border-gold/40 text-maroon text-xs font-bold hover:bg-mist transition">
                Pos Check-In QR →
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gold/40 text-ink/60 uppercase text-[10px]">
                        <th class="py-3 px-2">Rute Perjalanan</th>
                        <th class="py-3 px-2">Keberangkatan</th>
                        <th class="py-3 px-2">Armada & Plat</th>
                        <th class="py-3 px-2">Pengemudi</th>
                        <th class="py-3 px-2 text-center">Kursi Terisi</th>
                        <th class="py-3 px-2">Status</th>
                        <th class="py-3 px-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gold/20">
                    @forelse ($schedules as $sch)
                        @php
                            $capacity = $sch->vehicle->total_seats ?? 0;
                            $booked = $sch->confirmed_seats_count ?? 0;
                        @endphp
                        <tr class="hover:bg-white/70 transition">
                            <td class="py-3 px-2">
                                <p class="font-bold text-ink text-sm">{{ $sch->route->origin ?? 'Asal' }} → {{ $sch->route->destination ?? 'Tujuan' }}</p>
                                @if ($sch->route->distance_km ?? false)
                                    <span class="text-[11px] text-ink/60">Jarak: {{ $sch->route->distance_km }} km</span>
                                @endif
                            </td>
                            <td class="py-3 px-2">
                                <p class="font-bold text-maroon">{{ $sch->departure_time ? $sch->departure_time->format('d M Y, H:i') : '-' }} WIB</p>
                                <span class="text-[11px] text-ink/60">Tiba: {{ $sch->arrival_time ? $sch->arrival_time->format('H:i') . ' WIB' : '-' }}</span>
                            </td>
                            <td class="py-3 px-2">
                                <p class="font-bold text-ink">{{ $sch->vehicle->brand ?? '-' }}</p>
                                <span class="font-mono text-[11px] text-maroon font-semibold">{{ $sch->vehicle->plate_number ?? '-' }}</span>
                            </td>
                            <td class="py-3 px-2 font-medium text-ink">{{ $sch->driver->name ?? '-' }}</td>
                            <td class="py-3 px-2 text-center">
                                <span class="inline-block px-2.5 py-1 rounded-full text-[11px] font-mono font-bold {{ $booked >= $capacity && $capacity > 0 ? 'bg-vred text-cream' : 'bg-mist text-ink border border-dusk/40' }}">
                                    {{ $booked }} / {{ $capacity }} Kursi
                                </span>
                            </td>
                            <td class="py-3 px-2">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $sch->status === 'cancelled' ? 'bg-red-100 text-vred' : ($sch->status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-mist text-ink') }}">
                                    {{ strtoupper($sch->status) }}
                                </span>
                            </td>
                            <td class="py-3 px-2 text-right">
                                <a href="{{ route('admin.manifest.show', $sch) }}" class="px-3.5 py-1.5 rounded-xl bg-maroon hover:bg-vred text-cream font-bold transition">
                                    Lihat Manifest →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-ink/60">Tidak ada jadwal perjalanan yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $schedules->links() }}</div>
    </div>
@endsection
