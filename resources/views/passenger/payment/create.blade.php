<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F9F4E4]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Pemesanan #{{ $booking->booking_code }} - LintasGo</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <script src="https://cdn.tailwindcss.com"></script>
    @include('partials.payment-ticket-theme')
</head>
<body class="min-h-full font-sans antialiased text-[#321B1E] bg-[#F9F4E4] flex flex-col justify-between">

    {{-- Navigasi Atas Retro --}}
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
                <span class="text-xs font-bold uppercase tracking-wider text-[#7A1B2D]">Kasir Pembayaran Tiket</span>
            </div>
            <div class="flex items-center space-x-3">
                <a href="{{ route('armada.review') }}"
                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-[#7A1B2D] bg-[#D4E4EC] hover:bg-[#86A5BD]/40 border border-[#86A5BD] transition shadow-xs">
                    <svg class="w-4 h-4 text-[#7A1B2D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span>Buku Review Armada</span>
                </a>
                <a href="{{ url('/') }}" class="text-xs font-medium text-[#321B1E]/70 hover:text-[#7A1B2D] transition px-2 py-1">
                    &larr; Beranda
                </a>
            </div>
        </div>
    </header>

    <main class="retro-container py-8 sm:py-10 flex-1">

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

        {{-- Banner Kode Booking & Batas Waktu Pembayaran --}}
        <div class="mb-8 bg-white border-2 border-[#C78F76] rounded-3xl p-6 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-black text-[#7A1B2D]" style="font-family: Georgia, serif;">Pemesanan #{{ $booking->booking_code }}</h1>
                    @if ($booking->status === 'pending')
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#F9F4E4] text-[#7A1B2D] border border-[#C78F76]">
                            Menunggu Pembayaran
                        </span>
                    @elseif ($booking->status === 'waiting_verification')
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#D4E4EC] text-[#321B1E] border border-[#86A5BD]">
                            Menunggu Verifikasi Admin
                        </span>
                    @elseif ($booking->status === 'confirmed')
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#D4E4EC] text-[#7A1B2D] border border-[#7A1B2D]">
                            Terkonfirmasi
                        </span>
                    @elseif ($booking->status === 'cancelled')
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-slate-200 text-slate-700">
                            Dibatalkan
                        </span>
                    @elseif ($booking->status === 'expired')
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800">
                            Kedaluwarsa
                        </span>
                    @endif
                </div>
                <p class="text-xs text-[#321B1E]/70 mt-1">Harap transfer tepat sesuai total nominal dan unggah bukti sebelum batas waktu berakhir.</p>
            </div>

            <div class="flex items-center gap-4 bg-[#F9F4E4] rounded-2xl px-5 py-3 border border-[#C78F76]/60">
                <div class="p-2.5 bg-[#7A1B2D] text-[#F9F4E4] rounded-xl">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <div class="text-[11px] text-[#321B1E]/70 font-semibold uppercase tracking-wider">Batas Waktu Pembayaran</div>
                    <div class="text-sm font-black {{ $isExpired ? 'text-[#A3243C]' : 'text-[#7A1B2D]' }}">
                        {{ $booking->payment_deadline ? $booking->payment_deadline->format('d M Y, H:i') : '-' }} WIB
                        @if ($isExpired)
                            <span class="text-xs font-normal text-[#A3243C] ml-1">(Telah Lewat)</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Grid Utama 2 Kolom --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">

            {{-- Kolom Kiri: Panduan & Form Unggah (lg:col-span-7) --}}
            <div class="lg:col-span-7 space-y-6">

                @if ($booking->status === 'waiting_verification')
                    <div class="rounded-2xl border-2 border-[#86A5BD] bg-[#D4E4EC] p-6 text-[#321B1E] shadow-xs">
                        <div class="flex items-start gap-4">
                            <div class="p-2.5 bg-[#86A5BD] text-white rounded-xl">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-bold text-lg text-[#7A1B2D]">Bukti Pembayaran Sedang Diverifikasi</h3>
                                <p class="text-xs text-[#321B1E]/80 mt-1 leading-relaxed">
                                    Bukti pembayaran Anda sedang dalam peninjauan oleh petugas kami. Tiket resmi akan diterbitkan otomatis setelah verifikasi selesai.
                                </p>
                            </div>
                        </div>
                    </div>
                @elseif ($booking->status === 'confirmed')
                    <div class="rounded-2xl border-2 border-[#7A1B2D] bg-[#D4E4EC] p-6 text-[#321B1E] shadow-xs">
                        <div class="flex items-start gap-4">
                            <div class="p-2.5 bg-[#7A1B2D] text-[#F9F4E4] rounded-xl">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-bold text-lg text-[#7A1B2D]">Pembayaran Telah Diverifikasi</h3>
                                <p class="text-xs text-[#321B1E]/80 mt-1 leading-relaxed">
                                    Pemesanan Anda telah lunas dan terkonfirmasi. Silakan buka halaman E-Ticket untuk melihat boarding pass dan kode QR perjalanan.
                                </p>
                            </div>
                        </div>
                    </div>
                @elseif ($isExpired || $booking->status === 'expired')
                    <div class="rounded-2xl border-2 border-[#A3243C] bg-[#A3243C]/10 p-6 text-[#7A1B2D] shadow-xs">
                        <div class="flex items-start gap-4">
                            <div class="p-2.5 bg-[#A3243C] text-white rounded-xl">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="font-bold text-lg text-[#A3243C]">Batas Waktu Pembayaran Telah Habis</h3>
                                <p class="text-xs text-[#7A1B2D] mt-1 leading-relaxed">
                                    Batas waktu transfer telah berakhir. Bukti pembayaran tidak dapat diunggah kembali. Silakan lakukan pemesanan baru.
                                </p>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Panduan Metode Pembayaran --}}
                <div class="bg-white border-2 border-[#C78F76] rounded-3xl shadow-sm overflow-hidden">
                    <div class="border-b border-[#C78F76]/40 p-6 bg-[#F9F4E4]/60">
                        <h2 class="text-lg font-bold text-[#7A1B2D]" style="font-family: Georgia, serif;">Instruksi Pembayaran Vintage</h2>
                        <p class="text-xs text-[#321B1E]/70 mt-0.5">Pilih salah satu metode resmi di bawah ini dan transfer tepat sejumlah total tagihan.</p>
                    </div>

                    <div class="p-6">
                        <div class="grid grid-cols-2 gap-3 mb-6">
                            <button type="button" id="tab-qris-btn" onclick="selectGuideTab('qris')"
                                    class="flex items-center justify-center gap-2 py-3 px-4 rounded-xl border-2 text-xs font-bold transition border-[#7A1B2D] bg-[#F9F4E4] text-[#7A1B2D]">
                                <svg class="w-4 h-4 text-[#7A1B2D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
                                </svg>
                                QRIS Manual
                            </button>
                            <button type="button" id="tab-bank-btn" onclick="selectGuideTab('bank')"
                                    class="flex items-center justify-center gap-2 py-3 px-4 rounded-xl border-2 text-xs font-bold transition border-[#C78F76]/40 hover:border-[#7A1B2D] text-[#321B1E]">
                                <svg class="w-4 h-4 text-[#7A1B2D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                </svg>
                                Transfer Bank
                            </button>
                        </div>

                        {{-- Panduan QRIS --}}
                        <div id="guide-qris" class="space-y-4">
                            <div class="flex flex-col sm:flex-row items-center gap-6 p-5 bg-[#F9F4E4] border border-[#C78F76] rounded-2xl">
                                <div class="bg-white p-4 rounded-xl border border-[#C78F76] shadow-xs shrink-0 text-center">
                                    {{-- Mockup QR --}}
                                    <svg class="w-36 h-36 mx-auto text-[#321B1E]" viewBox="0 0 100 100" fill="currentColor">
                                        <rect x="5" y="5" width="30" height="30" rx="3" fill="#7A1B2D" />
                                        <rect x="10" y="10" width="20" height="20" fill="#ffffff" />
                                        <rect x="15" y="15" width="10" height="10" fill="#7A1B2D" />
                                        <rect x="65" y="5" width="30" height="30" rx="3" fill="#7A1B2D" />
                                        <rect x="70" y="10" width="20" height="20" fill="#ffffff" />
                                        <rect x="75" y="15" width="10" height="10" fill="#7A1B2D" />
                                        <rect x="5" y="65" width="30" height="30" rx="3" fill="#7A1B2D" />
                                        <rect x="10" y="70" width="20" height="20" fill="#ffffff" />
                                        <rect x="15" y="75" width="10" height="10" fill="#7A1B2D" />
                                        <rect x="42" y="8" width="6" height="6" fill="#321B1E" />
                                        <rect x="52" y="18" width="6" height="6" fill="#321B1E" />
                                        <rect x="42" y="42" width="16" height="16" rx="2" fill="#7A1B2D" />
                                        <rect x="65" y="42" width="8" height="8" fill="#321B1E" />
                                        <rect x="45" y="68" width="8" height="8" fill="#321B1E" />
                                        <rect x="68" y="82" width="8" height="8" fill="#321B1E" />
                                    </svg>
                                    <div class="mt-2 text-[10px] font-black text-[#7A1B2D] uppercase tracking-wider">QRIS STANDAR NASIONAL</div>
                                    <div class="text-[10px] text-[#321B1E]/60">PT Lintas Angkutan Nusantara</div>
                                </div>
                                <div class="space-y-2 text-xs">
                                    <div class="font-bold text-[#7A1B2D] text-sm">Cara Bayar QRIS:</div>
                                    <ol class="text-[#321B1E]/80 space-y-1.5 list-decimal list-inside leading-relaxed">
                                        <li>Buka m-Banking atau e-Wallet (BCA, Mandiri, GoPay, OVO, Dana).</li>
                                        <li>Pilih menu <strong>Scan QR / QRIS</strong>.</li>
                                        <li>Arahkan kamera ke kode QR di samping.</li>
                                        <li>Pastikan nominal transfer tepat: <strong class="text-[#7A1B2D]">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</strong>.</li>
                                        <li>Simpan resi / tangkapan layar pembayaran untuk diunggah di bawah.</li>
                                    </ol>
                                </div>
                            </div>
                        </div>

                        {{-- Panduan Transfer Bank --}}
                        <div id="guide-bank" class="space-y-3 hidden">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="p-4 rounded-xl border border-[#C78F76] bg-[#F9F4E4] space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold text-[#7A1B2D] uppercase px-2 py-0.5 bg-[#D4E4EC] rounded">Bank BCA</span>
                                        <button type="button" onclick="copyText('8040123456789', this)" class="text-xs text-[#7A1B2D] font-bold hover:underline">Salin</button>
                                    </div>
                                    <div class="text-base font-mono font-bold text-[#321B1E] tracking-wider">8040 1234 5678 9</div>
                                    <div class="text-[11px] text-[#321B1E]/70">a.n. PT Lintas Angkutan Nusantara</div>
                                </div>

                                <div class="p-4 rounded-xl border border-[#C78F76] bg-[#F9F4E4] space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold text-[#7A1B2D] uppercase px-2 py-0.5 bg-[#D4E4EC] rounded">Bank Mandiri</span>
                                        <button type="button" onclick="copyText('1370012345678', this)" class="text-xs text-[#7A1B2D] font-bold hover:underline">Salin</button>
                                    </div>
                                    <div class="text-base font-mono font-bold text-[#321B1E] tracking-wider">137-00-1234567-8</div>
                                    <div class="text-[11px] text-[#321B1E]/70">a.n. PT Lintas Angkutan Nusantara</div>
                                </div>

                                <div class="p-4 rounded-xl border border-[#C78F76] bg-[#F9F4E4] space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold text-[#7A1B2D] uppercase px-2 py-0.5 bg-[#D4E4EC] rounded">Bank BRI</span>
                                        <button type="button" onclick="copyText('012301001234567', this)" class="text-xs text-[#7A1B2D] font-bold hover:underline">Salin</button>
                                    </div>
                                    <div class="text-base font-mono font-bold text-[#321B1E] tracking-wider">0123 01 001234 56 7</div>
                                    <div class="text-[11px] text-[#321B1E]/70">a.n. PT Lintas Angkutan Nusantara</div>
                                </div>

                                <div class="p-4 rounded-xl border border-[#C78F76] bg-[#F9F4E4] space-y-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-[10px] font-bold text-[#7A1B2D] uppercase px-2 py-0.5 bg-[#D4E4EC] rounded">Bank BNI</span>
                                        <button type="button" onclick="copyText('0987654321', this)" class="text-xs text-[#7A1B2D] font-bold hover:underline">Salin</button>
                                    </div>
                                    <div class="text-base font-mono font-bold text-[#321B1E] tracking-wider">0987 654 321</div>
                                    <div class="text-[11px] text-[#321B1E]/70">a.n. PT Lintas Angkutan Nusantara</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Form Unggah Bukti Pembayaran --}}
                @if ($canPay)
                    <div class="bg-white border-2 border-[#C78F76] rounded-3xl shadow-sm overflow-hidden">
                        <div class="border-b border-[#C78F76]/40 p-6 bg-[#F9F4E4]/60">
                            <h2 class="text-lg font-bold text-[#7A1B2D]" style="font-family: Georgia, serif;">Unggah Bukti Bayar</h2>
                            <p class="text-xs text-[#321B1E]/70 mt-0.5">Kirimkan berkas tanda terima agar tiket segera diterbitkan.</p>
                        </div>

                        <form action="{{ route('payments.store', $booking) }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
                            @csrf

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-[#7A1B2D] mb-2">
                                    Metode Pembayaran yang Dipilih <span class="text-rose-500">*</span>
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <label class="flex items-center gap-3 p-4 rounded-xl border-2 cursor-pointer transition hover:bg-[#F9F4E4]/50 border-[#C78F76]/50 has-checked:border-[#7A1B2D] has-checked:bg-[#D4E4EC]/40">
                                        <input type="radio" name="payment_method" value="qris_manual" class="w-4 h-4 text-[#7A1B2D] focus:ring-[#7A1B2D]" {{ old('payment_method', 'qris_manual') === 'qris_manual' ? 'checked' : '' }}>
                                        <div>
                                            <div class="text-xs font-bold text-[#7A1B2D]">QRIS Manual</div>
                                            <div class="text-[11px] text-[#321B1E]/70">Scan QR Code via aplikasi ponsel</div>
                                        </div>
                                    </label>

                                    <label class="flex items-center gap-3 p-4 rounded-xl border-2 cursor-pointer transition hover:bg-[#F9F4E4]/50 border-[#C78F76]/50 has-checked:border-[#7A1B2D] has-checked:bg-[#D4E4EC]/40">
                                        <input type="radio" name="payment_method" value="bank_transfer_manual" class="w-4 h-4 text-[#7A1B2D] focus:ring-[#7A1B2D]" {{ old('payment_method') === 'bank_transfer_manual' ? 'checked' : '' }}>
                                        <div>
                                            <div class="text-xs font-bold text-[#7A1B2D]">Transfer Bank Manual</div>
                                            <div class="text-[11px] text-[#321B1E]/70">BCA, Mandiri, BRI, BNI</div>
                                        </div>
                                    </label>
                                </div>
                                @error('payment_method')
                                    <p class="mt-1.5 text-xs text-[#A3243C] font-semibold">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="proof" class="block text-xs font-bold uppercase tracking-wider text-[#7A1B2D] mb-2">
                                    Berkas Bukti Transaksi <span class="text-rose-500">*</span>
                                </label>
                                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-[#C78F76] border-dashed rounded-2xl hover:border-[#7A1B2D] transition bg-[#F9F4E4]/40">
                                    <div class="space-y-2 text-center">
                                        <svg class="mx-auto h-10 w-10 text-[#C78F76]" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                            <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                        <div class="flex text-xs text-[#321B1E] justify-center">
                                            <label for="proof" class="relative cursor-pointer bg-[#F9F4E4] rounded-md font-bold text-[#7A1B2D] hover:underline px-2 py-0.5 border border-[#C78F76]">
                                                <span>Pilih Berkas</span>
                                                <input id="proof" name="proof" type="file" class="sr-only" accept=".jpg,.jpeg,.png,.pdf" onchange="previewFileName(this)">
                                            </label>
                                            <p class="pl-2 pt-0.5 text-xs text-[#321B1E]/70">atau seret file ke sini</p>
                                        </div>
                                        <p id="file-name-display" class="text-xs font-bold text-[#7A1B2D]"></p>
                                        <p class="text-[11px] text-[#321B1E]/60">Format: JPG, JPEG, PNG, PDF (Maks. 2 MB)</p>
                                    </div>
                                </div>
                                @error('proof')
                                    <p class="mt-1.5 text-xs text-[#A3243C] font-semibold">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <button type="submit" class="w-full flex items-center justify-center gap-2 py-3.5 px-6 rounded-2xl btn-retro-maroon font-bold text-xs shadow-md uppercase tracking-wider">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    Kirim Bukti Pembayaran
                                </button>
                            </div>
                        </form>
                    </div>
                @endif

            </div>

            {{-- Kolom Kanan: Ringkasan Pemesanan & Riwayat Pembayaran (lg:col-span-5) --}}
            <div class="lg:col-span-5 space-y-6">

                {{-- Card Ringkasan Pemesanan --}}
                <div class="bg-white border-2 border-[#C78F76] rounded-3xl shadow-sm overflow-hidden">
                    <div class="border-b border-[#C78F76]/40 p-6 bg-[#F9F4E4]/60 flex items-center justify-between">
                        <div>
                            <h2 class="text-lg font-bold text-[#7A1B2D]" style="font-family: Georgia, serif;">Ringkasan Perjalanan</h2>
                            <div class="text-[11px] text-[#321B1E]/70">Kode: <span class="font-mono font-bold text-[#7A1B2D]">{{ $booking->booking_code }}</span></div>
                        </div>
                        <a href="{{ route('armada.review') }}" class="text-[11px] font-bold text-[#7A1B2D] bg-[#D4E4EC] px-2.5 py-1 rounded-lg border border-[#86A5BD] hover:underline">
                            Lihat Bus &rarr;
                        </a>
                    </div>

                    <div class="p-6 space-y-4">
                        {{-- Rute --}}
                        <div class="bg-[#F9F4E4] rounded-2xl p-4 border border-[#C78F76]/60 space-y-2">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#86A5BD]">Rute Keberangkatan</span>
                            <div class="flex items-center gap-2 text-sm font-black text-[#321B1E]">
                                <span>{{ $booking->schedule->route->origin ?? 'Asal' }}</span>
                                <span class="text-[#7A1B2D]">&rarr;</span>
                                <span>{{ $booking->schedule->route->destination ?? 'Tujuan' }}</span>
                            </div>
                            <div class="text-xs text-[#321B1E]/80 flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-[#7A1B2D]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span>{{ $booking->schedule->departure_time ? $booking->schedule->departure_time->format('l, d M Y, H:i') : '-' }} WIB</span>
                            </div>
                            @if ($booking->schedule->vehicle)
                                <div class="text-[11px] text-[#321B1E]/70">
                                    Armada: <strong>{{ $booking->schedule->vehicle->brand }} ({{ $booking->schedule->vehicle->plate_number }})</strong>
                                </div>
                            @endif
                        </div>

                        {{-- Kursi Penumpang --}}
                        <div>
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-[#86A5BD] mb-2 block">Daftar Kursi Terpilih</span>
                            <div class="space-y-1.5">
                                @forelse ($booking->bookingSeats as $idx => $bs)
                                    <div class="flex items-center justify-between text-xs p-2.5 rounded-xl bg-[#F9F4E4] border border-[#C78F76]/40">
                                        <div class="flex items-center gap-2">
                                            <span class="w-5 h-5 rounded-full bg-[#7A1B2D] text-[#F9F4E4] flex items-center justify-center font-bold text-[10px]">
                                                {{ $idx + 1 }}
                                            </span>
                                            <span class="font-bold text-[#321B1E]">{{ $bs->passenger_name }}</span>
                                        </div>
                                        <span class="font-mono font-bold px-2 py-0.5 rounded bg-[#D4E4EC] text-[#7A1B2D] border border-[#86A5BD]">
                                            Kursi {{ $bs->seat->seat_number ?? '-' }}
                                        </span>
                                    </div>
                                @empty
                                    <p class="text-xs text-slate-400">Tidak ada kursi.</p>
                                @endforelse
                            </div>
                        </div>

                        {{-- Total Pembayaran --}}
                        <div class="pt-4 border-t border-[#C78F76]/40">
                            <div class="flex items-center justify-between text-xs text-[#321B1E]/70 mb-1">
                                <span>Jumlah Penumpang</span>
                                <span>{{ $booking->total_passengers }} Orang</span>
                            </div>
                            <div class="flex items-center justify-between pt-1">
                                <span class="text-xs font-bold uppercase tracking-wider text-[#7A1B2D]">Total Tagihan</span>
                                <span class="text-2xl font-black text-[#7A1B2D] font-mono">
                                    Rp {{ number_format($booking->total_amount, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Riwayat Percobaan Pembayaran --}}
                <div class="bg-white border-2 border-[#C78F76] rounded-3xl shadow-sm overflow-hidden">
                    <div class="border-b border-[#C78F76]/40 p-6 bg-[#F9F4E4]/60 flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-[#7A1B2D]" style="font-family: Georgia, serif;">Riwayat Pembayaran</h2>
                            <p class="text-[11px] text-[#321B1E]/60">Catatan pengunggahan bukti</p>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#D4E4EC] text-[#7A1B2D]">
                            {{ $booking->payments->count() }} Percobaan
                        </span>
                    </div>

                    <div class="p-6 space-y-3">
                        @forelse ($booking->payments as $payment)
                            <div class="p-4 rounded-xl border {{ $payment->status === 'rejected' ? 'border-[#A3243C] bg-[#A3243C]/5' : ($payment->status === 'verified' ? 'border-[#7A1B2D] bg-[#D4E4EC]/30' : 'border-[#C78F76]/60 bg-[#F9F4E4]') }} space-y-2">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span class="text-xs font-bold text-[#7A1B2D]">Percobaan #{{ $payment->attempt_number }}</span>
                                        <span class="text-[10px] text-[#321B1E]/70 font-mono">
                                            ({{ $payment->payment_method === 'qris_manual' ? 'QRIS' : 'Transfer Bank' }})
                                        </span>
                                    </div>

                                    @if ($payment->status === 'pending_verification')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#D4E4EC] text-[#321B1E] border border-[#86A5BD]">
                                            Menunggu Verifikasi
                                        </span>
                                    @elseif ($payment->status === 'verified')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#7A1B2D] text-[#F9F4E4]">
                                            Terverifikasi
                                        </span>
                                    @elseif ($payment->status === 'rejected')
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold bg-[#A3243C] text-white">
                                            Ditolak
                                        </span>
                                    @endif
                                </div>

                                <div class="flex items-center justify-between text-xs text-[#321B1E]/70 pt-1">
                                    <span>Nominal: <strong class="text-[#321B1E]">Rp {{ number_format($payment->amount, 0, ',', '.') }}</strong></span>
                                    <span>{{ $payment->created_at ? $payment->created_at->format('d/m/Y H:i') : '-' }} WIB</span>
                                </div>

                                @if ($payment->status === 'rejected' && $payment->rejection_reason)
                                    <div class="mt-2 rounded-lg bg-[#A3243C]/10 border border-[#A3243C] p-2.5 text-xs text-[#7A1B2D]">
                                        <span class="font-bold">Alasan Penolakan:</span>
                                        <p class="mt-0.5 text-[#A3243C]">{{ $payment->rejection_reason }}</p>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="text-center py-6 text-slate-400 text-xs">
                                Belum ada riwayat bukti pembayaran.
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>

        </div>

    </main>

    {{-- Footer Retro --}}
    <footer class="no-print bg-[#F9F4E4] border-t-2 border-[#C78F76]/40 py-6 text-center text-xs text-[#321B1E]/60">
        <p>&copy; {{ date('Y') }} PT Lintas Angkutan Nusantara. Kenyamanan & Keselamatan Perjalanan Anda Prioritas Kami.</p>
    </footer>

    <script>
        function selectGuideTab(type) {
            const qrisBtn = document.getElementById('tab-qris-btn');
            const bankBtn = document.getElementById('tab-bank-btn');
            const qrisGuide = document.getElementById('guide-qris');
            const bankGuide = document.getElementById('guide-bank');

            if (type === 'qris') {
                qrisBtn.className = 'flex items-center justify-center gap-2 py-3 px-4 rounded-xl border-2 text-xs font-bold transition border-[#7A1B2D] bg-[#F9F4E4] text-[#7A1B2D]';
                bankBtn.className = 'flex items-center justify-center gap-2 py-3 px-4 rounded-xl border-2 text-xs font-bold transition border-[#C78F76]/40 hover:border-[#7A1B2D] text-[#321B1E]';
                qrisGuide.classList.remove('hidden');
                bankGuide.classList.add('hidden');
            } else {
                bankBtn.className = 'flex items-center justify-center gap-2 py-3 px-4 rounded-xl border-2 text-xs font-bold transition border-[#7A1B2D] bg-[#F9F4E4] text-[#7A1B2D]';
                qrisBtn.className = 'flex items-center justify-center gap-2 py-3 px-4 rounded-xl border-2 text-xs font-bold transition border-[#C78F76]/40 hover:border-[#7A1B2D] text-[#321B1E]';
                bankGuide.classList.remove('hidden');
                qrisGuide.classList.add('hidden');
            }
        }

        function previewFileName(input) {
            const display = document.getElementById('file-name-display');
            if (input.files && input.files[0]) {
                const file = input.files[0];
                const sizeMb = (file.size / (1024 * 1024)).toFixed(2);
                display.innerText = 'Berkas terpilih: ' + file.name + ' (' + sizeMb + ' MB)';
            } else {
                display.innerText = '';
            }
        }

        function copyText(text, btnElement) {
            navigator.clipboard.writeText(text).then(() => {
                const originalText = btnElement.innerText;
                btnElement.innerText = 'Tersalin!';
                setTimeout(() => { btnElement.innerText = originalText; }, 2000);
            }).catch(err => alert('Gagal menyalin: ' + err));
        }
    </script>
</body>
</html>
