<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F9F4E4]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pos Check-in Penumpang - Admin LintasGo</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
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
                    Pos Check-in Terminal
                </span>
            </div>
            <div class="flex items-center space-x-4 text-xs font-semibold">
                <a href="{{ route('admin.manifest.index') }}" class="text-[#7A1B2D] hover:underline">Manifest Armada</a>
                <a href="{{ route('admin.payments.index') }}" class="text-[#7A1B2D] hover:underline">Verifikasi Pembayaran</a>
                <a href="{{ url('/') }}" class="text-[#321B1E]/70 hover:text-[#7A1B2D]">&larr; Beranda</a>
            </div>
        </div>
    </header>

    <main class="retro-container py-8">

        {{-- Header Halaman --}}
        <div class="mb-8">
            <h1 class="text-2xl font-black text-[#7A1B2D] tracking-tight" style="font-family: Georgia, serif;">
                Pos Check-In Tiket & QR Code
            </h1>
            <p class="text-xs text-[#321B1E]/70 mt-1">Pindai kode QR boarding pass penumpang menggunakan kamera atau masukkan kode tiket secara manual.</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

            {{-- Kolom Kiri: Pemindai Kamera & Input Manual (lg:col-span-7) --}}
            <div class="lg:col-span-7 space-y-6">

                {{-- Box Kamera QR --}}
                <div class="bg-white rounded-3xl border-2 border-[#C78F76] shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-[#C78F76]/40 bg-[#F9F4E4]/60 flex items-center justify-between">
                        <h2 class="font-bold text-xs uppercase tracking-wider text-[#7A1B2D]">Pemindai QR Code Kamera</h2>
                        <div class="flex items-center gap-2">
                            <button type="button" id="start-scan-btn" onclick="startScanner()"
                                    class="px-3 py-1.5 rounded-xl btn-retro-maroon font-bold text-xs shadow-xs">
                                Aktifkan Kamera
                            </button>
                            <button type="button" id="stop-scan-btn" onclick="stopScanner()"
                                    class="hidden px-3 py-1.5 rounded-xl bg-[#321B1E] text-white font-bold text-xs">
                                Matikan Kamera
                            </button>
                        </div>
                    </div>

                    <div class="p-6">
                        <div id="reader-wrapper" class="relative rounded-2xl overflow-hidden bg-[#321B1E] flex items-center justify-center min-h-[260px] border border-[#C78F76]">
                            <div id="reader" class="w-full"></div>
                            <div id="scanner-placeholder" class="text-center p-6 text-[#F9F4E4]/70">
                                <svg class="w-12 h-12 mx-auto mb-2 text-[#C78F76]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <p class="text-xs font-semibold">Kamera non-aktif. Klik "Aktifkan Kamera" di atas untuk memindai boarding pass.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Box Input Manual --}}
                <div class="bg-white rounded-3xl border-2 border-[#C78F76] shadow-sm p-6 space-y-3">
                    <h2 class="font-bold text-xs uppercase tracking-wider text-[#7A1B2D]">Input Kode Tiket / QR Identifier Manual</h2>
                    <form id="checkin-form" onsubmit="submitCheckin(event)" class="space-y-3">
                        <div class="flex gap-2">
                            <input type="text" id="code-input" autofocus
                                   placeholder="Ketik kode tiket (misal: TKT-20261124-ABCD)..."
                                   class="flex-1 font-mono text-sm rounded-xl border border-[#C78F76] px-4 py-3 text-[#321B1E] placeholder-slate-400 focus:ring-2 focus:ring-[#7A1B2D] uppercase">
                            <button type="submit" id="btn-submit-code"
                                    class="px-5 py-3 rounded-xl btn-retro-maroon font-bold text-xs shadow-xs uppercase tracking-wider">
                                Check-in
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Hasil Validasi Instan --}}
                <div id="result-box" class="hidden rounded-3xl p-6 transition duration-200 shadow-sm border-2">
                    <div class="flex items-start gap-4">
                        <div id="result-icon-container" class="w-10 h-10 rounded-full flex items-center justify-center shrink-0"></div>
                        <div class="flex-1">
                            <h3 id="result-title" class="font-bold text-base" style="font-family: Georgia, serif;"></h3>
                            <p id="result-message" class="text-xs mt-1 leading-relaxed font-medium"></p>

                            <div id="result-details" class="hidden mt-4 pt-4 border-t border-slate-200 grid grid-cols-2 gap-3 text-xs">
                                <div>
                                    <span class="text-[#321B1E]/60 block font-semibold">Penumpang:</span>
                                    <strong id="detail-passenger" class="text-[#321B1E] font-bold"></strong>
                                </div>
                                <div>
                                    <span class="text-[#321B1E]/60 block font-semibold">Nomor Kursi:</span>
                                    <span id="detail-seat" class="font-mono font-black text-[#7A1B2D] bg-[#D4E4EC] px-2 py-0.5 rounded border border-[#86A5BD]"></span>
                                </div>
                                <div>
                                    <span class="text-[#321B1E]/60 block font-semibold">Rute:</span>
                                    <strong id="detail-route" class="text-[#321B1E]"></strong>
                                </div>
                                <div>
                                    <span class="text-[#321B1E]/60 block font-semibold">Jadwal:</span>
                                    <span id="detail-time" class="text-[#7A1B2D] font-bold"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Kolom Kanan: Riwayat Check-in Hari Ini (lg:col-span-5) --}}
            <div class="lg:col-span-5 space-y-6">

                <div class="bg-white rounded-3xl border-2 border-[#C78F76] shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-[#C78F76]/40 bg-[#F9F4E4]/60 flex items-center justify-between">
                        <div>
                            <h2 class="font-bold text-xs uppercase tracking-wider text-[#7A1B2D]">Riwayat Check-in Hari Ini</h2>
                            <p class="text-[11px] text-[#321B1E]/60">{{ now()->format('d F Y') }}</p>
                        </div>
                        <span id="recent-count" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#7A1B2D] text-white">
                            {{ $todayCheckedInTickets->count() }} Berhasil
                        </span>
                    </div>

                    <div id="recent-list" class="divide-y divide-[#C78F76]/30 max-h-[520px] overflow-y-auto">
                        @forelse ($todayCheckedInTickets as $item)
                            <div class="p-4 hover:bg-[#F9F4E4]/50 transition text-xs flex items-center justify-between">
                                <div class="space-y-0.5">
                                    <div class="font-bold text-[#321B1E]">
                                        {{ $item->bookingSeat->passenger_name ?? '-' }}
                                    </div>
                                    <div class="text-[11px] font-mono text-[#7A1B2D] font-semibold">
                                        {{ $item->ticket_code }}
                                    </div>
                                    <div class="text-[10px] text-[#321B1E]/60">
                                        {{ $item->bookingSeat->booking->schedule->route->origin ?? '' }} &rarr; {{ $item->bookingSeat->booking->schedule->route->destination ?? '' }}
                                    </div>
                                </div>
                                <div class="text-right space-y-1">
                                    <span class="inline-block px-2 py-0.5 rounded bg-[#D4E4EC] text-[#7A1B2D] font-mono font-bold text-xs border border-[#86A5BD]">
                                        Kursi {{ $item->bookingSeat->seat->seat_number ?? '-' }}
                                    </span>
                                    <div class="text-[10px] text-[#321B1E]/60">
                                        {{ $item->checked_in_at ? $item->checked_in_at->format('H:i') : '-' }} WIB
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div id="empty-state" class="p-8 text-center text-slate-400 text-xs">
                                Belum ada check-in yang dilakukan hari ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Banner Pintasan Manifest --}}
                <div class="bg-gradient-to-r from-[#7A1B2D] to-[#A3243C] rounded-3xl p-6 text-[#F9F4E4] border-2 border-[#C78F76] shadow-sm">
                    <h3 class="font-black text-base" style="font-family: Georgia, serif;">Manifest Penumpang Resmi</h3>
                    <p class="text-xs text-[#D4E4EC] mt-1 leading-relaxed">
                        Cek rekapitulasi manifes resmi armada bus untuk diserahkan ke pengemudi bus sebelum berangkat.
                    </p>
                    <a href="{{ route('admin.manifest.index') }}"
                       class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#F9F4E4] text-[#7A1B2D] font-bold text-xs hover:bg-white transition shadow-xs">
                        <span>Buka Manifest Armada</span> &rarr;
                    </a>
                </div>

            </div>

        </div>

    </main>

    <script>
        let html5QrcodeScanner = null;
        let isProcessing = false;

        function submitCheckin(event) {
            if (event) event.preventDefault();
            const input = document.getElementById('code-input');
            const code = input.value.trim();
            if (!code) return;
            processCode(code);
        }

        async function processCode(code) {
            if (isProcessing) return;
            isProcessing = true;

            const btn = document.getElementById('btn-submit-code');
            const originalBtnText = btn.innerText;
            btn.innerText = 'Memproses...';
            btn.disabled = true;

            const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            try {
                const response = await fetch("{{ route('admin.checkin.store') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify({ code: code })
                });

                const data = await response.json();
                showResult(data, response.status === 200);

                if (response.status === 200) {
                    appendRecentCheckin(data);
                    document.getElementById('code-input').value = '';
                }
            } catch (error) {
                showResult({
                    success: false,
                    message: 'Terjadi kesalahan sistem: ' + error.message
                }, false);
            } finally {
                isProcessing = false;
                btn.innerText = originalBtnText;
                btn.disabled = false;
                document.getElementById('code-input').focus();
            }
        }

        function showResult(data, isSuccess) {
            const box = document.getElementById('result-box');
            const iconContainer = document.getElementById('result-icon-container');
            const title = document.getElementById('result-title');
            const message = document.getElementById('result-message');
            const details = document.getElementById('result-details');

            box.classList.remove('hidden');

            if (isSuccess) {
                box.className = 'rounded-3xl p-6 transition duration-200 shadow-sm border-2 border-[#7A1B2D] bg-[#D4E4EC]/60 text-[#321B1E]';
                iconContainer.className = 'w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-[#7A1B2D] text-white';
                iconContainer.innerHTML = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>';
                title.innerText = 'CHECK-IN BERHASIL!';
                message.innerText = data.message;

                details.classList.remove('hidden');
                document.getElementById('detail-passenger').innerText = data.passenger_name;
                document.getElementById('detail-seat').innerText = 'Kursi ' + data.seat_number;
                document.getElementById('detail-route').innerText = data.route;
                document.getElementById('detail-time').innerText = data.departure_time;
            } else {
                box.className = 'rounded-3xl p-6 transition duration-200 shadow-sm border-2 border-[#A3243C] bg-[#A3243C]/10 text-[#7A1B2D]';
                iconContainer.className = 'w-10 h-10 rounded-full flex items-center justify-center shrink-0 bg-[#A3243C] text-white';
                iconContainer.innerHTML = '<svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>';
                title.innerText = 'CHECK-IN DITOLAK';
                message.innerText = data.message || 'Tiket tidak memenuhi syarat untuk check-in.';
                details.classList.add('hidden');
            }
        }

        function appendRecentCheckin(data) {
            const list = document.getElementById('recent-list');
            const emptyState = document.getElementById('empty-state');
            if (emptyState) emptyState.remove();

            const item = document.createElement('div');
            item.className = 'p-4 hover:bg-[#F9F4E4]/50 transition text-xs flex items-center justify-between border-b border-[#C78F76]/30 bg-[#D4E4EC]/30';
            item.innerHTML = `
                <div class="space-y-0.5">
                    <div class="font-bold text-[#321B1E]">${data.passenger_name}</div>
                    <div class="text-[11px] font-mono text-[#7A1B2D] font-semibold">${data.ticket_code}</div>
                    <div class="text-[10px] text-[#321B1E]/60">${data.route}</div>
                </div>
                <div class="text-right space-y-1">
                    <span class="inline-block px-2 py-0.5 rounded bg-[#D4E4EC] text-[#7A1B2D] font-mono font-bold text-xs border border-[#86A5BD]">
                        Kursi ${data.seat_number}
                    </span>
                    <div class="text-[10px] text-[#321B1E]/60">${data.checked_in_at}</div>
                </div>
            `;
            list.insertBefore(item, list.firstChild);
        }

        function startScanner() {
            const placeholder = document.getElementById('scanner-placeholder');
            const startBtn = document.getElementById('start-scan-btn');
            const stopBtn = document.getElementById('stop-scan-btn');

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
                alert('Gagal mengakses kamera: ' + err);
                stopScanner();
            });
        }

        function stopScanner() {
            if (html5QrcodeScanner) {
                html5QrcodeScanner.stop().then(() => {
                    html5QrcodeScanner.clear();
                    html5QrcodeScanner = null;
                }).catch(err => console.error(err));
            }
            document.getElementById('scanner-placeholder').classList.remove('hidden');
            document.getElementById('start-scan-btn').classList.remove('hidden');
            document.getElementById('stop-scan-btn').classList.add('hidden');
        }
    </script>
</body>
</html>

