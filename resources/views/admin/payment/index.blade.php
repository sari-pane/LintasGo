<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F9F4E4]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Pembayaran - Admin LintasGo</title>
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
                    Admin Panel
                </span>
            </div>
            <div class="flex items-center space-x-4 text-xs font-semibold">
                <a href="{{ route('admin.checkin.index') }}" class="text-[#7A1B2D] hover:underline">Pos Check-in</a>
                <a href="{{ route('admin.manifest.index') }}" class="text-[#7A1B2D] hover:underline">Manifest Armada</a>
                <a href="{{ url('/') }}" class="text-[#321B1E]/70 hover:text-[#7A1B2D]">&larr; Beranda</a>
            </div>
        </div>
    </header>

    <main class="retro-container py-8">

        {{-- Pesan Flash --}}
        @if (session('success'))
            <div class="mb-6 rounded-2xl bg-[#D4E4EC] border-2 border-[#86A5BD] p-4 text-[#321B1E] flex items-start gap-3 shadow-xs">
                <svg class="w-5 h-5 text-[#7A1B2D] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-sm font-semibold">{{ session('success') }}</div>
            </div>
        @endif

        @if (session('error'))
            <div class="mb-6 rounded-2xl bg-[#A3243C]/10 border-2 border-[#A3243C] p-4 text-[#7A1B2D] flex items-start gap-3 shadow-xs">
                <svg class="w-5 h-5 text-[#A3243C] shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="text-sm font-semibold">{{ session('error') }}</div>
            </div>
        @endif

        {{-- Header Halaman --}}
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-black text-[#7A1B2D] tracking-tight" style="font-family: Georgia, serif;">
                    Verifikasi Pembayaran Tiket
                </h1>
                <p class="text-xs text-[#321B1E]/70 mt-1">Periksa bukti transaksi transfer bank atau QRIS dan setujui untuk menerbitkan E-Ticket resmi.</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#7A1B2D] text-[#F9F4E4] border border-[#C78F76]">
                    {{ $counts['pending_verification'] ?? 0 }} Perlu Ditinjau
                </span>
            </div>
        </div>

        {{-- Tab Filter Status --}}
        <div class="mb-6 border-b-2 border-[#C78F76]/40">
            <nav class="flex space-x-6 overflow-x-auto">
                <a href="{{ route('admin.payments.index') }}"
                   class="pb-3 text-xs font-bold transition flex items-center gap-2 {{ empty($status) ? 'border-b-2 border-[#7A1B2D] text-[#7A1B2D]' : 'text-[#321B1E]/70 hover:text-[#7A1B2D]' }}">
                    <span>Semua Transaksi</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] {{ empty($status) ? 'bg-[#7A1B2D] text-[#F9F4E4]' : 'bg-[#D4E4EC] text-[#321B1E]' }}">
                        {{ $counts['all'] ?? 0 }}
                    </span>
                </a>

                <a href="{{ route('admin.payments.index', ['status' => 'pending_verification']) }}"
                   class="pb-3 text-xs font-bold transition flex items-center gap-2 {{ $status === 'pending_verification' ? 'border-b-2 border-[#7A1B2D] text-[#7A1B2D]' : 'text-[#321B1E]/70 hover:text-[#7A1B2D]' }}">
                    <span>Menunggu Verifikasi</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] {{ $status === 'pending_verification' ? 'bg-[#7A1B2D] text-[#F9F4E4]' : 'bg-[#D4E4EC] text-[#321B1E]' }}">
                        {{ $counts['pending_verification'] ?? 0 }}
                    </span>
                </a>

                <a href="{{ route('admin.payments.index', ['status' => 'verified']) }}"
                   class="pb-3 text-xs font-bold transition flex items-center gap-2 {{ $status === 'verified' ? 'border-b-2 border-[#7A1B2D] text-[#7A1B2D]' : 'text-[#321B1E]/70 hover:text-[#7A1B2D]' }}">
                    <span>Terverifikasi</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] {{ $status === 'verified' ? 'bg-[#7A1B2D] text-[#F9F4E4]' : 'bg-[#D4E4EC] text-[#321B1E]' }}">
                        {{ $counts['verified'] ?? 0 }}
                    </span>
                </a>

                <a href="{{ route('admin.payments.index', ['status' => 'rejected']) }}"
                   class="pb-3 text-xs font-bold transition flex items-center gap-2 {{ $status === 'rejected' ? 'border-b-2 border-[#7A1B2D] text-[#7A1B2D]' : 'text-[#321B1E]/70 hover:text-[#7A1B2D]' }}">
                    <span>Ditolak</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] {{ $status === 'rejected' ? 'bg-[#A3243C] text-white' : 'bg-[#D4E4EC] text-[#321B1E]' }}">
                        {{ $counts['rejected'] ?? 0 }}
                    </span>
                </a>
            </nav>
        </div>

        {{-- Tabel Daftar Pembayaran --}}
        <div class="bg-white border-2 border-[#C78F76] rounded-3xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#F9F4E4] border-b-2 border-[#C78F76]/40 text-[#7A1B2D] font-bold uppercase tracking-wider">
                            <th class="py-3.5 px-4">Pemesanan</th>
                            <th class="py-3.5 px-4">Penumpang</th>
                            <th class="py-3.5 px-4">Rute & Jadwal</th>
                            <th class="py-3.5 px-4">Kursi</th>
                            <th class="py-3.5 px-4">Nominal</th>
                            <th class="py-3.5 px-4 text-center">Bukti Bayar</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4 text-right">Aksi Verifikasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#C78F76]/30">
                        @forelse ($payments as $payment)
                            <tr class="hover:bg-[#F9F4E4]/40 transition">
                                <td class="py-3.5 px-4 align-top">
                                    <div class="font-mono font-bold text-[#7A1B2D]">
                                        {{ $payment->booking->booking_code ?? '-' }}
                                    </div>
                                    <div class="text-[10px] text-[#321B1E]/60 mt-0.5">
                                        Percobaan #{{ $payment->attempt_number }} &bull; {{ $payment->created_at ? $payment->created_at->format('d/m/Y H:i') : '-' }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <div class="font-bold text-[#321B1E]">
                                        {{ $payment->booking->user->name ?? 'Pengguna' }}
                                    </div>
                                    <div class="text-[10px] text-[#321B1E]/70 font-mono">
                                        {{ $payment->booking->user->email ?? '-' }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <div class="font-bold text-[#321B1E]">
                                        {{ $payment->booking->schedule->route->origin ?? 'Asal' }} &rarr; {{ $payment->booking->schedule->route->destination ?? 'Tujuan' }}
                                    </div>
                                    <div class="text-[10px] text-[#7A1B2D] font-semibold mt-0.5">
                                        {{ $payment->booking->schedule->departure_time ? $payment->booking->schedule->departure_time->format('d M, H:i') : '-' }} WIB
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <div class="flex flex-wrap gap-1 max-w-[120px]">
                                        @forelse ($payment->booking->bookingSeats as $bs)
                                            <span class="inline-block px-1.5 py-0.5 rounded bg-[#D4E4EC] text-[#7A1B2D] font-mono font-bold text-[10px] border border-[#86A5BD]">
                                                {{ $bs->seat->seat_number ?? '-' }}
                                            </span>
                                        @empty
                                            <span class="text-slate-400">-</span>
                                        @endforelse
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    <div class="font-mono font-bold text-[#7A1B2D]">
                                        Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                    </div>
                                    <div class="text-[10px] text-[#321B1E]/60">
                                        {{ $payment->payment_method === 'qris_manual' ? 'QRIS' : 'Transfer Bank' }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 align-top text-center">
                                    @if ($payment->proof_path)
                                        <a href="{{ route('admin.payments.proof', $payment) }}" target="_blank"
                                           class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-xs font-bold text-[#7A1B2D] bg-[#D4E4EC] hover:bg-[#86A5BD]/40 border border-[#86A5BD] transition">
                                            Buka Berkas
                                        </a>
                                    @else
                                        <span class="text-slate-400 italic text-[11px]">Kosong</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 align-top">
                                    @if ($payment->status === 'pending_verification')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#D4E4EC] text-[#321B1E] border border-[#86A5BD]">
                                            Menunggu Verifikasi
                                        </span>
                                    @elseif ($payment->status === 'verified')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#7A1B2D] text-white">
                                            Terverifikasi
                                        </span>
                                    @elseif ($payment->status === 'rejected')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#A3243C] text-white">
                                            Ditolak
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 align-top text-right">
                                    @if ($payment->status === 'pending_verification')
                                        <div class="flex items-center justify-end gap-1.5">
                                            <form action="{{ route('admin.payments.verify', $payment) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin menyetujui pembayaran ini? E-Ticket resmi akan langsung diterbitkan.')">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-[#7A1B2D] hover:bg-[#A3243C] transition shadow-xs">
                                                    Setujui
                                                </button>
                                            </form>

                                            <button type="button"
                                                    onclick="openRejectModal('{{ route('admin.payments.verify', $payment) }}', '{{ $payment->booking->booking_code ?? '' }}', '{{ $payment->attempt_number }}')"
                                                    class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-[#A3243C] border border-[#A3243C] hover:bg-[#A3243C]/10 transition">
                                                Tolak
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-[11px] text-[#321B1E]/50 italic">Selesai</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-10 text-slate-400 text-xs">
                                    Tidak ada catatan pembayaran pada filter ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($payments->hasPages())
                <div class="px-6 py-4 border-t-2 border-[#C78F76]/40 bg-[#F9F4E4]/40">
                    {{ $payments->links() }}
                </div>
            @endif
        </div>

    </main>

    {{-- Modal Tolak Pembayaran --}}
    <div id="reject-modal" class="fixed inset-0 z-50 hidden bg-[#321B1E]/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl border-2 border-[#A3243C] shadow-2xl max-w-md w-full overflow-hidden">
            <div class="p-6 border-b border-[#C78F76]/40 bg-[#F9F4E4]">
                <h3 class="font-bold text-lg text-[#7A1B2D]" style="font-family: Georgia, serif;">Tolak Bukti Pembayaran</h3>
                <p id="modal-subtitle" class="text-xs text-[#321B1E]/70 mt-0.5">Pemesanan #</p>
            </div>

            <form id="reject-form" method="POST" action="" class="p-6 space-y-4">
                @csrf
                @method('PATCH')
                <input type="hidden" name="action" value="reject">

                <div>
                    <label for="rejection_reason" class="block text-xs font-bold uppercase tracking-wider text-[#7A1B2D] mb-1">
                        Alasan Penolakan <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="rejection_reason" name="rejection_reason" rows="3" required
                              placeholder="Contoh: Bukti transfer buram / nominal kurang / nomor rekening salah"
                              class="w-full text-xs rounded-xl border border-[#C78F76] p-3 text-[#321B1E] focus:outline-hidden focus:ring-2 focus:ring-[#7A1B2D]"></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="button" onclick="closeRejectModal()"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-[#321B1E]/70 hover:bg-[#F9F4E4]">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-[#A3243C] hover:bg-[#7A1B2D] transition shadow-xs">
                        Konfirmasi Tolak
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openRejectModal(actionUrl, bookingCode, attemptNumber) {
            const modal = document.getElementById('reject-modal');
            const form = document.getElementById('reject-form');
            const subtitle = document.getElementById('modal-subtitle');
            const textarea = document.getElementById('rejection_reason');

            form.action = actionUrl;
            subtitle.innerText = 'Pemesanan #' + bookingCode + ' (Percobaan #' + attemptNumber + ')';
            textarea.value = '';
            modal.classList.remove('hidden');
            setTimeout(() => textarea.focus(), 100);
        }

        function closeRejectModal() {
            document.getElementById('reject-modal').classList.add('hidden');
        }
    </script>
</body>
</html>
