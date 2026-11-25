<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PaymentController extends Controller
{
    /**
     * Tampilkan formulir pembayaran untuk pemesanan tertentu.
     */
    public function create(Booking $booking)
    {
        // Pastikan hanya pemilik pemesanan yang dapat mengakses
        if ($booking->user_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki akses ke halaman pembayaran ini.');
        }

        // Muat relasi jadwal, rute, armada, kursi, dan riwayat pembayaran
        $booking->load([
            'schedule.route',
            'schedule.vehicle',
            'bookingSeats.seat',
            'payments' => fn ($query) => $query->orderBy('attempt_number', 'desc'),
        ]);

        $isExpired = $booking->payment_deadline ? $booking->payment_deadline->isPast() : false;
        $canPay = $booking->status === 'pending' && ! $isExpired;

        return view('passenger.payment.create', compact('booking', 'canPay', 'isExpired'));
    }

    /**
     * Simpan bukti pembayaran yang diunggah oleh penumpang.
     */
    public function store(Request $request, Booking $booking)
    {
        // Pastikan hanya pemilik pemesanan yang dapat mengunggah bukti
        if ($booking->user_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki akses untuk melakukan pembayaran ini.');
        }

        // Pastikan status pemesanan masih pending dan batas waktu pembayaran belum lewat
        if ($booking->status !== 'pending' || ($booking->payment_deadline && $booking->payment_deadline->isPast())) {
            return redirect()->route('payments.create', $booking)
                ->with('error', 'Pembayaran tidak dapat diproses karena status pemesanan bukan pending atau batas waktu pembayaran telah habis.');
        }

        // Validasi input metode pembayaran dan file bukti pembayaran
        $request->validate([
            'payment_method' => ['required', 'in:qris_manual,bank_transfer_manual'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'payment_method.required' => 'Pilih metode pembayaran terlebih dahulu.',
            'payment_method.in' => 'Metode pembayaran yang dipilih tidak valid.',
            'proof.required' => 'File bukti pembayaran wajib diunggah.',
            'proof.file' => 'Bukti pembayaran harus berupa berkas file.',
            'proof.mimes' => 'Format bukti pembayaran harus berupa JPG, JPEG, PNG, atau PDF.',
            'proof.max' => 'Ukuran file bukti pembayaran tidak boleh melebihi 2 MB.',
        ]);

        // Simpan file bukti pembayaran ke disk privat 'local' di folder payment_proofs
        $proofPath = Storage::disk('local')->putFile('payment_proofs', $request->file('proof'));

        try {
            DB::transaction(function () use ($booking, $request, $proofPath) {
                // Kunci data pemesanan untuk menghindari kondisi balapan (race condition)
                $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

                // Hitung nomor percobaan pembayaran berikutnya
                $attemptNumber = $lockedBooking->payments()->count() + 1;

                Payment::create([
                    'booking_id' => $lockedBooking->id,
                    'attempt_number' => $attemptNumber,
                    'payment_method' => $request->input('payment_method'),
                    'amount' => $lockedBooking->total_amount,
                    'proof_path' => $proofPath,
                    'status' => 'pending_verification',
                ]);

                // Perbarui status pemesanan menjadi waiting_verification
                $lockedBooking->update([
                    'status' => 'waiting_verification',
                ]);
            });
        } catch (\Throwable $e) {
            // Hapus file yang sudah tersimpan jika transaksi gagal
            Storage::disk('local')->delete($proofPath);
            throw $e;
        }

        return redirect()->route('payments.create', $booking)
            ->with('success', 'Bukti pembayaran berhasil diunggah dan sedang menunggu verifikasi oleh admin.');
    }
}
