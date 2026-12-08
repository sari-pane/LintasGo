@extends('layouts.admin')

@section('page-title', 'Edit ' . $account->provider_name)
@section('page-subtitle', 'Perubahan langsung berlaku di halaman pembayaran penumpang setelah disimpan.')

@section('admin-content')
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <div class="xl:col-span-8 soft-card panel p-6 border-2 border-white/85">
            <form method="POST" action="{{ route('admin.rekening.update', $account) }}" class="space-y-4 text-xs">
                @csrf
                @method('PUT')
                @include('admin.payment-accounts._form', ['submitLabel' => 'Simpan Perubahan'])
            </form>
        </div>

        {{-- Pratinjau QR di samping (hanya untuk QRIS), berubah langsung saat gambar diunggah --}}
        <div data-only="qris" class="xl:col-span-4 soft-card panel p-6 border-2 border-white/85 space-y-3 xl:sticky xl:top-44">
            <h3 class="font-display text-xl text-ink">Pratinjau QR</h3>
            <div class="flex justify-center">
                <div id="qris-live-preview" class="qr-box" style="width: 176px; height: 176px;" role="img" aria-label="Pratinjau QRIS"></div>
            </div>
            <p id="qris-preview-note" class="field-hint">Isi NMID dan nama merchant, atau unggah gambar QRIS, untuk melihat pratinjau.</p>
        </div>
    </div>
@endsection