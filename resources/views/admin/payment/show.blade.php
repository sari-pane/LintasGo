<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F9F4E4]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Transaksi Pembayaran - Admin LintasGo</title>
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
                    Detail Pembayaran
                </span>
            </div>
            <div>
                <a href="{{ route('admin.payments.index') }}" class="text-xs font-bold text-[#7A1B2D] hover:underline">
                    &larr; Kembali ke Daftar
                </a>
            </div>
        </div>
    </header>

    <main class="retro-container py-8 max-w-4xl mx-auto">
        <div class="bg-white border-2 border-[#C78F76] rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
            <div class="border-b border-[#C78F76]/40 pb-4 flex items-center justify-between">
                <div>
                    <h1 class="text-2xl font-black text-[#7A1B2D]" style="font-family: Georgia, serif;">Transaksi Pembayaran</h1>
                    <p class="text-xs text-[#321B1E]/70 mt-0.5">Rincian bukti dan verifikasi transaksi</p>
                </div>
                <a href="{{ route('admin.payments.index') }}" class="btn-retro-maroon px-4 py-2 rounded-xl text-xs font-bold">
                    Lihat Semua
                </a>
            </div>
            <p class="text-xs text-[#321B1E]/80 leading-relaxed">
                Silakan kelola transaksi dan verifikasi persetujuan bukti bayar melalui halaman utama verifikasi pembayaran.
            </p>
        </div>
    </main>
</body>
</html>
