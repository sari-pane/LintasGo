@extends('layouts.passenger', [
    'title' => 'Pembayaran Pemesanan ' . $booking->booking_code . ' — LintasGo',
    'backdropPhoto' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=1800&q=80',
])

@section('header-greeting', 'Pembayaran Tiket Travel')
@section('header-subtext', 'Kode Booking ' . $booking->booking_code . ' • Total Tagihan Rp ' . number_format($booking->total_amount, 0, ',', '.'))

@section('main-content')
    @php
        $latestRejected = $booking->payments->firstWhere('status', 'rejected');
        $hasQris = $qrisAccount && $qrisPayload;
        $hasBank = $bankAccounts->isNotEmpty();
        $selectedMethod = old('payment_method', $hasQris ? 'qris_manual' : 'bank_transfer_manual');
        $selectedAccountId = (int) old('payment_account_id', $bankAccounts->first()?->id);
    @endphp

    <div class="flex items-center justify-between flex-wrap gap-2">
        <a href="{{ route('pemesanan.show', $booking) }}" class="btn btn-ghost">← Kembali ke Detail Pemesanan</a>
        <span id="payment-deadline-badge" class="soft-card px-4 py-2 rounded-full text-xs font-bold text-maroon">
            Batas Waktu: {{ $booking->payment_deadline->locale('id')->isoFormat('D MMM Y • HH:mm') }} WIB
        </span>
    </div>

    @if ($latestRejected && $booking->status === 'pending')
        <div class="panel-sm p-4 bg-red-50 border border-vred/40 text-xs text-vred space-y-1">
            <p class="font-bold">Bukti Pembayaran Sebelumnya (Percobaan #{{ $latestRejected->attempt_number }}) Ditolak Admin</p>
            <p>Alasan: <strong>{{ $latestRejected->rejection_reason ?? 'Bukti tidak valid' }}</strong>. Silakan unggah ulang bukti pembayaran yang benar sebelum batas waktu berakhir.</p>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-6 soft-card panel p-6 border border-white space-y-4">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-gold">Instruksi Pembayaran Manual</span>
                <h2 class="font-display text-2xl text-ink">Pilih Metode Transfer</h2>
            </div>

            @if ($hasQris)
                <div class="p-4 panel-sm bg-white border border-gold/35 flex flex-col sm:flex-row items-center gap-4">
                    <div class="shrink-0">
                        <x-ui.qr-code :value="$qrisPayload" :size="176" :label="'QRIS pembayaran ' . $booking->booking_code" />
                    </div>
                    <div class="text-xs space-y-1.5">
                        <span class="badge badge-brand">{{ $qrisAccount->provider_name }}</span>
                        <p class="font-bold text-ink text-sm pt-1">{{ $qrisAccount->account_name }}</p>
                        <p class="text-ink/70">NMID: <span class="font-mono">{{ $qrisAccount->account_number }}</span></p>
                        <p class="text-ink/70">Nominal <strong class="text-maroon">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong> dan kode <span class="font-mono">{{ $booking->booking_code }}</span> sudah tertanam di QR ini.</p>
                        <p class="text-ink/60">Scan menggunakan aplikasi e-wallet atau mobile banking Anda.</p>
                        @if ($qrisAccount->instructions)
                            <p class="text-ink/70 italic">{{ $qrisAccount->instructions }}</p>
                        @endif
                    </div>
                </div>
            @endif

            @if ($hasBank)
                <div class="p-4 panel-sm bg-white border border-gold/35 text-xs space-y-2">
                    <span class="font-bold text-maroon block">Rekening Transfer Bank Manual</span>
                    @foreach ($bankAccounts as $bank)
                        <div class="flex items-center justify-between gap-3 py-1.5 {{ ! $loop->last ? 'border-b border-cream' : '' }}">
                            <div>
                                <span class="text-ink/70 block">Bank {{ $bank->provider_name }}</span>
                                <span class="font-mono font-bold text-ink">{{ $bank->account_number }}</span>
                                <span class="block text-ink/60">a.n. {{ $bank->account_name }}</span>
                                @if ($bank->instructions)
                                    <span class="block text-ink/60 italic">{{ $bank->instructions }}</span>
                                @endif
                            </div>
                            <button type="button" class="btn btn-ghost btn-sm shrink-0" data-copy="{{ preg_replace('/[^0-9]/', '', $bank->account_number) }}">Salin</button>
                        </div>
                    @endforeach
                </div>
            @endif

            @unless ($hasQris || $hasBank)
                <div class="panel-sm p-4 bg-mist/60 border border-dusk/40 text-xs text-ink">
                    Metode pembayaran belum tersedia. Silakan hubungi admin LintasGo untuk menyelesaikan pemesanan ini.
                </div>
            @endunless

            <div class="p-4 panel-sm bg-cream border border-gold/35 flex items-center justify-between">
                <span class="text-xs font-semibold text-ink/75">Nominal yang Harus Dibayar</span>
                <span class="font-display text-2xl text-maroon">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</span>
            </div>
        </div>

        <div class="lg:col-span-6 soft-card panel p-6 border border-white space-y-4">
            <div>
                <span class="text-[11px] font-bold uppercase tracking-wider text-maroon">Konfirmasi Pembayaran</span>
                <h3 class="font-display text-2xl text-ink">Unggah Bukti Pembayaran</h3>
            </div>

            @if ($booking->status !== 'pending')
                <div class="p-4 panel-sm bg-mist/60 border border-dusk/40 text-xs text-ink space-y-2">
                    <p class="font-bold">Status Pemesanan: {{ strtoupper(str_replace('_', ' ', $booking->status)) }}</p>
                    <p>Pengunggahan bukti hanya tersedia saat pemesanan berstatus <strong>pending</strong> sebelum batas waktu berakhir.</p>
                    <a href="{{ route('pemesanan.show', $booking) }}" class="btn btn-primary">Lihat Detail Pemesanan</a>
                </div>
            @elseif (! ($hasQris || $hasBank))
                <div class="p-4 panel-sm bg-mist/60 border border-dusk/40 text-xs text-ink">
                    Formulir dinonaktifkan karena belum ada metode pembayaran aktif.
                </div>
            @else
                <form method="POST" action="{{ route('pemesanan.bayar.store', $booking) }}" enctype="multipart/form-data" id="payment-upload-form" class="space-y-4 text-xs">
                    @csrf

                    <div>
                        <span class="field-label">Metode Pembayaran</span>
                        <div class="grid grid-cols-2 gap-2.5">
                            @if ($hasQris)
                                <label class="p-3 panel-sm bg-white border border-gold/40 flex items-center gap-2 cursor-pointer has-[:checked]:border-maroon has-[:checked]:bg-maroon/5">
                                    <input type="radio" name="payment_method" value="qris_manual" @checked($selectedMethod === 'qris_manual') class="text-maroon focus:ring-maroon">
                                    <span class="font-bold text-ink">QRIS Manual</span>
                                </label>
                            @endif
                            @if ($hasBank)
                                <label class="p-3 panel-sm bg-white border border-gold/40 flex items-center gap-2 cursor-pointer has-[:checked]:border-maroon has-[:checked]:bg-maroon/5">
                                    <input type="radio" name="payment_method" value="bank_transfer_manual" @checked($selectedMethod === 'bank_transfer_manual') class="text-maroon focus:ring-maroon">
                                    <span class="font-bold text-ink">Transfer Bank</span>
                                </label>
                            @endif
                        </div>
                        @error('payment_method')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    @if ($hasBank)
                        <div id="bank-account-picker" class="{{ $selectedMethod === 'bank_transfer_manual' ? '' : 'hidden' }}">
                            <span class="field-label">Rekening Tujuan Transfer</span>
                            <div class="space-y-2">
                                @foreach ($bankAccounts as $bank)
                                    <label class="p-3 panel-sm bg-white border border-gold/40 flex items-center gap-2.5 cursor-pointer has-[:checked]:border-maroon has-[:checked]:bg-maroon/5">
                                        <input type="radio" name="payment_account_id" value="{{ $bank->id }}" @checked($selectedAccountId === $bank->id) class="text-maroon focus:ring-maroon">
                                        <span class="font-bold text-ink">{{ $bank->provider_name }}</span>
                                        <span class="font-mono text-ink/70">{{ $bank->account_number }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('payment_account_id')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <div>
                        <label for="amount" class="field-label">Nominal Transfer (Rp)</label>
                        <input type="number" id="amount" name="amount" value="{{ old('amount', (int) $booking->total_amount) }}" required min="1" class="field-input font-bold @error('amount') is-invalid @enderror">
                        @error('amount')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="proof_file" class="field-label">Berkas Bukti Pembayaran (JPG, PNG, PDF • Maks 2 MB)</label>
                        <input type="file" id="proof_file" name="proof_file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" required class="field-input file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:bg-maroon file:text-cream file:font-semibold cursor-pointer @error('proof_file') is-invalid @enderror">
                        <p id="proof-client-error" class="field-error hidden"></p>
                        <div id="proof-preview-wrap" class="hidden mt-3 p-3 panel-sm bg-white border border-gold/30">
                            <p id="proof-file-name" class="font-semibold text-ink mb-2"></p>
                            <img id="proof-preview-img" src="" alt="Pratinjau bukti bayar" class="hidden max-h-48 rounded-xl border border-gold/25 object-contain">
                        </div>
                        @error('proof_file')
                            <p class="field-error">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" id="btn-submit-payment" class="btn btn-primary btn-block">
                        Kirim Bukti Pembayaran →
                    </button>
                </form>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        const deadlineMs = {{ $booking->payment_deadline->getTimestampMs() }};
        const badgeEl = document.getElementById('payment-deadline-badge');
        if (badgeEl && {{ $booking->status === 'pending' ? 'true' : 'false' }}) {
            const updateCountdown = () => {
                const diffSec = Math.floor((deadlineMs - Date.now()) / 1000);
                if (diffSec <= 0) {
                    badgeEl.textContent = 'Batas waktu pembayaran telah berakhir';
                    badgeEl.classList.add('text-vred');
                    return;
                }
                const mins = Math.floor(diffSec / 60);
                const secs = diffSec % 60;
                badgeEl.textContent = `Sisa Waktu Bayar: ${mins}m ${String(secs).padStart(2, '0')}d`;
            };
            updateCountdown();
            setInterval(updateCountdown, 1000);
        }

        document.querySelectorAll('[data-copy]').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const original = btn.textContent;
                try {
                    await navigator.clipboard.writeText(btn.dataset.copy);
                    btn.textContent = 'Tersalin ✓';
                } catch (e) {
                    btn.textContent = 'Gagal menyalin';
                }
                setTimeout(() => { btn.textContent = original; }, 1500);
            });
        });

        const bankPicker = document.getElementById('bank-account-picker');
        document.querySelectorAll('input[name="payment_method"]').forEach((radio) => {
            radio.addEventListener('change', () => {
                if (bankPicker) {
                    bankPicker.classList.toggle('hidden', radio.value !== 'bank_transfer_manual' || !radio.checked);
                }
            });
        });

        const fileInput = document.getElementById('proof_file');
        const previewWrap = document.getElementById('proof-preview-wrap');
        const previewName = document.getElementById('proof-file-name');
        const previewImg = document.getElementById('proof-preview-img');
        const clientError = document.getElementById('proof-client-error');
        const maxFileBytes = 2 * 1024 * 1024; // 2 MB
        const allowedMimeTypes = ['image/jpeg', 'image/png', 'application/pdf'];

        if (fileInput && previewWrap) {
            fileInput.addEventListener('change', () => {
                const file = fileInput.files && fileInput.files[0];
                if (clientError) {
                    clientError.classList.add('hidden');
                    clientError.textContent = '';
                }

                if (!file) {
                    previewWrap.classList.add('hidden');
                    return;
                }

                if (!allowedMimeTypes.includes(file.type)) {
                    fileInput.value = '';
                    previewWrap.classList.add('hidden');
                    if (clientError) {
                        clientError.textContent = 'Format file harus berupa JPG, PNG, atau PDF.';
                        clientError.classList.remove('hidden');
                    }
                    return;
                }

                if (file.size > maxFileBytes) {
                    fileInput.value = '';
                    previewWrap.classList.add('hidden');
                    if (clientError) {
                        clientError.textContent = 'Ukuran file melebihi batas maksimal 2 MB.';
                        clientError.classList.remove('hidden');
                    }
                    return;
                }

                previewWrap.classList.remove('hidden');
                previewName.textContent = `File terpilih: ${file.name} (${(file.size / 1024).toFixed(1)} KB)`;
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = (ev) => {
                        previewImg.src = ev.target.result;
                        previewImg.classList.remove('hidden');
                    };
                    reader.readAsDataURL(file);
                } else {
                    previewImg.classList.add('hidden');
                }
            });
        }

        const payForm = document.getElementById('payment-upload-form');
        const payBtn = document.getElementById('btn-submit-payment');
        if (payForm && payBtn) {
            payForm.addEventListener('submit', () => {
                payBtn.disabled = true;
                payBtn.textContent = 'Mengunggah Bukti...';
            });
        }
    </script>
@endpush