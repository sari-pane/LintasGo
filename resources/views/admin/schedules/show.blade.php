@extends('layouts.admin')

@section('page-title', 'Detail Jadwal — ' . $schedule->route->origin . ' → ' . $schedule->route->destination)

@section('admin-content')
    <div class="flex items-center justify-between flex-wrap gap-2">
        <a href="{{ route('admin.schedules.index') }}" class="soft-card px-4 py-2 rounded-full text-xs font-bold text-ink hover:text-maroon">← Kembali ke Jadwal</a>
        <a href="{{ route('admin.manifest.show', $schedule) }}" class="px-5 py-2 rounded-full bg-maroon text-cream text-xs font-bold shadow">📋 Buka Manifest Penumpang</a>
    </div>

    <div class="soft-card rounded-[2.2rem] p-6 border-2 border-white/85 space-y-5">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
            <div class="p-3.5 rounded-2xl bg-white border border-gold/25">
                <span class="text-ink/60 block text-[10px]">Berangkat</span>
                <strong class="text-maroon">{{ $schedule->departure_time->locale('id')->isoFormat('D MMM Y • HH:mm') }} WIB</strong>
            </div>
            <div class="p-3.5 rounded-2xl bg-white border border-gold/25">
                <span class="text-ink/60 block text-[10px]">Armada</span>
                <strong>{{ $schedule->vehicle->brand }} ({{ $schedule->vehicle->plate_number }})</strong>
            </div>
            <div class="p-3.5 rounded-2xl bg-white border border-gold/25">
                <span class="text-ink/60 block text-[10px]">Sopir</span>
                <strong>{{ $schedule->driver->name }}</strong>
            </div>
            <div class="p-3.5 rounded-2xl bg-white border border-gold/25">
                <span class="text-ink/60 block text-[10px]">Tarif</span>
                <strong class="text-maroon">Rp {{ number_format($schedule->price, 0, ',', '.') }}</strong>
            </div>
        </div>

        @if ($schedule->status === 'scheduled')
            <div class="p-5 rounded-2xl bg-white border border-gold/35 flex flex-col sm:flex-row items-center justify-between gap-5">
                <div class="space-y-2 text-center sm:text-left">
                    <h3 class="font-display text-lg text-ink">QR Check-in Kendaraan</h3>
                    <p class="text-xs text-ink/75">Tampilkan di HP sopir atau cetak dan tempel di kendaraan.</p>
                    <p class="text-[11px] text-ink/60">
                        {{ $schedule->route->origin }} → {{ $schedule->route->destination }} • {{ $schedule->vehicle->brand }} ({{ $schedule->vehicle->plate_number }})
                    </p>
                    <div class="pt-1 no-print">
                        <button type="button" onclick="window.print()" class="px-4 py-2 rounded-full bg-maroon hover:bg-vred text-cream text-xs font-bold shadow transition cursor-pointer">
                            Cetak QR
                        </button>
                    </div>
                </div>
                <div id="schedule-checkin-qr-holder" class="p-3 bg-white rounded-2xl border border-gold/30 shadow-sm flex items-center justify-center shrink-0">
                    <span class="text-xs text-ink/50">Memuat QR...</span>
                </div>
            </div>
        @endif

        <div>
            <h3 class="font-display text-lg text-ink mb-2">Daftar Pemesanan di Jadwal Ini</h3>
            <div class="space-y-2 text-xs">
                @forelse ($schedule->bookings as $booking)
                    <div class="p-3.5 rounded-2xl bg-white border border-gold/30 flex items-center justify-between">
                        <div>
                            <span class="font-mono font-bold text-maroon">{{ $booking->booking_code }}</span>
                            <span class="ml-2 font-semibold text-ink">{{ $booking->user->name }}</span>
                            <span class="ml-2 text-ink/65">({{ $booking->bookingSeats->map(fn($bs) => $bs->seat->seat_number)->join(', ') }})</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-mist font-bold text-[10px]">{{ strtoupper($booking->status) }}</span>
                            <a href="{{ route('admin.bookings.show', $booking) }}" class="text-maroon font-bold hover:underline">Detail →</a>
                        </div>
                    </div>
                @empty
                    <p class="text-ink/60">Belum ada pemesanan pada jadwal ini.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection

@if ($schedule->status === 'scheduled')
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const qrHolder = document.getElementById('schedule-checkin-qr-holder');
                if (!qrHolder) return;

                const qrPayload = @json($schedule->checkInToken());

                if (typeof qrcode === 'function') {
                    const qr = qrcode(0, 'M');
                    qr.addData(qrPayload);
                    qr.make();
                    const count = qr.getModuleCount();
                    const margin = 2;
                    const size = count + margin * 2;
                    let pathData = '';
                    for (let r = 0; r < count; r++) {
                        for (let c = 0; c < count; c++) {
                            if (qr.isDark(r, c)) {
                                pathData += `M${c + margin},${r + margin}h1v1h-1z`;
                            }
                        }
                    }

                    const svgNs = 'http://www.w3.org/2000/svg';
                    const svg = document.createElementNS(svgNs, 'svg');
                    svg.setAttribute('class', 'w-44 h-44');
                    svg.setAttribute('viewBox', `0 0 ${size} ${size}`);
                    svg.setAttribute('shape-rendering', 'crispEdges');
                    svg.setAttribute('role', 'img');
                    svg.setAttribute('aria-label', 'QR Check-in Kendaraan');

                    const rect = document.createElementNS(svgNs, 'rect');
                    rect.setAttribute('width', String(size));
                    rect.setAttribute('height', String(size));
                    rect.setAttribute('fill', '#ffffff');

                    const path = document.createElementNS(svgNs, 'path');
                    path.setAttribute('d', pathData);
                    path.setAttribute('fill', '#321B1E');

                    svg.appendChild(rect);
                    svg.appendChild(path);
                    qrHolder.replaceChildren(svg);
                } else {
                    const fallback = document.createElement('span');
                    fallback.className = 'text-xs font-semibold text-vred px-4 py-6';
                    fallback.textContent = 'QR tidak dapat dimuat.';
                    qrHolder.replaceChildren(fallback);
                }
            });
        </script>
    @endpush
@endif
