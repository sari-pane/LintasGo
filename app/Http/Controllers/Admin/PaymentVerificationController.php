<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaymentVerificationController extends Controller
{
    /**
     * Tampilkan daftar transaksi pembayaran untuk verifikasi admin.
     */
    public function index(Request $request)
    {
        // Otorisasi admin
        if (! auth()->check() || auth()->user()->role !== 'admin') {
            abort(403, 'Akses tidak sah. Halaman ini hanya dapat diakses oleh Administrator.');
        }

        $query = Payment::with([
            'booking.user',
            'booking.schedule.route',
            'booking.schedule.vehicle',
            'booking.bookingSeats.seat',
            'verifiedBy',
        ]);

        // Filter berdasarkan status pembayaran jika parameter tersedia
        $status = $request->query('status');
        if ($status && in_array($status, ['pending_verification', 'verified', 'rejected', 'pending'])) {
            $query->where('status', $status);
        }

        // Urutkan: status pending_verification didahulukan, lalu data terbaru
        $query->orderByRaw("CASE WHEN status = 'pending_verification' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at');

        // Gunakan pagination
        $payments = $query->paginate(15)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $payments]);
        }

        // Hitung jumlah data pada masing-masing status untuk navigasi tab filter
        $counts = [
            'all' => Payment::count(),
            'pending_verification' => Payment::where('status', 'pending_verification')->count(),
            'verified' => Payment::where('status', 'verified')->count(),
            'rejected' => Payment::where('status', 'rejected')->count(),
        ];

        return view('admin.payment.index', compact('payments', 'status', 'counts'));
    }

    /**
     * Tampilkan detail satu data pembayaran.
     */
    public function show(Payment $payment, Request $request)
    {
        if (! auth()->check() || auth()->user()->role !== 'admin') {
            abort(403, 'Akses tidak sah. Halaman ini hanya dapat diakses oleh Administrator.');
        }

        $payment->load([
            'booking.user',
            'booking.schedule.route',
            'booking.schedule.vehicle',
            'booking.bookingSeats.seat',
            'verifiedBy',
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $payment]);
        }

        return view('admin.payment.show', compact('payment'));
    }

    /**
     * Tampilkan berkas bukti pembayaran secara aman dari disk privat 'local'.
     */
    public function showProof(Payment $payment)
    {
        // Otorisasi admin
        if (! auth()->check() || auth()->user()->role !== 'admin') {
            abort(403, 'Akses tidak sah. Anda tidak memiliki izin untuk melihat bukti pembayaran ini.');
        }

        // Periksa apakah berkas bukti pembayaran tersedia di storage privat
        if (! $payment->proof_path || ! Storage::disk('local')->exists($payment->proof_path)) {
            abort(404, 'Berkas bukti pembayaran tidak ditemukan.');
        }

        return Storage::disk('local')->response($payment->proof_path);
    }

    /**
     * Alias method streamProof untuk kompatibilitas rute admin.
     */
    public function streamProof(Payment $payment)
    {
        return $this->showProof($payment);
    }

    /**
     * Proses persetujuan (approve) atau penolakan (reject) bukti pembayaran.
     */
    public function update(Request $request, Payment $payment)
    {
        // Otorisasi admin
        if (! auth()->check() || auth()->user()->role !== 'admin') {
            abort(403, 'Akses tidak sah. Tindakan ini hanya dapat dilakukan oleh Administrator.');
        }

        // Validasi input aksi dan alasan penolakan
        $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'rejection_reason' => ['required_if:action,reject', 'nullable', 'string', 'max:500'],
        ], [
            'action.required' => 'Aksi verifikasi harus ditentukan.',
            'action.in' => 'Aksi verifikasi tidak valid.',
            'rejection_reason.required_if' => 'Alasan penolakan wajib diisi jika Anda menolak pembayaran.',
            'rejection_reason.max' => 'Alasan penolakan tidak boleh lebih dari 500 karakter.',
        ]);

        // Pembayaran yang sudah verified atau rejected tidak boleh diubah lagi
        if ($payment->status !== 'pending_verification') {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pembayaran ini sudah pernah diproses sebelumnya dan statusnya tidak dapat diubah lagi.',
                ], 422);
            }

            return redirect()->route('admin.payments.index')
                ->with('error', 'Pembayaran ini sudah pernah diproses sebelumnya dan statusnya tidak dapat diubah lagi.');
        }

        // Gunakan DB::transaction() dengan lockForUpdate() untuk mencegah balapan proses
        DB::transaction(function () use ($payment, $request) {
            $lockedPayment = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== 'pending_verification') {
                throw new \Exception('Pembayaran telah diproses sebelumnya oleh sesi lain.');
            }

            $lockedBooking = Booking::where('id', $lockedPayment->booking_id)->lockForUpdate()->firstOrFail();

            if ($request->input('action') === 'approve') {
                // 1. Ubah status pembayaran menjadi verified
                $lockedPayment->update([
                    'status' => 'verified',
                    'verified_by' => auth()->id(),
                    'verified_at' => now(),
                ]);

                // 2. Ubah status booking menjadi confirmed
                $lockedBooking->update([
                    'status' => 'confirmed',
                ]);

                // 3. Buat satu Ticket untuk setiap booking_seat yang belum memiliki tiket
                $bookingSeats = $lockedBooking->bookingSeats()->with('ticket')->get();

                foreach ($bookingSeats as $seat) {
                    if (! $seat->ticket) {
                        do {
                            $ticketCode = 'TKT-' . now()->format('Ymd') . '-' . strtoupper(Str::random(4));
                        } while (Ticket::where('ticket_code', $ticketCode)->exists());

                        do {
                            $qrIdentifier = (string) Str::uuid();
                        } while (Ticket::where('qr_code_identifier', $qrIdentifier)->exists());

                        Ticket::create([
                            'booking_seat_id' => $seat->id,
                            'ticket_code' => $ticketCode,
                            'qr_code_identifier' => $qrIdentifier,
                            'status' => 'issued',
                        ]);
                    }
                }
            } elseif ($request->input('action') === 'reject') {
                // 1. Ubah status pembayaran menjadi rejected dan simpan alasan penolakan
                $lockedPayment->update([
                    'status' => 'rejected',
                    'rejection_reason' => $request->input('rejection_reason'),
                    'verified_by' => auth()->id(),
                    'verified_at' => now(),
                ]);

                // 2. Berdasarkan aturan Anggota 3:
                // Booking kembali berstatus pending (kursi tetap ditahan sampai payment_deadline).
                // Pembatalan & kedaluwarsa (expired) serta pelepasan active_seat_key ditangani oleh Anggota 1 & 2.
                $lockedBooking->update([
                    'status' => 'pending',
                ]);
            }
        });

        $successMessage = $request->input('action') === 'approve'
            ? 'Pembayaran berhasil disetujui, status pemesanan terkonfirmasi, dan E-Ticket berhasil diterbitkan.'
            : 'Pembayaran telah ditolak dan status pemesanan dikembalikan menjadi pending.';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'payment' => $payment->fresh(['booking.bookingSeats.ticket']),
            ]);
        }

        return redirect()->route('admin.payments.index')->with('success', $successMessage);
    }

    /**
     * Alias method verify untuk kompatibilitas rute admin.
     */
    public function verify(Request $request, Payment $payment)
    {
        return $this->update($request, $payment);
    }
}
