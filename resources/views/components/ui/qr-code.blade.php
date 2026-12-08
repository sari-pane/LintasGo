{{-- Pemakaian: <x-ui.qr-code :value="$string" :size="176" label="..." />
     QR digambar di browser dengan qrcode-generator (library yang sama dengan halaman e-tiket). --}}
@props(['value', 'size' => 176, 'label' => 'Kode QR'])

@php($qrId = 'qr-' . \Illuminate\Support\Str::random(8))

<div id="{{ $qrId }}" class="qr-box"
     style="width: {{ (int) $size }}px; height: {{ (int) $size }}px;"
     role="img" aria-label="{{ $label }}"
     data-qr-value="{{ $value }}"></div>

@once
    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
        <script>
            (function () {
                function renderQr(box) {
                    const value = box.dataset.qrValue;
                    if (!value) return;
                    if (typeof qrcode !== 'function') {
                        box.textContent = 'QR gagal dimuat. Periksa koneksi internet.';
                        return;
                    }
                    const qr = qrcode(0, 'M');
                    qr.addData(value);
                    qr.make();
                    const count = qr.getModuleCount();
                    const margin = 4; // quiet zone standar agar mudah dipindai
                    const size = count + margin * 2;
                    let path = '';
                    for (let r = 0; r < count; r++) {
                        for (let c = 0; c < count; c++) {
                            if (qr.isDark(r, c)) path += `M${c + margin},${r + margin}h1v1h-1z`;
                        }
                    }
                    box.innerHTML = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${size} ${size}" width="100%" height="100%" shape-rendering="crispEdges" aria-hidden="true"><rect width="${size}" height="${size}" fill="#fff"/><path d="${path}" fill="#000"/></svg>`;
                }
                document.addEventListener('DOMContentLoaded', function () {
                    document.querySelectorAll('[data-qr-value]').forEach(renderQr);
                });
            })();
        </script>
    @endpush
@endonce