@extends('layouts.passenger', [
    'title' => 'Jadwal Keberangkatan — LintasGo',
    'backdropPhoto' => 'https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?auto=format&fit=crop&w=1800&q=80',
])

@section('header-greeting', 'Cari & Pilih Jadwal Travel')
@section('header-subtext', 'Pilih rute tujuan dan tanggal keberangkatan, lalu lanjutkan memilih kursi di kabin.')

@section('main-content')
    <section class="rounded-3xl bg-white/50 backdrop-blur-md p-6 border border-white/45 shadow-sm">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-gold">Pencarian Jadwal</span>
                <h2 class="font-display text-2xl text-ink">Filter Rute & Tanggal</h2>
            </div>
            @if (!empty($selectedOrigin) || !empty($selectedDestination) || !empty($selectedDate))
                <a href="{{ route('jadwal.index') }}" class="px-3.5 py-1.5 rounded-full bg-cream border border-gold/40 text-xs font-semibold text-ink hover:border-maroon transition">
                    Reset Filter
                </a>
            @endif
        </div>

        <form action="{{ route('passenger.schedules.search') }}" method="GET" id="schedule-search-form" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end text-xs">
            <div>
                <label for="origin" class="block font-semibold text-ink mb-1.5">Kota Asal</label>
                <select id="origin" name="origin" required class="w-full rounded-2xl border @error('origin') border-vred @else border-gold/40 @enderror bg-white px-4 py-3 text-sm text-ink focus:border-maroon focus:outline-none">
                    <option value="">Pilih kota asal</option>
                    @foreach ($origins as $origin)
                        <option value="{{ $origin }}" @selected(old('origin', $selectedOrigin) == $origin)>{{ $origin }}</option>
                    @endforeach
                </select>
                @error('origin')
                    <p class="mt-1 text-xs text-vred">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="destination" class="block font-semibold text-ink mb-1.5">Kota Tujuan</label>
                <select id="destination" name="destination" required class="w-full rounded-2xl border @error('destination') border-vred @else border-gold/40 @enderror bg-white px-4 py-3 text-sm text-ink focus:border-maroon focus:outline-none">
                    <option value="">Pilih kota tujuan</option>
                    @foreach ($destinations as $destination)
                        <option value="{{ $destination }}" @selected(old('destination', $selectedDestination) == $destination)>{{ $destination }}</option>
                    @endforeach
                </select>
                @error('destination')
                    <p class="mt-1 text-xs text-vred">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="date" class="block font-semibold text-ink mb-1.5">Tanggal Berangkat</label>
                <input
                    type="date"
                    id="date"
                    name="date"
                    value="{{ old('date', $selectedDate ?: now('Asia/Jakarta')->toDateString()) }}"
                    min="{{ now('Asia/Jakarta')->toDateString() }}"
                    required
                    class="w-full rounded-2xl border @error('date') border-vred @else border-gold/40 @enderror bg-white px-4 py-3 text-sm text-ink focus:border-maroon focus:outline-none"
                >
                @error('date')
                    <p class="mt-1 text-xs text-vred">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <button type="submit" id="btn-search-schedules" class="w-full py-3.5 px-5 rounded-2xl bg-maroon hover:bg-vred text-cream font-semibold text-sm shadow-md transition cursor-pointer">
                    Cari Travel →
                </button>
            </div>
        </form>

        @if (isset($quickDates) && $quickDates->isNotEmpty())
            <div class="mt-4 pt-4 border-t border-gold/25 flex items-center gap-2 overflow-x-auto pb-1">
                <span class="text-[11px] font-semibold text-ink/60 shrink-0 mr-1">Cepat Pilih Tanggal:</span>
                @foreach ($quickDates as $qd)
                    <a href="{{ route('jadwal.index', array_filter(['origin' => $selectedOrigin, 'destination' => $selectedDestination, 'date' => $qd['iso']])) }}"
                       class="px-3 py-1.5 rounded-xl text-xs font-semibold shrink-0 transition border {{ $selectedDate === $qd['iso'] ? 'bg-maroon text-cream border-maroon' : 'bg-white/75 text-ink border-white/60 hover:border-maroon/50' }}">
                        {{ $qd['day_label'] }}, {{ $qd['date_label'] }}
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <section class="rounded-3xl bg-white/50 backdrop-blur-md p-5 sm:p-7 border border-white/45 shadow-sm">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-display text-2xl text-ink">Jadwal Perjalanan Tersedia</h2>
                @if ($selectedDate)
                    <p class="text-xs text-ink/70 mt-0.5">Menampilkan jadwal untuk tanggal {{ \Carbon\Carbon::parse($selectedDate)->locale('id')->isoFormat('dddd, D MMMM Y') }}</p>
                @endif
            </div>
            <span class="px-3.5 py-1.5 rounded-full bg-mist text-ink text-xs font-semibold border border-dusk/35">
                {{ $schedules->count() }} perjalanan ditemukan
            </span>
        </div>

        @if ($schedules->isEmpty())
            <div class="p-8 rounded-2xl bg-white/50 backdrop-blur-md border border-white/45 text-center space-y-2">
                <p class="font-display text-xl text-ink">Belum Ada Jadwal untuk Kriteria Ini</p>
                <p class="text-xs text-ink/70">Silakan pilih tanggal atau kombinasi rute lain, atau klik Reset Filter untuk melihat seluruh jadwal mendatang.</p>
            </div>
        @else
            <div class="space-y-4">
                @foreach ($schedules as $schedule)
                    @php
                        $totalSeats = $schedule->vehicle->total_seats ?? 0;
                        $availableSeats = max(0, $totalSeats - ($schedule->occupied_seats_count ?? 0));
                    @endphp
                    <article class="rounded-2xl bg-white/50 backdrop-blur-md p-5 border border-white/45 shadow-sm hover:bg-white/80 hover:border-maroon/50 transition flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex-1 space-y-2.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-3 py-1 rounded-full bg-mist/80 text-ink text-xs font-bold border border-dusk/30">
                                    {{ $schedule->vehicle->brand }}
                                </span>
                                <span class="font-mono text-xs text-ink/65">
                                    {{ $schedule->vehicle->plate_number }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $availableSeats > 0 ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-red-50 text-vred border border-vred/30' }}">
                                    {{ $availableSeats > 0 ? "Sisa {$availableSeats} dari {$totalSeats} Kursi" : 'Penuh' }}
                                </span>
                            </div>

                            <div class="flex items-center gap-4">
                                <div>
                                    <p class="font-display text-2xl text-ink">{{ $schedule->departure_time->format('H:i') }}</p>
                                    <p class="text-xs font-semibold text-ink/80">{{ $schedule->route->origin }}</p>
                                </div>

                                <div class="flex flex-col items-center px-2">
                                    <span class="text-[11px] text-ink/55">{{ $schedule->departure_time->locale('id')->isoFormat('D MMM Y') }}</span>
                                    <span class="text-maroon font-bold">→</span>
                                </div>

                                <div>
                                    <p class="font-display text-2xl text-maroon">{{ $schedule->arrival_time ? $schedule->arrival_time->format('H:i') : '-' }}</p>
                                    <p class="text-xs font-semibold text-ink/80">{{ $schedule->route->destination }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink/70">
                                <span>Sopir: <strong class="text-ink">{{ $schedule->driver->name ?? 'TBA' }}</strong></span>
                                @if ($schedule->vehicle->facility)
                                    <span>• {{ $schedule->vehicle->facility }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex sm:flex-col items-center sm:items-end justify-between gap-2 border-t sm:border-t-0 pt-3 sm:pt-0 border-cream">
                            <div class="sm:text-right">
                                <span class="text-[11px] text-ink/60 block">Harga per kursi</span>
                                <p class="font-display text-2xl text-maroon">Rp {{ number_format($schedule->price, 0, ',', '.') }}</p>
                            </div>

                            <a href="{{ route('jadwal.pesan', $schedule) }}"
                               class="px-5 py-2.5 rounded-xl bg-maroon hover:bg-vred text-cream text-xs font-semibold shadow-sm transition">
                                Pilih Kursi →
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        const searchForm = document.getElementById('schedule-search-form');
        const searchBtn = document.getElementById('btn-search-schedules');
        if (searchForm && searchBtn) {
            searchForm.addEventListener('submit', () => {
                searchBtn.disabled = true;
                searchBtn.textContent = 'Mencari Jadwal...';
            });
        }
    </script>
@endpush