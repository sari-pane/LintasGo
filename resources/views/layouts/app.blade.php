<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'LintasGo - Sistem Pemesanan & Operasional Travel Antar Kota')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        display: ['"Bricolage Grotesque"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                        sans: ['Figtree', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        maroon: '#7A1B2D',
                        vred: '#A3243C',
                        cream: '#F9F4E4',
                        dusk: '#86A5BD',
                        mist: '#D4E4EC',
                        gold: '#C78F76',
                        ink: '#321B1E',
                    }
                }
            }
        }
    </script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>

    <style>
        :root {
            --color-maroon: #7A1B2D;
            --color-vred: #A3243C;
            --color-cream: #F9F4E4;
            --color-dusk: #86A5BD;
            --color-mist: #D4E4EC;
            --color-gold: #C78F76;
            --color-ink: #321B1E;
            --font-display: 'Bricolage Grotesque', ui-sans-serif, system-ui, sans-serif;
            --font-sans: 'Figtree', ui-sans-serif, system-ui, sans-serif;
        }

        body {
            background: linear-gradient(180deg, #F8DCC8 0%, #F9F4E4 34%, #E9D6C9 70%, #D9C2B8 100%) fixed;
            color: var(--color-ink);
            font-family: var(--font-sans);
            overflow-x: hidden;
        }

        body::after {
            content: '';
            position: fixed;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            opacity: .07;
            mix-blend-mode: multiply;
            background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='160' height='160'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2' stitchTiles='stitch'/></filter><rect width='100%' height='100%' filter='url(%23n)'/></svg>");
        }

        h1, h2, h3, .font-display {
            letter-spacing: -0.02em;
        }

        .scene {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
        }

        .navbar-glass {
            background: rgba(253, 251, 244, 0.78);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(122, 27, 45, 0.14);
            box-shadow: 0 8px 24px -14px rgba(50, 27, 30, 0.25);
        }

        .nav-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 0.95rem;
            border-radius: 9999px;
            color: var(--color-ink);
            transition: background .2s, color .2s, transform .2s;
            white-space: nowrap;
        }

        .nav-pill:hover {
            background: rgba(255, 255, 255, 0.85);
            transform: translateY(-1px);
        }

        .nav-pill.is-active {
            background: linear-gradient(145deg, var(--color-maroon), var(--color-vred));
            color: var(--color-cream);
            box-shadow: 0 8px 18px -6px rgba(122, 27, 45, 0.45);
        }

        .soft-rail {
            background: rgba(253, 251, 244, 0.9);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(199, 143, 118, 0.35);
            box-shadow: 0 10px 26px rgba(50, 27, 30, 0.07);
        }

        .soft-card {
            background: rgba(253, 251, 244, 0.93);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(199, 143, 118, 0.35);
            box-shadow: 0 12px 28px -10px rgba(50, 27, 30, 0.10);
        }

        .panel { border-radius: 2rem; }
        .panel-sm { border-radius: 1.5rem; }

        .field-label {
            display: block;
            margin-bottom: 0.375rem;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--color-ink);
        }

        .field-input {
            width: 100%;
            padding: 0.625rem 1rem;
            border-radius: 1rem;
            background: #fff;
            border: 1px solid rgba(199, 143, 118, 0.4);
            font-size: 0.875rem;
            color: var(--color-ink);
            transition: border-color .2s, box-shadow .2s;
        }

        .field-input::placeholder { color: rgba(50, 27, 30, 0.4); }

        .field-input:focus {
            outline: none;
            border-color: var(--color-maroon);
            box-shadow: 0 0 0 3px rgba(122, 27, 45, 0.12);
        }

        .field-input.is-invalid { border-color: var(--color-vred); }
        .field-hint { margin-top: 0.25rem; font-size: 0.6875rem; color: rgba(50, 27, 30, 0.6); }
        .field-error { margin-top: 0.25rem; font-size: 0.75rem; color: var(--color-vred); }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.375rem;
            padding: 0.625rem 1.25rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1.25;
            cursor: pointer;
            transition: background-color .2s, color .2s, box-shadow .2s, opacity .2s;
        }

        .btn:disabled { opacity: 0.5; cursor: not-allowed; }

        .btn-block {
            display: flex;
            width: 100%;
            padding-top: 0.875rem;
            padding-bottom: 0.875rem;
            border-radius: 1rem;
            font-size: 0.875rem;
        }

        .btn-primary {
            background: var(--color-maroon);
            color: var(--color-cream);
            box-shadow: 0 8px 18px -8px rgba(122, 27, 45, 0.55);
        }

        .btn-primary:hover:not(:disabled) { background: var(--color-vred); }

        .btn-ghost {
            background: #fff;
            color: var(--color-ink);
            border: 1px solid rgba(199, 143, 118, 0.4);
        }

        .btn-ghost:hover:not(:disabled) {
            color: var(--color-maroon);
            border-color: var(--color-maroon);
        }

        .btn-danger-soft {
            background: #fef2f2;
            color: var(--color-vred);
        }

        .btn-danger-soft:hover:not(:disabled) {
            background: var(--color-vred);
            color: var(--color-cream);
        }

        .btn-sm { padding: 0.375rem 0.75rem; border-radius: 0.75rem; }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.125rem 0.625rem;
            border-radius: 9999px;
            font-size: 0.625rem;
            font-weight: 700;
        }

        .badge-success { background: #d1fae5; color: #065f46; }
        .badge-muted { background: rgba(50, 27, 30, 0.1); color: rgba(50, 27, 30, 0.6); }
        .badge-warning { background: #fef3c7; color: #92400e; }
        .badge-brand { background: var(--color-maroon); color: var(--color-cream); }

        .qr-box {
            display: block;
            max-width: 100%;
            background: #fff;
            border: 1px solid rgba(199, 143, 118, 0.4);
            border-radius: 1rem;
            padding: 0.25rem;
            overflow: hidden;
        }

        .organic-frame {
            border-radius: 2rem;
            box-shadow: 0 16px 36px -12px rgba(50, 27, 30, 0.16);
            border: 2px solid rgba(199, 143, 118, 0.45);
        }

        .wavy-backdrop-container {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 440px;
            z-index: 0;
            overflow: hidden;
            pointer-events: none;
        }

        .wavy-bg-image {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            transition: opacity 0.85s ease;
        }

        .wavy-bg-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(
                180deg,
                rgba(122, 27, 45, 0.88) 0%,
                rgba(50, 27, 30, 0.72) 52%,
                rgba(249, 244, 228, 0.90) 88%,
                var(--color-cream) 100%
            );
        }

        .wavy-svg-bottom {
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100%;
            height: 115px;
            display: block;
        }

        .sidebar-btn {
            background: #FFFFFF;
            color: var(--color-ink);
            box-shadow: 0 6px 14px rgba(50, 27, 30, 0.06), inset 0 0 0 1px rgba(199, 143, 118, 0.25);
            transition: all 0.28s cubic-bezier(0.25, 1, 0.5, 1);
        }

        .sidebar-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(122, 27, 45, 0.14);
        }

        .sidebar-btn.active {
            background: linear-gradient(145deg, var(--color-maroon), var(--color-vred));
            color: var(--color-cream);
            box-shadow: 0 12px 24px -4px rgba(122, 27, 45, 0.42);
        }

        .ticket-perspective { perspective: 1400px; }

        .ticket-card-inner {
            position: relative;
            width: 100%;
            height: 100%;
            transition: transform 0.8s cubic-bezier(0.34, 1.56, 0.64, 1);
            transform-style: preserve-3d;
        }

        .ticket-card-inner.is-flipped { transform: rotateY(180deg); }

        .ticket-face {
            position: absolute;
            inset: 0;
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
            border-radius: 2rem;
            overflow: hidden;
        }

        .ticket-back { transform: rotateY(180deg); }

        .holo-sheen {
            background: linear-gradient(
                120deg,
                transparent 20%,
                rgba(255, 255, 255, 0.35) 40%,
                rgba(199, 143, 118, 0.35) 50%,
                rgba(212, 228, 236, 0.35) 60%,
                transparent 80%
            );
            mix-blend-mode: overlay;
            pointer-events: none;
        }

        .book-scene { perspective: 2000px; }

        .book-wrapper {
            position: relative;
            transform-style: preserve-3d;
            transition: transform 0.9s cubic-bezier(0.25, 1, 0.5, 1);
        }

        .book-cover-front {
            transform-origin: left center;
            transform-style: preserve-3d;
            transition: transform 1.1s cubic-bezier(0.645, 0.045, 0.355, 1);
        }

        .book-wrapper.is-open .book-cover-front { transform: rotateY(-165deg); }

        .book-cover-front-outer,
        .book-cover-front-inner {
            position: absolute;
            inset: 0;
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
        }

        .book-cover-front-inner { transform: rotateY(180deg); }

        .leather-maroon {
            background-color: var(--color-maroon);
            background-image:
                radial-gradient(rgba(249, 244, 228, 0.07) 1px, transparent 0),
                linear-gradient(145deg, #8B2035 0%, #58111F 100%);
            background-size: 14px 14px, 100% 100%;
            box-shadow:
                inset 6px 0 16px rgba(50, 27, 30, 0.5),
                inset -2px 0 6px rgba(249, 244, 228, 0.2),
                14px 20px 36px rgba(50, 27, 30, 0.28);
        }

        @keyframes pageFlipForward {
            0% { transform: rotateY(0deg); opacity: 1; }
            50% { transform: rotateY(-90deg); opacity: 0.65; }
            100% { transform: rotateY(-180deg); opacity: 0; }
        }

        .page-turning {
            transform-origin: left center;
            animation: pageFlipForward 0.52s ease-in-out forwards;
        }

        @keyframes stampImpact {
            0% { transform: scale(2.5) rotate(-18deg); opacity: 0; }
            65% { transform: scale(0.94) rotate(-11deg); opacity: 1; }
            100% { transform: scale(1) rotate(-11deg); opacity: 0.94; }
        }

        .stamp-badge {
            animation: stampImpact 0.35s cubic-bezier(0.22, 1, 0.36, 1) forwards;
            border-style: double;
            border-width: 4px;
            letter-spacing: 0.14em;
        }

        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: rgba(249, 244, 228, 0.5); }
        ::-webkit-scrollbar-thumb { background: rgba(122, 27, 45, 0.28); border-radius: 9999px; }

        @media print {
            .wavy-backdrop-container,
            .scene {
                display: none !important;
            }

            body {
                background: #fff !important;
            }
        }
    </style>

    @stack('styles')
</head>

<body class="@yield('body-class', 'min-h-screen flex flex-col relative selection:bg-maroon selection:text-cream')">

    <div class="scene no-print">
        <img src="{{ asset('images/golden hour.jpeg') }}"
             alt="Latar Belakang Perjalanan LintasGo"
             class="w-full h-full object-cover object-center">

        <div style="background: linear-gradient(180deg, rgba(249, 244, 228, 0.25) 0%, rgba(249, 244, 228, 0.45) 55%, rgba(249, 244, 228, 0.65) 100%);"
             class="absolute inset-0"></div>
    </div>

    <div id="toast-container" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none no-print"></div>

    <!-- Modal Konfirmasi Global -->
    <div id="confirm-modal"
         class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4 bg-ink/55 backdrop-blur-sm no-print"
         role="dialog"
         aria-modal="true"
         aria-labelledby="confirm-title">

        <div class="rounded-[2rem] max-w-md w-full p-7
            bg-gradient-to-br from-[#fffaf0] via-[#f8eadb] to-[#ead2c2]
            border-2 border-gold/70
            shadow-[0_24px_80px_rgba(35,20,20,0.4)]">

            <div class="w-14 h-14 rounded-2xl bg-red-100 text-vred flex items-center justify-center mx-auto mb-5">
                <svg xmlns="http://www.w3.org/2000/svg" width="27" height="27"
                     viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 9v4"/>
                    <path d="M12 17h.01"/>
                    <path d="M10.3 3.9 2.5 17.4a2 2 0 0 0 1.7 3h15.6a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/>
                </svg>
            </div>

            <h3 id="confirm-title" class="font-display text-2xl text-ink text-center">
                Konfirmasi Tindakan
            </h3>

            <p id="confirm-message" class="text-sm text-ink/70 mt-2 leading-relaxed text-center">
                Apakah kamu yakin ingin melanjutkan tindakan ini?
            </p>

            <div class="flex justify-center gap-3 mt-7">
                <button type="button" id="confirm-cancel" class="btn btn-ghost">
                    Batal
                </button>

                <button type="button" id="confirm-accept" class="btn btn-danger-soft">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    @guest
        <div id="login-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink/45 backdrop-blur-md transition-opacity">
            <div class="soft-card rounded-[2rem] max-w-md w-full p-7 border-2 border-white relative shadow-2xl">
                <button type="button" onclick="closeLoginModal()" class="absolute top-5 right-5 w-9 h-9 rounded-full bg-cream hover:bg-mist text-ink flex items-center justify-center font-bold transition cursor-pointer">✕</button>

                <div class="w-12 h-12 rounded-2xl bg-maroon text-cream font-display text-2xl flex items-center justify-center mb-4 shadow-md">L</div>
                <h3 class="font-display text-2xl text-ink">Masuk ke LintasGo</h3>

                <p class="text-xs text-ink/70 mt-1 leading-relaxed">
                    Pengunjung tanpa akun hanya dapat melihat daftar <strong>Rute Umum</strong>. Silakan masuk terlebih dahulu untuk mencari jadwal berdasarkan tanggal, memilih kursi, atau mengakses E-Tiket.
                </p>

                <form method="POST" action="{{ route('login.attempt') }}" class="space-y-3 mt-5">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Email Akun</label>
                        <input type="email" name="email" required placeholder="nama@email.com" class="w-full px-4 py-2.5 rounded-2xl bg-white border border-gold/40 text-sm text-ink focus:outline-none focus:border-maroon">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-ink mb-1">Kata Sandi</label>
                        <input type="password" name="password" required placeholder="••••••••" class="w-full px-4 py-2.5 rounded-2xl bg-white border border-gold/40 text-sm text-ink focus:outline-none focus:border-maroon">
                    </div>

                    <div class="flex items-center justify-between text-xs text-ink/70 pt-1">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="remember" class="rounded border-gold/40 text-maroon focus:ring-maroon">
                            <span>Ingat saya</span>
                        </label>

                        <a href="{{ route('register') }}" class="font-semibold text-maroon hover:underline">Daftar Akun Baru</a>
                    </div>

                    <button type="submit" class="w-full mt-2 py-3 px-4 rounded-2xl bg-maroon hover:bg-vred text-cream font-semibold text-xs sm:text-sm shadow-lg transition cursor-pointer">
                        Masuk Sekarang
                    </button>
                </form>

                <div class="my-3.5 flex items-center gap-3">
                    <span class="h-px flex-1 bg-gold/30"></span>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-ink/50">atau</span>
                    <span class="h-px flex-1 bg-gold/30"></span>
                </div>

                <a href="{{ route('auth.google') }}" class="w-full py-2.5 px-4 rounded-2xl bg-white hover:bg-cream border border-gold/40 text-ink font-semibold text-xs shadow-sm transition flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                        <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                        <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
                    </svg>
                    <span>Masuk dengan Google</span>
                </a>

                <div class="mt-4 pt-3 border-t border-gold/25 flex items-center justify-between text-xs text-ink/70">
                    <span>Petugas Operasional?</span>
                    <a href="{{ route('admin.login') }}" class="font-bold text-ink hover:text-maroon transition">Portal Login Admin →</a>
                </div>
            </div>
        </div>
    @endguest

    @yield('content')

    <script>
        let audioCtx = null;
        let isMusicOn = false;
        let musicTimer = null;

        function ensureAudio() {
            if (!audioCtx) {
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                if (AudioContextClass) audioCtx = new AudioContextClass();
            }

            if (audioCtx && audioCtx.state === 'suspended') audioCtx.resume();
        }

        function startAmbientMusic() {
            ensureAudio();

            if (!audioCtx || isMusicOn) return;

            isMusicOn = true;

            const statusEl = document.getElementById('audio-status-text');
            if (statusEl) statusEl.textContent = 'Musik ON';

            const melodyChords = [
                [261.63, 329.63, 392.00],
                [293.66, 349.23, 440.00],
                [220.00, 261.63, 329.63],
                [196.00, 246.94, 392.00]
            ];

            let idx = 0;

            const playStep = () => {
                if (!isMusicOn || !audioCtx) return;

                const now = audioCtx.currentTime;
                const notes = melodyChords[idx % melodyChords.length];

                notes.forEach((freq, i) => {
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();

                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now + i * 0.14);
                    gain.gain.setValueAtTime(0.0001, now + i * 0.14);
                    gain.gain.exponentialRampToValueAtTime(0.025, now + i * 0.14 + 0.35);
                    gain.gain.exponentialRampToValueAtTime(0.0001, now + 2.9);

                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.start(now + i * 0.14);
                    osc.stop(now + 3.0);
                });

                idx++;
            };

            playStep();
            musicTimer = setInterval(playStep, 2800);
        }

        function stopAmbientMusic() {
            isMusicOn = false;

            if (musicTimer) clearInterval(musicTimer);

            const statusEl = document.getElementById('audio-status-text');
            if (statusEl) statusEl.textContent = 'Musik OFF';
        }

        function toggleAudio() {
            if (isMusicOn) {
                stopAmbientMusic();
                showToast('Musik latar dijeda', 'info');
            } else {
                startAmbientMusic();
                showToast('Musik latar LintasGo diputar', 'success');
            }
        }

        function playTone(freqStart, freqEnd, duration = 0.25) {
            ensureAudio();

            if (!audioCtx) return;

            const now = audioCtx.currentTime;
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();

            osc.type = 'sine';
            osc.frequency.setValueAtTime(freqStart, now);
            osc.frequency.exponentialRampToValueAtTime(freqEnd, now + duration);
            gain.gain.setValueAtTime(0.08, now);
            gain.gain.exponentialRampToValueAtTime(0.001, now + duration);

            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.start(now);
            osc.stop(now + duration + 0.02);
        }

        function openLoginModal() {
            playTone(440, 560, 0.15);

            const modal = document.getElementById('login-modal');

            if (modal) modal.classList.remove('hidden');
            else window.location.href = '{{ route('login') }}';
        }

        function closeLoginModal() {
            const modal = document.getElementById('login-modal');

            if (modal) modal.classList.add('hidden');
        }

        function showToast(msg, type = 'info') {
            const box = document.getElementById('toast-container');

            if (!box) return;

            const el = document.createElement('div');

            const styles = {
                success: 'bg-maroon text-cream border-gold',
                error: 'bg-vred text-cream border-cream',
                info: 'bg-ink text-cream border-gold'
            };

            el.className = `px-4 py-3 rounded-2xl border ${styles[type] || styles.info} text-xs font-semibold shadow-xl transition-all duration-300 translate-y-2 opacity-0 pointer-events-auto`;
            el.textContent = msg;

            box.appendChild(el);

            requestAnimationFrame(() => el.classList.remove('translate-y-2', 'opacity-0'));

            setTimeout(() => {
                el.classList.add('opacity-0', 'translate-y-2');
                setTimeout(() => el.remove(), 300);
            }, 3500);
        }

        // ==========================================
        // SISTEM MODAL KONFIRMASI GLOBAL
        // ==========================================

        let pendingConfirmForm = null;

        function confirmFormSubmission(
            form,
            message,
            title = 'Konfirmasi Tindakan',
            confirmText = 'Ya, Lanjutkan'
        ) {
            if (form.dataset.confirmed === 'true') {
                delete form.dataset.confirmed;
                return true;
            }

            const modal = document.getElementById('confirm-modal');
            const titleElement = document.getElementById('confirm-title');
            const messageElement = document.getElementById('confirm-message');
            const acceptButton = document.getElementById('confirm-accept');
            const cancelButton = document.getElementById('confirm-cancel');

            if (!modal || !titleElement || !messageElement || !acceptButton || !cancelButton) {
                showToast('Komponen modal konfirmasi tidak lengkap.', 'error');
                return false;
            }

            pendingConfirmForm = form;

            titleElement.textContent = title;
            messageElement.textContent = message;
            acceptButton.textContent = confirmText;

            modal.classList.remove('hidden');
            cancelButton.focus();

            return false;
        }

        function closeConfirmModal() {
            const modal = document.getElementById('confirm-modal');

            if (modal) {
                modal.classList.add('hidden');
            }

            pendingConfirmForm = null;
        }

        const confirmModal = document.getElementById('confirm-modal');
        const confirmCancelButton = document.getElementById('confirm-cancel');
        const confirmAcceptButton = document.getElementById('confirm-accept');

        if (confirmCancelButton) {
            confirmCancelButton.addEventListener('click', closeConfirmModal);
        }

        if (confirmAcceptButton) {
            confirmAcceptButton.addEventListener('click', function () {
                if (!pendingConfirmForm) return;

                const form = pendingConfirmForm;
                pendingConfirmForm = null;

                closeConfirmModal();

                form.dataset.confirmed = 'true';
                form.requestSubmit();
            });
        }

        if (confirmModal) {
            confirmModal.addEventListener('click', function (event) {
                if (event.target === confirmModal) {
                    closeConfirmModal();
                }
            });
        }

        document.addEventListener('keydown', function (event) {
            const modal = document.getElementById('confirm-modal');

            if (event.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeConfirmModal();
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            @if (session('success'))
                showToast(@json(session('success')), 'success');
            @endif

            @if (session('error'))
                showToast(@json(session('error')), 'error');
            @endif

            @if ($errors->any())
                showToast(@json($errors->first()), 'error');
            @endif
        });
    </script>

    <div id="cookie-banner" class="hidden fixed bottom-4 right-4 left-4 md:left-auto md:max-w-sm z-50 soft-card rounded-2xl p-4 border border-gold/40 shadow-xl no-print">
        <p class="text-xs text-ink/80 leading-relaxed">
            <strong>LintasGo</strong> menggunakan cookie untuk menjaga sesi login dan keamanan transaksi pemesanan tiket Anda.
        </p>

        <div class="flex items-center justify-end gap-2 mt-3">
            <button type="button" onclick="saveCookieConsent('essential')" class="px-3 py-1.5 rounded-xl bg-white border border-gold/40 text-xs font-semibold text-ink hover:bg-mist transition cursor-pointer">
                Esensial Saja
            </button>

            <button type="button" onclick="saveCookieConsent('all')" class="px-4 py-1.5 rounded-xl bg-maroon text-cream text-xs font-semibold hover:bg-vred transition cursor-pointer">
                Setuju
            </button>
        </div>
    </div>

    <script>
        const COOKIE_KEY = 'lintasgo_consent';

        function saveCookieConsent(val) {
            document.cookie = `${COOKIE_KEY}=${val}; max-age=${60 * 60 * 24 * 180}; path=/; SameSite=Lax`;

            document.getElementById('cookie-banner')?.classList.add('hidden');

            if (typeof showToast === 'function') {
                showToast('Preferensi cookie disimpan.', 'success');
            }
        }

        if (!document.cookie.split('; ').some(row => row.startsWith(`${COOKIE_KEY}=`))) {
            document.getElementById('cookie-banner')?.classList.remove('hidden');
        }
    </script>

    <script>
        (function () {
            const EYE = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';

            const EYE_OFF = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19c-6.5 0-10-7-10-7a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A9.1 9.1 0 0 1 12 4c6.5 0 10 7 10 7a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="2" y1="2" x2="22" y2="22"/></svg>';

            function addToggle(input) {
                if (input.dataset.pwToggle) return;

                input.dataset.pwToggle = '1';

                const wrap = document.createElement('div');
                wrap.className = 'relative w-full';

                input.parentNode.insertBefore(wrap, input);
                wrap.appendChild(input);
                input.style.paddingRight = '2.75rem';

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'absolute inset-y-0 right-0 px-3.5 flex items-center text-ink/50 hover:text-maroon transition cursor-pointer';
                btn.setAttribute('aria-label', 'Tampilkan kata sandi');
                btn.innerHTML = EYE;

                wrap.appendChild(btn);

                btn.addEventListener('click', function () {
                    const show = input.type === 'password';

                    input.type = show ? 'text' : 'password';
                    btn.innerHTML = show ? EYE_OFF : EYE;
                    btn.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                });
            }

            document.querySelectorAll('input[type="password"]').forEach(addToggle);
        })();
    </script>

    @stack('scripts')
</body>
</html>