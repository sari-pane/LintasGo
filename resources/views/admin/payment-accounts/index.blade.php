@extends('layouts.admin')

@section('page-title', 'Rekening & QRIS Pembayaran')
@section('page-subtitle', 'Kelola tujuan pembayaran yang tampil di halaman bayar penumpang tanpa mengubah kode program.')

@section('admin-content')
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <div class="xl:col-span-8 soft-card panel p-6 border-2 border-white/85">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
                <h2 class="font-display text-2xl text-ink">Daftar Tujuan Pembayaran</h2>
                <a href="{{ route('admin.rekening.create') }}" class="btn btn-primary">+ Tambah Rekening / QRIS</a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-gold/40 text-ink/60 uppercase text-[10px]">
                            <th class="py-3 px-2">Jenis</th>
                            <th class="py-3 px-2">Bank / Penyedia</th>
                            <th class="py-3 px-2">No. Rekening / NMID</th>
                            <th class="py-3 px-2">Atas Nama</th>
                            <th class="py-3 px-2">Dipakai</th>
                            <th class="py-3 px-2">Status</th>
                            <th class="py-3 px-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gold/20">
                        @forelse ($accounts as $account)
                            <tr class="hover:bg-white/60">
                                <td class="py-3 px-2">
                                    <span class="badge {{ $account->isQris() ? 'badge-brand' : 'badge-warning' }}">
                                        {{ $account->isQris() ? 'QRIS' : 'Bank' }}
                                    </span>
                                </td>
                                <td class="py-3 px-2 font-bold text-ink text-sm">{{ $account->provider_name }}</td>
                                <td class="py-3 px-2 font-mono">{{ $account->account_number }}</td>
                                <td class="py-3 px-2">{{ $account->account_name }}</td>
                                <td class="py-3 px-2 font-bold text-maroon">{{ $account->payments_count }}x</td>
                                <td class="py-3 px-2">
                                    <span class="badge {{ $account->is_active ? 'badge-success' : 'badge-muted' }}">
                                        {{ $account->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-3 px-2 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('admin.rekening.edit', $account) }}" class="btn btn-ghost btn-sm">Edit</a>

                                        <form method="POST" action="{{ route('admin.rekening.toggle', $account) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-ghost btn-sm">
                                                {{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>

                                        <form method="POST"
                                              action="{{ route('admin.rekening.destroy', $account) }}"
                                              class="inline"
                                              onsubmit="return confirmFormSubmission(this, 'Hapus data pembayaran ini?', 'Hapus Data Pembayaran', 'Ya, Hapus');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger-soft btn-sm">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-6 text-center text-ink/60">
                                    Belum ada rekening atau QRIS. Penumpang belum bisa membayar sebelum Anda menambahkannya.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <p class="field-hint mt-4">
                Hanya satu QRIS yang boleh aktif. Mengaktifkan QRIS baru otomatis menonaktifkan QRIS sebelumnya.
                Data yang sudah dipakai pada transaksi tidak dapat dihapus, cukup dinonaktifkan.
            </p>
        </div>

        <div class="xl:col-span-4 soft-card panel p-6 border-2 border-white/85 space-y-3">
            <h3 class="font-display text-xl text-ink">Pratinjau QRIS Aktif</h3>
            @if ($activeQris && $qrisPreviewPayload)
                <div class="flex justify-center">
                    <x-ui.qr-code :value="$qrisPreviewPayload" :size="176" label="Pratinjau QRIS aktif" />
                </div>
                <div class="text-xs space-y-1">
                    <p class="font-bold text-ink">{{ $activeQris->account_name }}</p>
                    <p class="text-ink/70">NMID: <span class="font-mono">{{ $activeQris->account_number }}</span></p>
                    <p class="field-hint">
                        Ini QR statis (tanpa nominal). Pada halaman bayar, nominal dan kode booking ditanam otomatis ke QR setiap pemesanan.
                    </p>
                </div>
            @else
                <p class="text-xs text-ink/65">
                    Belum ada QRIS aktif. Tambahkan data berjenis QRIS agar penumpang dapat membayar lewat QR.
                </p>
            @endif
        </div>
    </div>
@endsection
