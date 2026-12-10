@extends('layouts.admin')

@section('page-title', 'Antrean Verifikasi Pembayaran')
@section('page-subtitle', 'Periksa bukti transfer privat dan terbitkan E-Tiket dengan menyetujui pembayaran.')

@section('admin-content')
    <div class="soft-card rounded-[2.2rem] p-6 border-2 border-white/85">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            @php $curr = $status ?: 'all'; @endphp
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="{{ route('admin.payments.index') }}"
                   class="px-4 py-2 rounded-full font-bold flex items-center gap-1.5 transition {{ $curr === 'all' ? 'bg-maroon text-cream shadow' : 'bg-white text-ink border border-gold/30 hover:border-maroon/40' }}">
                    <span>Semua</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $curr === 'all' ? 'bg-cream/20 text-cream' : 'bg-cream text-maroon' }}">{{ $counts['all'] ?? 0 }}</span>
                </a>
                <a href="{{ route('admin.payments.index', ['status' => 'pending_verification']) }}"
                   class="px-4 py-2 rounded-full font-bold flex items-center gap-1.5 transition {{ $curr === 'pending_verification' ? 'bg-maroon text-cream shadow' : 'bg-white text-ink border border-gold/30 hover:border-maroon/40' }}">
                    <span>Menunggu Verifikasi</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $curr === 'pending_verification' ? 'bg-cream/20 text-cream' : 'bg-amber-100 text-amber-800' }}">{{ $counts['pending_verification'] ?? 0 }}</span>
                </a>
                <a href="{{ route('admin.payments.index', ['status' => 'verified']) }}"
                   class="px-4 py-2 rounded-full font-bold flex items-center gap-1.5 transition {{ $curr === 'verified' ? 'bg-maroon text-cream shadow' : 'bg-white text-ink border border-gold/30 hover:border-maroon/40' }}">
                    <span>Disetujui</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $curr === 'verified' ? 'bg-cream/20 text-cream' : 'bg-emerald-100 text-emerald-800' }}">{{ $counts['verified'] ?? 0 }}</span>
                </a>
                <a href="{{ route('admin.payments.index', ['status' => 'rejected']) }}"
                   class="px-4 py-2 rounded-full font-bold flex items-center gap-1.5 transition {{ $curr === 'rejected' ? 'bg-maroon text-cream shadow' : 'bg-white text-ink border border-gold/30 hover:border-maroon/40' }}">
                    <span>Ditolak</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] {{ $curr === 'rejected' ? 'bg-cream/20 text-cream' : 'bg-red-100 text-vred' }}">{{ $counts['rejected'] ?? 0 }}</span>
                </a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-gold/40 text-ink/60 uppercase text-[10px]">
                        <th class="py-3 px-2">Booking & Penumpang</th>
                        <th class="py-3 px-2">Rute & Kursi</th>
                        <th class="py-3 px-2">Metode & Percobaan</th>
                        <th class="py-3 px-2">Nominal</th>
                        <th class="py-3 px-2">Bukti</th>
                        <th class="py-3 px-2">Status</th>
                        <th class="py-3 px-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gold/20">
                    @forelse ($payments as $payment)
                        @php
                            $booking = $payment->booking;
                            $amountMismatch = $booking && abs((float) $payment->amount - (float) $booking->total_amount) > 0.01;
                        @endphp
                        <tr class="hover:bg-white/60 transition">
                            <td class="py-3 px-2">
                                <span class="font-mono font-bold text-maroon">{{ $booking->booking_code ?? '-' }}</span>
                                <p class="font-semibold text-ink">{{ $booking->user->name ?? 'Pengguna' }}</p>
                                <p class="text-[10px] text-ink/60">{{ $payment->created_at?->format('d/m/Y H:i') }} WIB</p>
                            </td>
                            <td class="py-3 px-2">
                                <p class="font-semibold text-ink">
                                    {{ $booking->schedule->route->origin ?? '-' }} → {{ $booking->schedule->route->destination ?? '-' }}
                                </p>
                                <div class="flex flex-wrap gap-1 mt-1">
                                    @foreach ($booking?->bookingSeats ?? [] as $bs)
                                        <span class="px-1.5 py-0.5 rounded bg-mist/70 text-ink font-mono text-[10px] font-bold">
                                            {{ $bs->seat->seat_number ?? '-' }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="py-3 px-2">
                                {{ $payment->payment_method === 'qris_manual' ? 'QRIS Manual' : 'Transfer Bank' }} (#{{ $payment->attempt_number }})
                            </td>
                            <td class="py-3 px-2">
                                <span class="font-bold {{ $amountMismatch ? 'text-vred' : 'text-maroon' }}">
                                    Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                </span>
                                @if ($amountMismatch)
                                    <span class="block text-[10px] font-bold text-vred">
                                        ⚠ Tagihan: Rp {{ number_format($booking->total_amount, 0, ',', '.') }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-2">
                                @if ($payment->proof_path)
                                    <a href="{{ route('admin.payments.proof', $payment) }}" target="_blank"
                                       class="inline-block px-2.5 py-1 rounded-lg bg-mist/60 hover:bg-mist text-ink font-bold text-[11px]">
                                        Lihat Berkas ↗
                                    </a>
                                @else
                                    <span class="text-ink/50 italic">Kosong</span>
                                @endif
                            </td>
                            <td class="py-3 px-2">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold {{ $payment->status === 'verified' ? 'bg-emerald-100 text-emerald-800' : ($payment->status === 'rejected' ? 'bg-red-100 text-vred' : 'bg-amber-100 text-amber-800') }}">
                                    {{ strtoupper(str_replace('_', ' ', $payment->status)) }}
                                </span>
                            </td>
                            <td class="py-3 px-2 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.payments.show', $payment) }}"
                                       class="px-3 py-1.5 rounded-xl bg-cream hover:bg-mist text-ink border border-gold/30 font-bold">
                                        Detail
                                    </a>
                                    @if ($payment->status === 'pending_verification')
                                        @if (! $amountMismatch)
                                            <form action="{{ route('admin.payments.verify', $payment) }}"
                                                  method="POST"
                                                  onsubmit="return confirmFormSubmission(this, 'Setujui pembayaran ini? E-Ticket resmi akan langsung diterbitkan.', 'Setujui Pembayaran', 'Ya, Setujui');">
                                                @csrf
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-maroon hover:bg-vred text-cream font-bold cursor-pointer">
                                                    Setujui
                                                </button>
                                            </form>
                                        @endif
                                        <button type="button"
                                                onclick="openRejectModal('{{ route('admin.payments.verify', $payment) }}', '{{ $booking->booking_code ?? '' }}', '{{ $payment->attempt_number }}')"
                                                class="px-3 py-1.5 rounded-xl bg-red-50 hover:bg-vred hover:text-cream text-vred font-bold cursor-pointer">
                                            Tolak
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-ink/60">
                                Tidak ada data pembayaran pada filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $payments->links() }}</div>
    </div>

    <div id="reject-modal" class="hidden fixed inset-0 z-50 bg-ink/50 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="soft-card rounded-[2rem] border-2 border-white max-w-md w-full p-6 shadow-2xl space-y-4">
            <div>
                <h3 class="font-display text-xl text-ink">Tolak Bukti Pembayaran</h3>
                <p id="modal-subtitle" class="text-xs text-ink/70 mt-0.5">Pemesanan #</p>
            </div>

            <form id="reject-form" method="POST" action="" class="space-y-4 text-xs">
                @csrf
                <input type="hidden" name="action" value="reject">

                <div>
                    <label for="rejection_reason" class="block font-semibold text-ink mb-1">
                        Alasan Penolakan <span class="text-vred">*</span>
                    </label>
                    <textarea id="rejection_reason" name="rejection_reason" rows="3" required
                              placeholder="Contoh: Nominal kurang / bukti transfer tidak terbaca"
                              class="w-full rounded-2xl border border-gold/40 bg-white p-3 text-ink focus:outline-none focus:border-maroon"></textarea>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button type="button" onclick="closeRejectModal()"
                            class="px-4 py-2 rounded-xl bg-white border border-gold/30 font-bold text-ink cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-vred hover:bg-maroon text-cream font-bold cursor-pointer">
                        Konfirmasi Tolak
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function openRejectModal(actionUrl, bookingCode, attemptNumber) {
            const modal = document.getElementById('reject-modal');
            const form = document.getElementById('reject-form');
            const subtitle = document.getElementById('modal-subtitle');
            const textarea = document.getElementById('rejection_reason');

            form.action = actionUrl;
            subtitle.textContent = `Pemesanan #${bookingCode} (Percobaan #${attemptNumber})`;
            textarea.value = '';
            modal.classList.remove('hidden');
            setTimeout(() => textarea.focus(), 100);
        }

        function closeRejectModal() {
            document.getElementById('reject-modal').classList.add('hidden');
        }
    </script>
@endpush
