{{-- Form bersama tambah dan edit. Variabel: $account, $submitLabel --}}
@php
    $type = old('type', $account->type ?? 'bank');
    $isEdit = $account->exists;
@endphp

<div>
    <label for="type" class="field-label">Jenis Pembayaran</label>
    @if ($isEdit)
        <input type="hidden" name="type" value="{{ $type }}">
        <input type="text" value="{{ $type === 'qris' ? 'QRIS' : 'Transfer Bank' }}" disabled class="field-input opacity-70">
        <p class="field-hint">Jenis tidak dapat diubah setelah dibuat.</p>
    @else
        <select id="type" name="type" class="field-input @error('type') is-invalid @enderror">
            <option value="bank" @selected($type === 'bank')>Transfer Bank</option>
            <option value="qris" @selected($type === 'qris')>QRIS</option>
        </select>
        @error('type') <p class="field-error">{{ $message }}</p> @enderror
    @endif
</div>

<div>
    <label for="provider_name" class="field-label">Nama Bank / Penyedia</label>
    <input type="text" id="provider_name" name="provider_name" value="{{ old('provider_name', $account->provider_name) }}"
           required maxlength="100" placeholder="Contoh: BCA, Mandiri, atau QRIS"
           class="field-input @error('provider_name') is-invalid @enderror">
    @error('provider_name') <p class="field-error">{{ $message }}</p> @enderror
</div>

<div>
    <label for="account_number" class="field-label" data-label-bank="Nomor Rekening" data-label-qris="NMID (National Merchant ID)">Nomor Rekening</label>
    <input type="text" id="account_number" name="account_number" value="{{ old('account_number', $account->account_number) }}"
           required maxlength="50" placeholder="Contoh: 8840-1299-4401"
           class="field-input font-mono @error('account_number') is-invalid @enderror">
    <p class="field-hint" data-hint-bank>Hanya angka, spasi, atau tanda hubung.</p>
    <p class="field-hint hidden" data-hint-qris>Diawali ID diikuti angka, contoh: ID1020268899001.</p>
    @error('account_number') <p class="field-error">{{ $message }}</p> @enderror
</div>

<div>
    <label for="account_name" class="field-label" data-label-bank="Atas Nama" data-label-qris="Nama Merchant">Atas Nama</label>
    <input type="text" id="account_name" name="account_name" value="{{ old('account_name', $account->account_name) }}"
           required maxlength="150" placeholder="Contoh: PT LintasGo"
           class="field-input @error('account_name') is-invalid @enderror">
    @error('account_name') <p class="field-error">{{ $message }}</p> @enderror
</div>

<div data-only="qris" class="space-y-4">
    {{-- Unggah gambar QRIS: dibaca di browser, lalu mengisi kolom di bawah. Gambar TIDAK dikirim ke server. --}}
    <div class="p-4 panel-sm bg-cream border border-gold/35">
        <label for="qris_image" class="field-label">Unggah Gambar QRIS (Opsional)</label>
        <input type="file" id="qris_image" accept="image/png,image/jpeg,image/webp"
               class="field-input file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:bg-maroon file:text-cream file:font-semibold cursor-pointer">
        <p id="qris_scan_status" class="field-hint" role="status" aria-live="polite">
            Pilih gambar QRIS yang Anda punya. Sistem membaca QR-nya lalu mengisi NMID, nama merchant, kota, dan kode QRIS otomatis.
        </p>
        <p class="field-hint">Gambar hanya dibaca di browser untuk mengambil teks QRIS-nya. Gambar tidak diunggah dan tidak disimpan di server.</p>
    </div>

    <div>
        <label for="merchant_city" class="field-label">Kota Merchant</label>
        <input type="text" id="merchant_city" name="merchant_city" value="{{ old('merchant_city', $account->merchant_city) }}"
               maxlength="15" placeholder="Contoh: Jember"
               class="field-input @error('merchant_city') is-invalid @enderror">
        <p class="field-hint">Maksimal 15 karakter (batas standar QRIS).</p>
        @error('merchant_city') <p class="field-error">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="qris_payload" class="field-label">Kode QRIS Statis (Opsional)</label>
        <textarea id="qris_payload" name="qris_payload" rows="4" maxlength="1000"
                  placeholder="Terisi otomatis setelah gambar QRIS diunggah, atau tempel teks QRIS resmi di sini. Kosongkan untuk dirakit otomatis dari data di atas."
                  class="field-input font-mono @error('qris_payload') is-invalid @enderror">{{ old('qris_payload', $account->qris_payload) }}</textarea>
        <p class="field-hint">Jika diisi, sistem memeriksa checksum (CRC) lalu menanam nominal dan kode booking di setiap pemesanan.</p>
        @error('qris_payload') <p class="field-error">{{ $message }}</p> @enderror
    </div>
</div>

<div>
    <label for="instructions" class="field-label">Instruksi Tambahan (Opsional)</label>
    <textarea id="instructions" name="instructions" rows="2" maxlength="500"
              placeholder="Contoh: Cantumkan kode booking pada berita transfer."
              class="field-input @error('instructions') is-invalid @enderror">{{ old('instructions', $account->instructions) }}</textarea>
    @error('instructions') <p class="field-error">{{ $message }}</p> @enderror
</div>

<div>
    <label class="flex items-center gap-2 font-semibold text-ink cursor-pointer">
        <input type="checkbox" name="is_active" value="1" class="rounded text-maroon focus:ring-maroon"
               @checked(old('is_active', $errors->any() ? false : ($account->is_active ?? true)))>
        Tampilkan ke penumpang (aktif)
    </label>
</div>

<div class="flex items-center gap-3 pt-2">
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
    <a href="{{ route('admin.rekening.index') }}" class="btn btn-ghost">Batal</a>
</div>

@push('scripts')
    {{-- Pembaca QR dari gambar + penggambar QR (dimuat dari CDN, hanya dipakai di halaman ini) --}}
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.min.js"></script>
    <script>
        // ---- Fungsi murni: membaca & memeriksa teks QRIS (format EMVCo TLV) ----
        function qrisParse(text) {
            const fields = {};
            let pos = 0;
            while (pos < text.length) {
                if (pos + 4 > text.length) return null;
                const tag = text.substr(pos, 2);
                const len = text.substr(pos + 2, 2);
                if (!/^\d{2}$/.test(tag) || !/^\d{2}$/.test(len)) return null;
                const size = parseInt(len, 10);
                const value = text.substr(pos + 4, size);
                if (value.length !== size) return null;
                fields[tag] = value;
                pos += 4 + size;
            }
            return fields;
        }

        function qrisCrc16(data) {
            let crc = 0xFFFF;
            for (let i = 0; i < data.length; i++) {
                crc ^= data.charCodeAt(i) << 8;
                for (let b = 0; b < 8; b++) {
                    crc = (crc & 0x8000) ? ((crc << 1) ^ 0x1021) : (crc << 1);
                    crc &= 0xFFFF;
                }
            }
            return crc.toString(16).toUpperCase().padStart(4, '0');
        }

        function qrisChecksumOk(payload) {
            if (!/6304[0-9A-Fa-f]{4}$/.test(payload)) return false;
            return payload.slice(-4).toUpperCase() === qrisCrc16(payload.slice(0, -4));
        }

        function qrisExtract(payload) {
            const fields = qrisParse(payload);
            if (!fields || fields['00'] !== '01') return null;

            let nmid = '';
            for (let t = 26; t <= 51 && !nmid; t++) {
                const raw = fields[String(t).padStart(2, '0')];
                if (!raw) continue;
                const sub = qrisParse(raw);
                if (sub && sub['02'] && /^ID\d{10,20}$/.test(sub['02'])) nmid = sub['02'];
            }

            return {
                name: fields['59'] || '',
                city: fields['60'] || '',
                nmid: nmid,
                dynamic: fields['01'] === '12'
            };
        }

        // ---- Merakit QRIS statis di browser (sama dengan QrisService::buildStaticPayload di server) ----
        function qrisTlv(tag, value) {
            return tag + String(value.length).padStart(2, '0') + value;
        }

        function qrisClean(text, max) {
            return String(text).normalize('NFD').replace(/[\u0300-\u036f]/g, '')
                .replace(/[^\x20-\x7E]/g, '').toUpperCase().trim().substring(0, max).trim();
        }

        function qrisBuildStatic(nmid, name, city) {
            const fields = {
                '00': '01',
                '01': '11',
                '51': qrisTlv('00', 'ID.CO.QRIS.WWW') + qrisTlv('02', nmid) + qrisTlv('03', 'UMI'),
                '52': '4131',
                '53': '360',
                '58': 'ID',
                '59': qrisClean(name, 25),
                '60': qrisClean((city && city.trim()) ? city : 'JEMBER', 15)
            };
            let body = '';
            Object.keys(fields).sort().forEach(function (tag) { body += qrisTlv(tag, fields[tag]); });
            body += '6304';
            return body + qrisCrc16(body);
        }

        (function () {
            // ---- Tampilkan/sembunyikan kolom sesuai jenis (Bank / QRIS) ----
            const typeField = document.querySelector('[name="type"]');
            if (typeField) {
                function applyType() {
                    const type = typeField.value;
                    document.querySelectorAll('[data-only]').forEach(function (el) {
                        el.classList.toggle('hidden', el.dataset.only !== type);
                    });
                    document.querySelectorAll('[data-label-bank]').forEach(function (el) {
                        el.textContent = type === 'qris' ? el.dataset.labelQris : el.dataset.labelBank;
                    });
                    document.querySelector('[data-hint-bank]')?.classList.toggle('hidden', type === 'qris');
                    document.querySelector('[data-hint-qris]')?.classList.toggle('hidden', type !== 'qris');
                }
                typeField.addEventListener('change', applyType);
                applyType();
            }

            const payloadField = document.getElementById('qris_payload');
            const numberField = document.getElementById('account_number');
            const nameField = document.getElementById('account_name');
            const cityField = document.getElementById('merchant_city');
            const previewBox = document.getElementById('qris-live-preview');
            const previewNote = document.getElementById('qris-preview-note');

            // ---- Pratinjau QR langsung (kartunya ada di halaman create/edit, di samping form) ----
            function drawQr(box, value) {
                if (typeof qrcode !== 'function') {
                    box.textContent = 'Pustaka QR gagal dimuat (perlu internet).';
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
                        if (qr.isDark(r, c)) path += 'M' + (c + margin) + ',' + (r + margin) + 'h1v1h-1z';
                    }
                }
                box.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + size + ' ' + size + '" width="100%" height="100%" shape-rendering="crispEdges" aria-hidden="true"><rect width="' + size + '" height="' + size + '" fill="#fff"/><path d="' + path + '" fill="#000"/></svg>';
            }

            function renderPreview() {
                if (!previewBox || !payloadField) return;

                const raw = payloadField.value.replace(/\s+/g, '');
                let value = '';
                let note = '';

                if (raw) {
                    value = raw;
                    note = qrisChecksumOk(raw)
                        ? 'QR dari kode QRIS yang diisi. Ini QR statis; nominal dan kode booking ditanam otomatis saat penumpang membayar.'
                        : 'Kode QRIS belum valid (checksum tidak cocok). Kode ini akan ditolak saat disimpan.';
                } else {
                    const nmid = numberField.value.trim();
                    if (/^ID\d{10,20}$/.test(nmid) && nameField.value.trim()) {
                        value = qrisBuildStatic(nmid, nameField.value, cityField.value);
                        note = 'QR dirakit otomatis dari data merchant di atas (tanpa kode QRIS).';
                    } else {
                        note = 'Isi NMID (diawali ID) dan nama merchant, atau unggah gambar QRIS, untuk melihat pratinjau.';
                    }
                }

                if (previewNote) previewNote.textContent = note;

                if (!value) {
                    previewBox.innerHTML = '<span style="display:flex;align-items:center;justify-content:center;height:100%;padding:0.75rem;text-align:center;font-size:0.6875rem;color:rgba(50,27,30,0.5)">Belum ada QR</span>';
                    return;
                }

                try {
                    drawQr(previewBox, value);
                } catch (e) {
                    previewBox.textContent = 'QR tidak dapat digambar dari data ini.';
                }
            }

            if (previewBox && payloadField) {
                [payloadField, numberField, nameField, cityField].forEach(function (el) {
                    el.addEventListener('input', renderPreview);
                });
                if (typeField) typeField.addEventListener('change', renderPreview);
                renderPreview();
            }

            // ---- Unggah gambar QRIS -> baca QR -> isi kolom otomatis ----
            const fileInput = document.getElementById('qris_image');
            const statusEl = document.getElementById('qris_scan_status');
            if (!fileInput || !statusEl) return;

            function setStatus(message, color) {
                statusEl.textContent = message;
                statusEl.style.color = color || '';
            }

            function loadImage(file) {
                return new Promise(function (resolve, reject) {
                    const url = URL.createObjectURL(file);
                    const img = new Image();
                    img.onload = function () { URL.revokeObjectURL(url); resolve(img); };
                    img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('Gambar tidak dapat dibuka.')); };
                    img.src = url;
                });
            }

            fileInput.addEventListener('change', async function () {
                const file = fileInput.files && fileInput.files[0];
                if (!file) return;

                if (file.size > 5 * 1024 * 1024) {
                    setStatus('Ukuran gambar maksimal 5 MB.', '#b91c1c');
                    return;
                }
                if (typeof jsQR !== 'function') {
                    setStatus('Pembaca QR gagal dimuat (perlu internet). Tempel teks QRIS secara manual di kolom Kode QRIS.', '#b91c1c');
                    return;
                }

                setStatus('Membaca QR dari gambar...');

                try {
                    const img = await loadImage(file);
                    const scale = Math.min(1, 1200 / Math.max(img.width, img.height));
                    const w = Math.max(1, Math.round(img.width * scale));
                    const h = Math.max(1, Math.round(img.height * scale));

                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d', { willReadFrequently: true });
                    ctx.fillStyle = '#ffffff';          // latar putih agar PNG transparan tetap terbaca
                    ctx.fillRect(0, 0, w, h);
                    ctx.drawImage(img, 0, 0, w, h);

                    const pixels = ctx.getImageData(0, 0, w, h);
                    const result = jsQR(pixels.data, w, h, { inversionAttempts: 'attemptBoth' });

                    if (!result || !result.data) {
                        setStatus('QR tidak terbaca. Gunakan gambar yang lebih jelas (QR utuh, tidak buram, tidak terpotong).', '#b91c1c');
                        return;
                    }

                    const payload = result.data.replace(/\s+/g, '');
                    const info = qrisExtract(payload);

                    if (!info) {
                        setStatus('QR terbaca, tetapi isinya bukan kode QRIS. Pastikan gambar yang diunggah adalah QRIS pembayaran.', '#b91c1c');
                        return;
                    }

                    payloadField.value = payload;
                    if (info.nmid) numberField.value = info.nmid;
                    if (info.name) nameField.value = info.name;
                    if (info.city) cityField.value = info.city.substring(0, 15);
                    const provider = document.getElementById('provider_name');
                    if (provider && !provider.value.trim()) provider.value = 'QRIS';

                    renderPreview(); // pratinjau QR langsung ikut berubah

                    const filled = [info.nmid ? 'NMID' : null, info.name ? 'nama merchant' : null, info.city ? 'kota' : null]
                        .filter(Boolean).join(', ');
                    const extra = info.dynamic ? ' QR ini sudah berisi nominal; nominal akan diganti otomatis per pemesanan.' : '';

                    if (qrisChecksumOk(payload)) {
                        setStatus('QR berhasil dibaca. Terisi: kode QRIS' + (filled ? ', ' + filled : '') + '. Periksa kembali sebelum menyimpan.' + extra, '#047857');
                    } else {
                        setStatus('QR terbaca, tetapi checksum (CRC) tidak cocok sehingga kode ini akan ditolak saat disimpan. Gunakan gambar QRIS yang asli dan utuh.', '#b45309');
                    }
                } catch (e) {
                    setStatus('Gagal membaca gambar: ' + e.message, '#b91c1c');
                }
            });
        })();
    </script>
@endpush