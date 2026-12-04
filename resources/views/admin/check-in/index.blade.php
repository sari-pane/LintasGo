@extends('layouts.admin')

@section('page-title', 'Pos Check-In Tiket & QR Code')
@section('page-subtitle', 'Pindai QR code boarding pass penumpang atau masukkan kode tiket secara manual.')

@section('admin-content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- KOLOM KIRI: PEMINDAI KAMERA & INPUT MANUAL (7 KOLOM) -->
        <div class="lg:col-span-7 space-y-5">
            <!-- Box Kamera QR -->
            <div class="soft-card rounded-[2.2rem] border-2 border-white/85 overflow-hidden">
                <div class="p-5 border-b border-gold/25 flex items-center justify-between gap-3">
                    <h2 class="font-display text-lg text-ink">Pemindai QR Code Kamera</h2>
                    <div class="flex items-center gap-2">
                        <button type="button" id="start-scan-btn" onclick="startScanner()"
                                class="px-4 py-2 rounded-full bg-maroon hover:bg-vred text-cream font-bold text-xs shadow transition cursor-pointer">
                            Aktifkan Kamera
                        </button>
                        <button type="button" id="stop-scan-btn" onclick="stopScanner()"
                                class="hidden px-4 py-2 rounded-full bg-ink text-cream font-bold text-xs cursor-pointer">
                            Matikan Kamera
                        </button>
                    </div>
                </div>

                <div class="p-5">
                    <div id="reader-wrapper" class="relative rounded-2xl overflow-hidden bg-ink flex items-center justify-center min-h-[240px] border border-gold/40">
                        <div id="reader" class="w-full"></div>
                        <div id="scanner-placeholder" class="absolute inset-0 flex flex-col items-center justify-center text-center p-6 text-cream/80">
                            <svg class="w-12 h-12 mx-auto mb-2 text-gold" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <p class="text-xs font-semibold">Kamera non-aktif. Klik "Aktifkan Kamera" di atas untuk memindai boarding pass.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Box Input Manual -->
            <div class="soft-card rounded-[2.2rem] p-6 border-2 border-white/85 space-y-3">
                <h2 class="font-display text-lg text-ink">Input Kode Tiket / QR Identifier Manual</h2>
                <form id="checkin-form" method="POST" action="{{ route('admin.checkin.process') }}" onsubmit="submitCheckin(event)" class="space-y-3">
                    @csrf
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input type="text" id="code-input" name="identifier" value="{{ old('identifier') }}" autofocus required
                               placeholder="Ketik kode tiket (misal: TIX-261202-ABCD) atau QR hash..."
                               class="flex-1 font-mono text-sm rounded-2xl border border-gold/40 bg-white px-4 py-3 text-ink focus:outline-none focus:border-maroon">
                        <button type="submit" id="btn-submit-code"
                                class="px-6 py-3 rounded-2xl bg-maroon hover:bg-vred text-cream font-bold text-xs shadow transition cursor-pointer">
                            Check-In
                        </button>
                    </div>
                </form>
            </div>

            <!-- Hasil Validasi Instan -->
            <div id="result-box" class="hidden rounded-[2rem] p-6 transition duration-200 shadow-sm border-2">
                <div class="flex items-start gap-4">
                    <div id="result-icon-container" class="w-10 h-10 rounded-full flex items-center justify-center shrink-0"></div>
                    <div class="flex-1">
                        <h3 id="result-title" class="font-display text-lg"></h3>
                        <p id="result-message" class="text-xs mt-1 leading-relaxed font-medium"></p>

                        <div id="result-details" class="hidden mt-4 pt-4 border-t border-gold/30 grid grid-cols-2 gap-3 text-xs">
                            <div>
                                <span class="text-ink/60 block font-semibold">Penumpang:</span>
                                <strong id="detail-passenger" class="text-ink font-bold"></strong>
                            </div>
                            <div>
                                <span class="text-ink/60 block font-semibold">Nomor Kursi:</span>
                                <span id="detail-seat" class="font-mono font-black text-maroon bg-mist/60 px-2 py-0.5 rounded"></span>
                            </div>
                            <div>
                                <span class="text-ink/60 block font-semibold">Rute:</span>
                                <strong id="detail-route" class="text-ink"></strong>
                            </div>
                            <div>
                                <span class="text-ink/60 block font-semibold">Kode Tiket:</span>
                                <span id="detail-time" class="text-maroon font-mono font-bold"></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- KOLOM KANAN: RIWAYAT CHECK-IN HARI INI (5 KOLOM) -->
        <div class="lg:col-span-5 space-y-5">
            <div class="soft-card rounded-[2.2rem] border-2 border-white/85 overflow-hidden">
                <div class="p-5 border-b border-gold/25 flex items-center justify-between">
                    <div>
                        <h2 class="font-display text-lg text-ink">Riwayat Check-In Hari Ini</h2>
                        <p class="text-[11px] text-ink/60">{{ now('Asia/Jakarta')->locale('id')->isoFormat('D MMMM Y') }}</p>
                    </div>
                    <span id="recent-count" class="px-3 py-1 rounded-full text-xs font-bold bg-maroon text-cream">
                        {{ $recentCheckIns->count() }} Berhasil
                    </span>
                </div>

                <div id="recent-list" class="divide-y divide-gold/20 max-h-[500px] overflow-y-auto">
                    @forelse ($recentCheckIns as $item)
                        <div class="p-4 hover:bg-white/60 transition text-xs flex items-center justify-between gap-2">
                            <div class="space-y-0.5">
                                <div class="font-bold text-ink">
                                    {{ $item->bookingSeat->passenger_name ?? '-' }}
                                </div>
                                <div class="text-[11px] font-mono text-maroon font-semibold">
                                    {{ $item->ticket_code }}
                                </div>
                                <div class="text-[10px] text-ink/60">
                                    {{ $item->bookingSeat->booking->schedule->route->origin ?? '' }} → {{ $item->bookingSeat->booking->schedule->route->destination ?? '' }}
                                </div>
                            </div>
                            <div class="text-right space-y-1 shrink-0">
                                <span class="inline-block px-2.5 py-0.5 rounded-lg bg-mist/70 text-ink font-mono font-bold text-xs">
                                    Kursi {{ $item->bookingSeat->seat->seat_number ?? '-' }}
                                </span>
                                <div class="text-[10px] text-ink/60">
                                    {{ $item->checked_in_at ? $item->checked_in_at->format('H:i') : '-' }} WIB
                                </div>
                            </div>
                        </div>
                    @empty
                        <div id="empty-state" class="p-8 text-center text-ink/60 text-xs">
                            Belum ada check-in yang dilakukan hari ini.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="soft-card rounded-[2rem] p-5 border-2 border-white/85 bg-gradient-to-br from-maroon to-vred text-cream">
                <h3 class="font-display text-lg">Manifest Penumpang Resmi</h3>
                <p class="text-xs text-cream/85 mt-1 leading-relaxed">
                    Periksa rekapitulasi manifest resmi armada untuk diserahkan kepada pengemudi sebelum berangkat.
                </p>
                <a href="{{ route('admin.manifest.index') }}"
                   class="mt-3 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-cream text-maroon font-bold text-xs hover:bg-white transition">
                    <span>Buka Manifest Armada</span> →
                </a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
        let html5QrcodeScanner = null;
        let isProcessing = false;
        let recentCount = {{ $recentCheckIns->count() }};

        function submitCheckin(event) {
            if (event) event.preventDefault();
            const input = document.getElementById('code-input');
            const identifier = input.value.trim();
            if (!identifier) return;
            processCode(identifier);
        }

        async function processCode(identifier) {
            if (isProcessing) return;
            isProcessing = true;

            const btn = document.getElementById('btn-submit-code');
            const originalBtnText = btn.textContent;
            btn.textContent = 'Memproses...';
            btn.disabled = true;

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            try {
                const response = await fetch("{{ route('admin.checkin.process') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify({ identifier: identifier })
                });

                const data = await response.json().catch(() => ({}));
                const isOk = response.ok && data.success === true;
                showResult(data, isOk);

                if (isOk && data.ticket) {
                    appendRecentCheckin(data.ticket);
                    document.getElementById('code-input').value = '';
                }
            } catch (error) {
                showResult({
                    success: false,
                    message: 'Terjadi kesalahan jaringan/sistem: ' + error.message
                }, false);
            } finally {
                isProcessing = false;
                btn.textContent = originalBtnText;
                btn.disabled = false;
                document.getElementById('code-input').focus();
            }
        }

        function extractErrorMessage(data) {
            if (data && data.errors) {
                const first = Object.values(data.errors).flat()[0];
                if (first) return first;
            }
            return (data && data.message) ? data.message : 'Tiket tidak memenuhi syarat untuk check-in.';
        }

        function showResult(data, isSuccess) {
            const box = document.getElementById('result-box');
            const iconContainer = document.getElementById('result-icon-container');
            const title = document.getElementById('result-title');
            const message = document.getElementById('result-message');
            const details = document.getElementById('result-details');

            box.classList.remove('hidden');

            if (isSuccess && data.ticket) {
                const t = data.ticket;
                const bs = t.booking_seat || {};
                const route = bs.booking?.schedule?.route || {};
                const seatNum = bs.seat?.seat_number || '-';

                box.className = 'rounded-[2rem] p-6 transition duration-200 shadow-sm border-2 border-emerald-400 bg-emerald-50/95 text-ink';
                iconContainer.className = 'w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-emerald-600 text-white';
                iconContainer.innerHTML = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>';
                title.textContent = 'CHECK-IN BERHASIL!';
                message.textContent = data.message || 'Penumpang berhasil check-in.';

                details.classList.remove('hidden');
                document.getElementById('detail-passenger').textContent = bs.passenger_name || '-';
                document.getElementById('detail-seat').textContent = 'Kursi ' + seatNum;
                document.getElementById('detail-route').textContent = `${route.origin || '-'} → ${route.destination || '-'}`;
                document.getElementById('detail-time').textContent = t.ticket_code || '-';
                playTone(540, 760, 0.16);
            } else {
                box.className = 'rounded-[2rem] p-6 transition duration-200 shadow-sm border-2 border-vred bg-red-50/95 text-vred';
                iconContainer.className = 'w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-vred text-white';
                iconContainer.innerHTML = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>';
                title.textContent = 'CHECK-IN DITOLAK';
                message.textContent = extractErrorMessage(data);
                details.classList.add('hidden');
                playTone(260, 180, 0.16);
            }
        }

        function appendRecentCheckin(t) {
            const list = document.getElementById('recent-list');
            const emptyState = document.getElementById('empty-state');
            if (emptyState) emptyState.remove();

            recentCount += 1;
            const countBadge = document.getElementById('recent-count');
            if (countBadge) countBadge.textContent = `${recentCount} Berhasil`;

            const bs = t.booking_seat || {};
            const route = bs.booking?.schedule?.route || {};
            const seatNum = bs.seat?.seat_number || '-';
            const checkedTime = t.checked_in_at
                ? new Date(t.checked_in_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
                : 'Baru saja';

            const item = document.createElement('div');
            item.className = 'p-4 hover:bg-white/60 transition text-xs flex items-center justify-between gap-2 bg-emerald-50/50';
            item.innerHTML = `
                <div class="space-y-0.5">
                    <div class="font-bold text-ink">${escapeHtml(bs.passenger_name || '-')}</div>
                    <div class="text-[11px] font-mono text-maroon font-semibold">${escapeHtml(t.ticket_code || '-')}</div>
                    <div class="text-[10px] text-ink/60">${escapeHtml(route.origin || '-')} → ${escapeHtml(route.destination || '-')}</div>
                </div>
                <div class="text-right space-y-1 shrink-0">
                    <span class="inline-block px-2.5 py-0.5 rounded-lg bg-mist/70 text-ink font-mono font-bold text-xs">
                        Kursi ${escapeHtml(seatNum)}
                    </span>
                    <div class="text-[10px] text-ink/60">${escapeHtml(checkedTime)} WIB</div>
                </div>
            `;
            list.insertBefore(item, list.firstChild);
        }

        function escapeHtml(str) {
            return String(str || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
        }

        function startScanner() {
            const placeholder = document.getElementById('scanner-placeholder');
            const startBtn = document.getElementById('start-scan-btn');
            const stopBtn = document.getElementById('stop-scan-btn');

            if (typeof Html5Qrcode === 'undefined') {
                showToast('Library pemindai QR tidak dapat dimuat. Gunakan input manual.', 'error');
                return;
            }

            placeholder.classList.add('hidden');
            startBtn.classList.add('hidden');
            stopBtn.classList.remove('hidden');

            html5QrcodeScanner = new Html5Qrcode("reader");
            const config = { fps: 10, qrbox: { width: 220, height: 220 } };

            html5QrcodeScanner.start({ facingMode: "environment" }, config, (decodedText) => {
                if (!isProcessing) {
                    document.getElementById('code-input').value = decodedText;
                    processCode(decodedText);
                }
            }, () => {}).catch(err => {
                showToast('Gagal mengakses kamera: ' + err, 'error');
                stopScanner();
            });
        }

        function stopScanner() {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.stop().then(() => {
                    html5QrcodeScanner.clear();
                    html5QrcodeScanner = null;
                }).catch(() => {});
            }
            document.getElementById('scanner-placeholder').classList.remove('hidden');
            document.getElementById('start-scan-btn').classList.remove('hidden');
            document.getElementById('stop-scan-btn').classList.add('hidden');
        }
    </script>
@endpush
