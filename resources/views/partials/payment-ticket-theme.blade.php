{{-- Partial Khusus Modul Anggota 3: Tema Retro-Vintage & Ambient Audio Player --}}
<style>
    :root {
        --color-maroon: #7A1B2D;
        --color-vintage-red: #A3243C;
        --color-cream: #F9F4E4;
        --color-slate-blue: #86A5BD;
        --color-pastel-blue: #D4E4EC;
        --color-antique-gold: #C78F76;
        --color-dark: #321B1E;

        --side-padding-s: 30px;
        --side-padding-m: 5vw;
        --side-padding-l: 7vw;
        --side-padding-xl: 10vw;
    }

    /* Utilitas Retro-Vintage */
    .bg-retro-cream { background-color: var(--color-cream) !important; }
    .bg-retro-maroon { background-color: var(--color-maroon) !important; }
    .bg-retro-vintage-red { background-color: var(--color-vintage-red) !important; }
    .bg-retro-slate-blue { background-color: var(--color-slate-blue) !important; }
    .bg-retro-pastel-blue { background-color: var(--color-pastel-blue) !important; }
    .bg-retro-antique-gold { background-color: var(--color-antique-gold) !important; }
    .bg-retro-dark { background-color: var(--color-dark) !important; }

    .text-retro-dark { color: var(--color-dark) !important; }
    .text-retro-maroon { color: var(--color-maroon) !important; }
    .text-retro-antique-gold { color: var(--color-antique-gold) !important; }
    .text-retro-slate-blue { color: var(--color-slate-blue) !important; }

    .border-retro-antique-gold { border-color: var(--color-antique-gold) !important; }
    .border-retro-maroon { border-color: var(--color-maroon) !important; }
    .border-retro-slate-blue { border-color: var(--color-slate-blue) !important; }

    .btn-retro-maroon {
        background-color: var(--color-maroon) !important;
        color: #FFFFFF !important;
        transition: all 0.25s ease;
    }
    .btn-retro-maroon:hover {
        background-color: var(--color-vintage-red) !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(122, 27, 45, 0.25);
    }

    .btn-retro-gold {
        background-color: var(--color-antique-gold) !important;
        color: #FFFFFF !important;
        transition: all 0.25s ease;
    }
    .btn-retro-gold:hover {
        filter: brightness(0.92);
        transform: translateY(-1px);
    }

    .retro-container {
        padding-left: var(--side-padding-s);
        padding-right: var(--side-padding-s);
    }
    @media (min-width: 640px) {
        .retro-container {
            padding-left: var(--side-padding-m);
            padding-right: var(--side-padding-m);
        }
    }
    @media (min-width: 1024px) {
        .retro-container {
            padding-left: var(--side-padding-l);
            padding-right: var(--side-padding-l);
        }
    }
    @media (min-width: 1280px) {
        .retro-container {
            padding-left: var(--side-padding-xl);
            padding-right: var(--side-padding-xl);
        }
    }

    /* Animasi Gelombang Suara Audio Player */
    @keyframes soundWave {
        0%, 100% { height: 4px; }
        50% { height: 16px; }
    }
    .wave-bar {
        width: 3px;
        background-color: #F9F4E4;
        border-radius: 9999px;
        display: inline-block;
        transition: height 0.2s ease;
    }
    .is-playing .wave-1 { animation: soundWave 0.8s infinite ease-in-out; }
    .is-playing .wave-2 { animation: soundWave 0.9s infinite ease-in-out 0.2s; }
    .is-playing .wave-3 { animation: soundWave 0.7s infinite ease-in-out 0.4s; }

    /* Aturan Cetak PDF Bersih */
    @media print {
        #ambient-audio-player, .no-print {
            display: none !important;
        }
        body {
            background-color: #ffffff !important;
            color: #000000 !important;
        }
    }
</style>

{{-- Tombol Melayang Pemutar Musik Latar (Ambient Audio Player) --}}
<div id="ambient-audio-player" class="no-print fixed bottom-6 right-6 z-50 flex items-center gap-3">
    <div id="ambient-tooltip" class="hidden sm:block opacity-0 pointer-events-none transition-opacity duration-300 text-xs font-semibold px-3 py-1.5 rounded-xl shadow-lg bg-[#321B1E] text-[#F9F4E4] border border-[#C78F76]">
        <span id="ambient-status-text">Musik Latar Vintage</span>
    </div>

    <button type="button" id="ambient-toggle-btn" onclick="toggleAmbientMusic()"
            class="flex items-center gap-2.5 px-4 py-3 rounded-full shadow-xl transition-all duration-300 border-2 border-[#C78F76] bg-[#7A1B2D] text-[#F9F4E4] hover:scale-105 active:scale-95 focus:outline-hidden"
            title="Putar Musik Latar Vintage">
        {{-- Ikon Speaker --}}
        <svg id="ambient-speaker-icon" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
        </svg>

        {{-- Visualizer Gelombang Halus --}}
        <div id="ambient-waves" class="flex items-center gap-1 h-4">
            <span class="wave-bar wave-1 h-1.5"></span>
            <span class="wave-bar wave-2 h-3"></span>
            <span class="wave-bar wave-3 h-1.5"></span>
        </div>

        <span id="ambient-btn-label" class="text-xs font-bold tracking-wider uppercase hidden md:inline">
            Suara Vintage
        </span>
    </button>
</div>

<script>
    // Audio Synthesizer Menggunakan Web Audio API (Melodi Instrumental Halus Lo-Fi Vintage)
    let ambientAudioCtx = null;
    let isAmbientPlaying = false;
    let ambientTimer = null;
    let masterGain = null;

    // Frekuensi Nada Akor Vintage (C maj7 -> Am7 -> Dm7 -> G7 lembut)
    const chords = [
        [261.63, 329.63, 392.00, 493.88], // C, E, G, B
        [220.00, 261.63, 329.63, 392.00], // A, C, E, G
        [293.66, 349.23, 440.00, 523.25], // D, F, A, C
        [196.00, 246.94, 293.66, 349.23]  // G, B, D, F
    ];
    let currentChordIndex = 0;

    function initAudioContext() {
        if (!ambientAudioCtx) {
            const AudioContext = window.AudioContext || window.webkitAudioContext;
            ambientAudioCtx = new AudioContext();
            masterGain = ambientAudioCtx.createGain();
            masterGain.gain.setValueAtTime(0.04, ambientAudioCtx.currentTime); // Volume sangat lembut
            masterGain.connect(ambientAudioCtx.destination);
        }
        if (ambientAudioCtx.state === 'suspended') {
            ambientAudioCtx.resume();
        }
    }

    function playChord() {
        if (!isAmbientPlaying || !ambientAudioCtx) return;

        const chord = chords[currentChordIndex];
        currentChordIndex = (currentChordIndex + 1) % chords.length;

        chord.forEach((freq, idx) => {
            const osc = ambientAudioCtx.createOscillator();
            const noteGain = ambientAudioCtx.createGain();

            // Tone hangat vintage (kombinasi sine & lowpass filter)
            osc.type = idx % 2 === 0 ? 'sine' : 'triangle';
            osc.frequency.setValueAtTime(freq, ambientAudioCtx.currentTime);

            // Filter frekuensi agar tidak tajam
            const filter = ambientAudioCtx.createBiquadFilter();
            filter.type = "lowpass";
            filter.frequency.setValueAtTime(650, ambientAudioCtx.currentTime);

            // Envelope bunyi petikan lembut
            const startTime = ambientAudioCtx.currentTime + (idx * 0.08);
            const duration = 2.4;

            noteGain.gain.setValueAtTime(0.001, startTime);
            noteGain.gain.exponentialRampToValueAtTime(0.3, startTime + 0.3);
            noteGain.gain.exponentialRampToValueAtTime(0.0001, startTime + duration);

            osc.connect(filter);
            filter.connect(noteGain);
            noteGain.connect(masterGain);

            osc.start(startTime);
            osc.stop(startTime + duration);
        });

        ambientTimer = setTimeout(playChord, 2200);
    }

    function toggleAmbientMusic() {
        initAudioContext();

        const playerBtn = document.getElementById('ambient-toggle-btn');
        const waves = document.getElementById('ambient-waves');
        const statusText = document.getElementById('ambient-status-text');
        const tooltip = document.getElementById('ambient-tooltip');

        if (!isAmbientPlaying) {
            isAmbientPlaying = true;
            localStorage.setItem('lintasgo_ambient_state', 'playing');
            waves.classList.add('is-playing');
            playerBtn.style.backgroundColor = '#A3243C';
            statusText.innerText = 'Musik Latar: Berputar';
            playChord();
        } else {
            isAmbientPlaying = false;
            localStorage.setItem('lintasgo_ambient_state', 'muted');
            waves.classList.remove('is-playing');
            playerBtn.style.backgroundColor = '#7A1B2D';
            statusText.innerText = 'Musik Latar: Hening';
            if (ambientTimer) clearTimeout(ambientTimer);
        }

        // Tampilkan tooltip sesaat
        tooltip.style.opacity = '1';
        setTimeout(() => { tooltip.style.opacity = '0'; }, 2000);
    }

    // Periksa preferensi tersimpan saat halaman dimuat
    document.addEventListener('DOMContentLoaded', function () {
        const savedState = localStorage.getItem('lintasgo_ambient_state');
        if (savedState === 'playing') {
            // Karena kebijakan autoplay browser, musik diaktifkan saat klik pertama user
            const startOnFirstClick = () => {
                if (localStorage.getItem('lintasgo_ambient_state') === 'playing' && !isAmbientPlaying) {
                    toggleAmbientMusic();
                }
                document.removeEventListener('click', startOnFirstClick);
            };
            document.addEventListener('click', startOnFirstClick, { once: true });
        }
    });
</script>
