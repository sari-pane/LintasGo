@extends('layouts.passenger', [
    'title' => 'E-Tiket ' . $ticket->ticket_code . ' — LintasGo',
    'backdropPhoto' => 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?auto=format&fit=crop&w=1800&q=80',
])

@section('header-greeting', 'Boarding Pass LintasGo')
@section('header-subtext', 'Arahkan kursor untuk efek hologram atau klik kartu untuk membalik dan melakukan check-in.')

@push('styles')
    <style>
        .qr-scan-overlay {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            pointer-events: none;
        }
        .qr-scan-frame {
            position: relative;
            width: 75%;
            height: 75%;
            border-radius: 0.75rem;
            box-shadow: 0 0 0 9999px rgba(50, 27, 30, 0.56);
            overflow: hidden;
        }
        .qr-corner {
            position: absolute;
            width: 22px;
            height: 22px;
            border-color: #F9F4E4;
            border-style: solid;
            border-width: 0;
        }
        .qr-corner-tl {
            top: 0;
            left: 0;
            border-top-width: 3px;
            border-left-width: 3px;
            border-top-left-radius: 0.75rem;
        }
        .qr-corner-tr {
            top: 0;
            right: 0;
            border-top-width: 3px;
            border-right-width: 3px;
            border-top-right-radius: 0.75rem;
        }
        .qr-corner-bl {
            bottom: 0;
            left: 0;
            border-bottom-width: 3px;
            border-left-width: 3px;
            border-bottom-left-radius: 0.75rem;
        }
        .qr-corner-br {
            bottom: 0;
            right: 0;
            border-bottom-width: 3px;
            border-right-width: 3px;
            border-bottom-right-radius: 0.75rem;
        }
        .qr-scan-line {
            position: absolute;
            left: 8%;
            right: 8%;
            height: 2px;
            top: 8%;
            background: linear-gradient(90deg, transparent, #F9F4E4, transparent);
            box-shadow: 0 0 8px rgba(249, 244, 228, 0.85);
            animation: qrScanSweep 2s ease-in-out infinite alternate;
        }
        @keyframes qrScanSweep {
            0% { top: 8%; }
            100% { top: calc(92% - 2px); }
        }
        @media (prefers-reduced-motion: reduce) {
            .qr-scan-line {
                animation: none;
                top: 50%;
                transform: translateY(-50%);
            }
        }
    </style>
@endpush

@section('main-content')
    @php
        $bs = $ticket->bookingSeat;
        $booking = $bs->booking;
        $schedule = $booking->schedule;
        $route = $schedule->route;
        $driver = $schedule->driver;
        $vehicle = $schedule->vehicle;

        $statusLabel = match ($ticket->status) {
            'checked_in' => 'Sudah Check-in',
            'cancelled' => 'Dibatalkan',
            default => 'Belum Check-in',
        };
        $statusClass = match ($ticket->status) {
            'checked_in' => 'text-emerald-700',
            'cancelled' => 'text-vred',
            default => 'text-maroon',
        };

        $digitsOnly = preg_replace('/\D+/', '', (string) ($driver?->phone ?? '')) ?? '';
        $waNumber = ($digitsOnly !== '' && str_starts_with($digitsOnly, '0'))
            ? '62' . substr($digitsOnly, 1)
            : $digitsOnly;
    @endphp

    <div class="flex items-center justify-between flex-wrap gap-2 no-print">
        <a href="{{ route('tiket.index') }}" class="soft-card px-4 py-2 rounded-full text-xs font-bold text-ink hover:text-maroon transition">
            ← Kembali ke Daftar E-Tiket
        </a>
        <div class="flex items-center gap-2">
            <button type="button" onclick="toggleTicketFlip()" class="soft-card px-4 py-2 rounded-full text-xs font-bold text-ink hover:text-maroon transition cursor-pointer">
                ↻ Balik Kartu (Check-In & QR)
            </button>
            <button type="button" onclick="window.print()" class="soft-card px-4 py-2 rounded-full text-xs font-bold text-maroon hover:bg-white transition cursor-pointer">
                Cetak Boarding Pass
            </button>
        </div>
    </div>

    <div class="flex-1 flex flex-col items-center justify-center py-2">
        <div class="text-center mb-4">
            <span class="px-3.5 py-1 rounded-full bg-maroon/10 text-maroon text-xs font-bold">
                @if ($ticket->status === 'checked_in')
                    ✓ Sudah Check-In ({{ $ticket->checked_in_at?->format('d M Y H:i') }} WIB)
                @elseif ($ticket->status === 'issued')
                    ✓ E-Tiket Digital Terverifikasi
                @else
                    ✕ Tiket Dibatalkan
                @endif
            </span>
        </div>

        <!-- HOLOGRAPHIC FLIP E-TICKET -->
        <div class="ticket-perspective w-full max-w-md h-[600px] cursor-pointer" id="ticket-tilt-box">
            <div class="ticket-card-inner" id="ticket-inner-card">

                <!-- SISI DEPAN TIKET -->
                <div class="ticket-face soft-card border-2 border-gold/50 p-6 flex flex-col justify-between bg-gradient-to-br from-[#FDFBF4] via-cream to-mist/40 shadow-2xl">
                    <div class="holo-sheen absolute inset-0 z-10"></div>

                    <div class="flex items-center justify-between border-b border-dashed border-gold/50 pb-3.5 relative z-20">
                        <div class="flex items-center gap-2.5">
                            <div class="w-10 h-10 rounded-2xl bg-maroon text-cream font-display text-xl flex items-center justify-center shadow">L</div>
                            <div>
                                <span class="font-display text-lg text-ink">LintasGo</span>
                                <span class="block text-[10px] font-bold uppercase tracking-wider text-gold">Executive Shuttle Pass</span>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] text-ink/60 block">Kode Booking</span>
                            <span class="font-mono font-bold text-xs text-maroon bg-maroon/10 px-2.5 py-1 rounded-xl">{{ $booking->booking_code }}</span>
                        </div>
                    </div>

                    <div class="my-2 flex items-center justify-between relative z-20 gap-2">
                        <div>
                            <span class="text-[10px] font-bold uppercase text-ink/60">Asal</span>
                            <p class="font-display text-2xl text-ink uppercase">{{ $route->origin }}</p>
                            <span class="text-[11px] text-ink/70">Keberangkatan {{ $schedule->departure_time->format('H:i') }}</span>
                        </div>
                        <div class="flex flex-col items-center shrink-0">
                            <span class="text-[10px] font-bold text-maroon mb-1">{{ $route->estimated_duration }}</span>
                            <div class="flex items-center gap-1">
                                <div class="flex items-center gap-1">
                                    <span class="w-2 h-2 rounded-full bg-maroon"></span>
                                    <span class="w-10 h-0.5 bg-gold"></span>
                                    <span class="w-2 h-2 rounded-full border-2 border-maroon bg-white"></span>
                                </div>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] font-bold uppercase text-ink/60">Tujuan</span>
                            <p class="font-display text-2xl text-maroon uppercase">{{ $route->destination }}</p>
                            <span class="text-[11px] text-ink/70">Tiba ± {{ $schedule->arrival_time->format('H:i') }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 bg-white/85 p-3.5 rounded-2xl border border-gold/30 relative z-20 text-xs">
                        <div>
                            <span class="text-[10px] text-ink/60 block">Penumpang</span>
                            <span class="font-bold text-ink">{{ $bs->passenger_name }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-ink/60 block">Kursi</span>
                            <span class="font-bold text-maroon">{{ $bs->seat->seat_number }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-ink/60 block">Tanggal & Jam</span>
                            <span class="font-semibold text-ink">{{ $schedule->departure_time->locale('id')->isoFormat('D MMM Y • HH:mm') }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-ink/60 block">Status</span>
                            <span class="font-bold {{ $statusClass }}">{{ $statusLabel }}</span>
                        </div>
                    </div>

                    <!-- KARTU SOPIR & KENDARAAN -->
                    <div class="bg-white/90 p-3.5 rounded-2xl border border-gold/35 relative z-20 text-xs flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-gold block">Sopir &amp; Kendaraan</span>
                            <p class="font-bold text-ink truncate mt-0.5">{{ $driver?->name ?? 'Belum ditugaskan' }}</p>
                            <p class="text-[11px] text-ink/75 truncate">
                                {{ $vehicle ? $vehicle->brand . ' (' . $vehicle->plate_number . ')' : 'Armada belum ditentukan' }}
                            </p>
                        </div>
                        @if ($waNumber !== '')
                            <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener noreferrer" data-no-flip
                               class="shrink-0 px-3 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] shadow-sm transition">
                                WhatsApp
                            </a>
                        @else
                            <span class="shrink-0 px-2.5 py-1.5 rounded-xl bg-ink/5 text-ink/50 font-semibold text-[10px]">
                                Tanpa WA
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center justify-between pt-1.5 text-xs relative z-20">
                        <span class="font-mono font-bold text-maroon">{{ $ticket->ticket_code }} • {{ strtoupper(str_replace('_', ' ', $ticket->status)) }}</span>
                        <span class="text-ink/75 font-semibold">Klik untuk check-in ↻</span>
                    </div>
                </div>

                <!-- SISI BELAKANG TIKET (SCANNER QR KENDARAAN & CADANGAN QR TIKET) -->
                <div class="ticket-face ticket-back soft-card border-2 border-maroon/40 p-5 flex flex-col justify-between bg-cream shadow-2xl">
                    <div class="w-full flex items-center justify-between border-b border-gold/30 pb-3">
                        <span class="font-display text-base text-ink">Check-In Kendaraan</span>
                        <span class="font-mono text-xs font-bold text-maroon">{{ $ticket->ticket_code }}</span>
                    </div>

                    <div id="scanner-panel" class="my-auto flex flex-col items-center gap-3 w-full">
                        @if ($ticket->status === 'checked_in')
                            <div class="w-full p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-center space-y-1" data-no-flip>
                                <p class="text-sm font-bold text-emerald-800">✓ Sudah Check-in</p>
                                <p class="text-xs text-emerald-700">
                                    Tercatat pada {{ $ticket->checked_in_at?->format('d M Y H:i') }} WIB
                                </p>
                            </div>
                        @elseif ($ticket->status === 'cancelled')
                            <div class="w-full p-4 rounded-2xl bg-red-50 border border-vred/30 text-center space-y-1" data-no-flip>
                                <p class="text-sm font-bold text-vred">✕ Tiket Dibatalkan</p>
                                <p class="text-xs text-vred/80">Tiket ini tidak dapat digunakan untuk check-in.</p>
                            </div>
                        @else
                            <div id="qr-idle-box" class="w-full p-4 rounded-2xl bg-white/85 border border-gold/30 text-center space-y-1.5" data-no-flip>
                                <p class="text-xs font-bold text-ink">Scan QR Code di Dalam Armada</p>
                                <p class="text-[11px] text-ink/70 leading-relaxed">
                                    Tekan tombol di bawah untuk membuka kamera dan memindai QR kendaraan saat boarding.
                                </p>
                            </div>

                            <div id="qr-video-wrapper" class="hidden relative mx-auto overflow-hidden rounded-2xl border border-gold/40 bg-ink shadow-inner aspect-square" style="width: min(100%, 300px);" data-no-flip>
                                <video id="qr-video" class="w-full h-full object-cover block" playsinline muted data-no-flip></video>
                                <div class="qr-scan-overlay" aria-hidden="true" data-no-flip>
                                    <div class="qr-scan-frame">
                                        <span class="qr-corner qr-corner-tl"></span>
                                        <span class="qr-corner qr-corner-tr"></span>
                                        <span class="qr-corner qr-corner-bl"></span>
                                        <span class="qr-corner qr-corner-br"></span>
                                        <span class="qr-scan-line"></span>
                                    </div>
                                </div>
                                <canvas id="qr-canvas" class="hidden"></canvas>
                            </div>

                            <p id="camera-active-label" class="hidden text-[11px] font-semibold text-ink/75 text-center" data-no-flip></p>

                            <div id="checkin-status" class="hidden w-full px-3.5 py-2 rounded-2xl text-xs font-semibold text-center border" data-no-flip></div>

                            <div class="flex items-center justify-center gap-2 w-full">
                                <button type="button" id="btn-scan-qr" data-no-flip
                                        class="w-full py-2.5 px-4 rounded-2xl bg-maroon hover:bg-vred text-cream text-xs font-bold shadow transition cursor-pointer">
                                    Scan QR Kendaraan
                                </button>
                                <button type="button" id="btn-switch-camera" data-no-flip
                                        class="hidden w-full py-2.5 px-3 rounded-2xl bg-white border border-gold/40 hover:bg-mist text-ink text-xs font-bold transition cursor-pointer">
                                    Ganti Kamera
                                </button>
                                <button type="button" id="btn-stop-scan" data-no-flip
                                        class="hidden w-full py-2.5 px-3 rounded-2xl bg-white border border-gold/40 hover:bg-mist text-ink text-xs font-bold transition cursor-pointer">
                                    Tutup Kamera
                                </button>
                            </div>
                        @endif
                    </div>

                    <!-- PANEL CADANGAN QR TIKET UNTUK PETUGAS -->
                    <div id="passenger-qr-panel" class="hidden my-auto flex flex-col items-center" data-no-flip>
                        <div id="ticket-qr-holder" class="p-3 bg-white rounded-2xl shadow-md border border-gold/30 flex items-center justify-center" data-no-flip>
                            <span class="text-xs text-ink/50">Memuat QR...</span>
                        </div>
                        <p class="font-mono text-[10px] text-ink/60 mt-2 break-all max-w-[260px] text-center">
                            ID: {{ substr($ticket->qr_code_identifier, 0, 24) }}...
                        </p>
                        <p class="text-xs text-ink/75 text-center mt-1 max-w-xs">
                            Tunjukkan QR atau kode <strong>{{ $ticket->ticket_code }}</strong> kepada petugas saat boarding.
                        </p>
                    </div>

                    <div class="flex flex-col items-center gap-2 pt-2 border-t border-gold/25">
                        <button type="button" id="btn-toggle-passenger-qr" data-no-flip
                                class="text-[11px] font-bold text-maroon hover:underline cursor-pointer">
                            Tidak bisa scan? Tampilkan QR tiket untuk petugas
                        </button>
                        <span class="text-xs font-semibold text-ink/70">Klik area kosong untuk kembali ke sisi depan ↺</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
    <script>
        const SCAN_FRACTION = 0.75;

        let ticketFlipped = false;
        let mediaStream = null;
        let isScanning = false;
        let isSubmitting = false;
        let scanTimer = null;
        let jsQrPromise = null;
        let passengerQrRendered = false;
        let currentFacingMode = 'environment';
        let cameraRequestToken = 0;

        const checkInUrl = @json(route('tiket.check-in', $ticket));
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        function toggleTicketFlip() {
            ticketFlipped = !ticketFlipped;
            if (!ticketFlipped) {
                stopCamera();
            }
            if (typeof playTone === 'function') {
                playTone(380, 520, 0.14);
            }
            const card = document.getElementById('ticket-inner-card');
            if (card) {
                card.classList.toggle('is-flipped', ticketFlipped);
                card.style.transform = ticketFlipped ? 'rotateY(180deg)' : 'rotateY(0deg)';
            }
        }

        function setStatus(message, tone = 'info') {
            const box = document.getElementById('checkin-status');
            if (!box) return;
            const classes = {
                info: 'w-full px-3.5 py-2 rounded-2xl text-xs font-semibold text-center border bg-white/90 border-gold/40 text-ink',
                success: 'w-full px-3.5 py-2 rounded-2xl text-xs font-semibold text-center border bg-emerald-50 border-emerald-300 text-emerald-800',
                error: 'w-full px-3.5 py-2 rounded-2xl text-xs font-semibold text-center border bg-red-50 border-vred/40 text-vred',
            };
            box.className = classes[tone] || classes.info;
            box.textContent = message;
        }

        function stopMediaStream(stream) {
            if (!stream) return;
            stream.getTracks().forEach((track) => track.stop());
        }

        function clearActiveStreamAndLoop() {
            isScanning = false;
            if (scanTimer) {
                clearTimeout(scanTimer);
                scanTimer = null;
            }
            if (mediaStream) {
                stopMediaStream(mediaStream);
                mediaStream = null;
            }
            const video = document.getElementById('qr-video');
            if (video) {
                video.pause();
                video.srcObject = null;
            }
        }

        function stopCamera() {
            cameraRequestToken += 1;
            clearActiveStreamAndLoop();
            document.getElementById('qr-video-wrapper')?.classList.add('hidden');
            document.getElementById('qr-idle-box')?.classList.remove('hidden');
            document.getElementById('btn-stop-scan')?.classList.add('hidden');
            document.getElementById('btn-switch-camera')?.classList.add('hidden');
            document.getElementById('camera-active-label')?.classList.add('hidden');
            document.getElementById('btn-scan-qr')?.classList.remove('hidden');
        }

        function resolveCameraLabel(stream, resolvedMode) {
            const track = stream?.getVideoTracks()?.[0];
            const settings = typeof track?.getSettings === 'function' ? track.getSettings() : {};
            const actualFacing = settings.facingMode || resolvedMode;
            if (actualFacing === 'environment') {
                return 'Kamera belakang';
            }
            if (actualFacing === 'user') {
                return 'Kamera depan';
            }
            return 'Kamera';
        }

        function formatCameraError(err) {
            const name = err?.name || '';
            if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                return 'Izin kamera ditolak. Izinkan akses kamera di pengaturan browser Anda.';
            }
            if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                return 'Kamera tidak ditemukan pada perangkat ini.';
            }
            if (name === 'NotReadableError' || name === 'TrackStartError' || name === 'AbortError') {
                return 'Kamera sedang dipakai aplikasi lain atau tidak dapat dibuka.';
            }
            if (name === 'OverconstrainedError' || name === 'ConstraintNotSatisfiedError') {
                return 'Kamera dengan mode tersebut tidak tersedia di perangkat ini.';
            }
            return 'Gagal membuka kamera. Pastikan perangkat memiliki kamera yang aktif.';
        }

        async function acquireCameraStream(facingMode, token) {
            const attempts = [
                { mode: facingMode, constraint: { video: { facingMode: { exact: facingMode } }, audio: false } },
                { mode: facingMode, constraint: { video: { facingMode: { ideal: facingMode } }, audio: false } },
                { mode: null, constraint: { video: true, audio: false } },
            ];

            let lastError = null;
            for (const attempt of attempts) {
                if (token !== cameraRequestToken) {
                    return { stream: null, resolvedMode: null, cancelled: true };
                }
                try {
                    const stream = await navigator.mediaDevices.getUserMedia(attempt.constraint);
                    if (token !== cameraRequestToken) {
                        stopMediaStream(stream);
                        return { stream: null, resolvedMode: null, cancelled: true };
                    }
                    return { stream, resolvedMode: attempt.mode, cancelled: false };
                } catch (err) {
                    lastError = err;
                    if (err && (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError' || err.name === 'NotReadableError' || err.name === 'TrackStartError')) {
                        throw err;
                    }
                }
            }

            throw lastError || new Error('Kamera tidak tersedia.');
        }

        async function updateSwitchCameraVisibility(token) {
            const switchBtn = document.getElementById('btn-switch-camera');
            if (!switchBtn) return;

            if (!isScanning || !navigator.mediaDevices || typeof navigator.mediaDevices.enumerateDevices !== 'function') {
                switchBtn.classList.add('hidden');
                return;
            }

            try {
                const devices = await navigator.mediaDevices.enumerateDevices();
                if (token !== cameraRequestToken || !isScanning) {
                    return;
                }
                const videoCount = devices.filter((device) => device.kind === 'videoinput').length;
                if (videoCount > 1) {
                    switchBtn.classList.remove('hidden');
                } else {
                    switchBtn.classList.add('hidden');
                }
            } catch (_) {
                switchBtn.classList.add('hidden');
            }
        }

        function loadJsQr() {
            if (typeof window.jsQR === 'function') {
                return Promise.resolve();
            }
            if (jsQrPromise) {
                return jsQrPromise;
            }
            jsQrPromise = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js';
                script.async = true;
                script.onload = () => {
                    if (typeof window.jsQR === 'function') {
                        resolve();
                    } else {
                        jsQrPromise = null;
                        reject(new Error('Pemindai QR tidak tersedia.'));
                    }
                };
                script.onerror = () => {
                    jsQrPromise = null;
                    reject(new Error('Gagal memuat pemindai QR cadangan.'));
                };
                document.head.appendChild(script);
            });
            return jsQrPromise;
        }

        async function getBarcodeDetector() {
            if (!('BarcodeDetector' in window)) {
                return null;
            }
            try {
                if (typeof window.BarcodeDetector.getSupportedFormats === 'function') {
                    const formats = await window.BarcodeDetector.getSupportedFormats();
                    if (!formats.includes('qr_code')) {
                        return null;
                    }
                }
                return new window.BarcodeDetector({ formats: ['qr_code'] });
            } catch (_) {
                return null;
            }
        }

        async function submitCheckIn(qrToken) {
            if (isSubmitting) return;
            isSubmitting = true;
            stopCamera();
            setStatus('Memproses check-in...', 'info');

            try {
                const response = await fetch(checkInUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ qr_token: qrToken }),
                });

                let data = null;
                try {
                    data = await response.json();
                } catch (_) {
                    data = null;
                }

                const serverMessage = data && typeof data.message === 'string'
                    ? data.message
                    : (response.ok ? 'Check-in berhasil.' : 'Check-in gagal diproses.');

                if (response.ok && data && data.success) {
                    setStatus('✓ ' + serverMessage, 'success');
                    if (typeof playTone === 'function') {
                        playTone(520, 760, 0.2);
                    }
                    setTimeout(() => {
                        window.location.reload();
                    }, 1000);
                    return;
                }

                setStatus(serverMessage, 'error');
            } catch (_) {
                setStatus('Koneksi bermasalah saat mengirim data check-in.', 'error');
            }

            isSubmitting = false;
        }

        async function startScanner(facingMode = 'environment') {
            if (isSubmitting) return;

            if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
                setStatus('Kamera tidak didukung di peramban ini. Gunakan QR tiket untuk petugas.', 'error');
                return;
            }

            const video = document.getElementById('qr-video');
            const canvas = document.getElementById('qr-canvas');
            if (!video || !canvas) return;

            cameraRequestToken += 1;
            const token = cameraRequestToken;
            currentFacingMode = facingMode;

            clearActiveStreamAndLoop();
            document.getElementById('btn-switch-camera')?.classList.add('hidden');
            document.getElementById('camera-active-label')?.classList.add('hidden');
            setStatus('Membuka kamera...', 'info');

            try {
                const detector = await getBarcodeDetector();
                if (token !== cameraRequestToken) return;

                if (!detector) {
                    setStatus('Menyiapkan pemindai QR...', 'info');
                    await loadJsQr();
                    if (token !== cameraRequestToken) return;
                }

                const { stream, resolvedMode, cancelled } = await acquireCameraStream(facingMode, token);
                if (cancelled || !stream || token !== cameraRequestToken) {
                    stopMediaStream(stream);
                    return;
                }

                mediaStream = stream;
                const videoTrack = stream.getVideoTracks()[0];
                if (videoTrack) {
                    videoTrack.addEventListener('ended', () => {
                        if (mediaStream === stream && isScanning && !isSubmitting) {
                            stopCamera();
                            setStatus('Kamera terputus. Periksa sambungan kamera dan coba lagi.', 'error');
                        }
                    });
                }

                video.srcObject = stream;
                await video.play();

                if (token !== cameraRequestToken) {
                    if (mediaStream === stream) {
                        clearActiveStreamAndLoop();
                    } else {
                        stopMediaStream(stream);
                    }
                    return;
                }

                isScanning = true;
                document.getElementById('qr-idle-box')?.classList.add('hidden');
                document.getElementById('qr-video-wrapper')?.classList.remove('hidden');
                document.getElementById('btn-scan-qr')?.classList.add('hidden');
                document.getElementById('btn-stop-scan')?.classList.remove('hidden');

                const labelEl = document.getElementById('camera-active-label');
                if (labelEl) {
                    labelEl.textContent = resolveCameraLabel(stream, resolvedMode);
                    labelEl.classList.remove('hidden');
                }

                setStatus('Posisikan QR kendaraan di dalam kotak bingkai...', 'info');
                updateSwitchCameraVisibility(token);

                const ctx = canvas.getContext('2d', { willReadFrequently: true });

                const scanLoop = async () => {
                    if (!isScanning || isSubmitting || token !== cameraRequestToken) return;

                    if (video.readyState >= 2 && video.videoWidth > 0 && video.videoHeight > 0 && ctx) {
                        const vw = video.videoWidth;
                        const vh = video.videoHeight;
                        const side = Math.max(1, Math.floor(Math.min(vw, vh) * SCAN_FRACTION));
                        const sx = Math.floor((vw - side) / 2);
                        const sy = Math.floor((vh - side) / 2);
                        const targetSide = Math.min(side, 640);

                        canvas.width = targetSide;
                        canvas.height = targetSide;
                        ctx.drawImage(video, sx, sy, side, side, 0, 0, targetSide, targetSide);

                        let decoded = null;

                        if (detector) {
                            try {
                                const barcodes = await detector.detect(canvas);
                                if (barcodes.length > 0 && barcodes[0].rawValue) {
                                    decoded = barcodes[0].rawValue;
                                }
                            } catch (_) {
                                decoded = null;
                            }
                        } else if (typeof window.jsQR === 'function') {
                            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                            const result = window.jsQR(imageData.data, imageData.width, imageData.height, {
                                inversionAttempts: 'dontInvert',
                            });
                            if (result && result.data) {
                                decoded = result.data;
                            }
                        }

                        if (token !== cameraRequestToken || !isScanning) return;

                        if (decoded) {
                            submitCheckIn(decoded);
                            return;
                        }
                    }

                    scanTimer = setTimeout(scanLoop, 180);
                };

                scanLoop();
            } catch (err) {
                if (token !== cameraRequestToken) return;
                stopCamera();
                setStatus(formatCameraError(err), 'error');
            }
        }

        function switchCamera() {
            if (isSubmitting) return;
            const nextFacing = currentFacingMode === 'environment' ? 'user' : 'environment';
            startScanner(nextFacing);
        }

        function renderPassengerQr() {
            if (passengerQrRendered) return;
            const qrHolder = document.getElementById('ticket-qr-holder');
            const qrPayload = @json($ticket->qr_code_identifier);
            const ticketCode = @json($ticket->ticket_code);
            if (!qrHolder) return;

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
                svg.setAttribute('class', 'w-40 h-40');
                svg.setAttribute('viewBox', `0 0 ${size} ${size}`);
                svg.setAttribute('shape-rendering', 'crispEdges');
                svg.setAttribute('role', 'img');
                svg.setAttribute('aria-label', `QR Check-In ${ticketCode}`);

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
                fallback.className = 'font-mono text-xs font-bold text-maroon px-4 py-6';
                fallback.textContent = ticketCode;
                qrHolder.replaceChildren(fallback);
            }

            passengerQrRendered = true;
        }

        const tiltBox = document.getElementById('ticket-tilt-box');
        if (tiltBox) {
            tiltBox.addEventListener('click', (e) => {
                if (e.target.closest('[data-no-flip], a, button, video')) {
                    return;
                }
                toggleTicketFlip();
            });
            tiltBox.addEventListener('mousemove', (e) => {
                if (ticketFlipped) return;
                const r = tiltBox.getBoundingClientRect();
                const x = (e.clientX - r.left) / r.width - 0.5;
                const y = (e.clientY - r.top) / r.height - 0.5;
                document.getElementById('ticket-inner-card').style.transform = `rotateY(${x * 16}deg) rotateX(${-y * 16}deg)`;
            });
            tiltBox.addEventListener('mouseleave', () => {
                document.getElementById('ticket-inner-card').style.transform = ticketFlipped ? 'rotateY(180deg)' : 'rotateY(0deg)';
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            renderPassengerQr();

            document.getElementById('btn-scan-qr')?.addEventListener('click', () => startScanner('environment'));
            document.getElementById('btn-switch-camera')?.addEventListener('click', switchCamera);
            document.getElementById('btn-stop-scan')?.addEventListener('click', stopCamera);

            const toggleBtn = document.getElementById('btn-toggle-passenger-qr');
            const scannerPanel = document.getElementById('scanner-panel');
            const qrPanel = document.getElementById('passenger-qr-panel');

            toggleBtn?.addEventListener('click', () => {
                stopCamera();
                const showingQr = !qrPanel?.classList.contains('hidden');
                if (showingQr) {
                    qrPanel?.classList.add('hidden');
                    scannerPanel?.classList.remove('hidden');
                    toggleBtn.textContent = 'Tidak bisa scan? Tampilkan QR tiket untuk petugas';
                } else {
                    renderPassengerQr();
                    scannerPanel?.classList.add('hidden');
                    qrPanel?.classList.remove('hidden');
                    toggleBtn.textContent = '← Kembali ke Scan QR Kendaraan';
                }
            });
        });

        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                stopCamera();
            }
        });
        window.addEventListener('pagehide', stopCamera);
        window.addEventListener('beforeunload', stopCamera);
    </script>
@endpush
