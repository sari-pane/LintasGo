<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\VerifyPaymentRequest;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentVerificationController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService
    ) {}

    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => [
                'nullable',
                'in:pending_verification,verified,rejected,pending',
            ],
        ]);

        $status = $validated['status'] ?? null;

        $query = Payment::with([
            'booking.user',
            'booking.schedule.route',
            'booking.schedule.vehicle',
            'booking.bookingSeats.seat',
            'verifiedBy',
        ]);

        // Pembayaran yang menunggu verifikasi hanya ditampilkan
        // jika pemesanannya masih menunggu verifikasi.
        $query->where(function ($paymentQuery) {
            $paymentQuery
                ->where('status', '!=', 'pending_verification')
                ->orWhereHas('booking', function ($bookingQuery) {
                    $bookingQuery->where(
                        'status',
                        'waiting_verification'
                    );
                });
        });

        if (! empty($status)) {
            $query->where('status', $status);
        }

        $query->orderByRaw(
            "CASE WHEN status = 'pending_verification' THEN 0 ELSE 1 END"
        )->orderByDesc('created_at');

        $payments = $query->paginate(15)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $payments,
            ]);
        }

        $counts = [
            'all' => Payment::count(),

            'pending_verification' => Payment::where(
                'status',
                'pending_verification'
            )->whereHas('booking', function ($query) {
                $query->where('status', 'waiting_verification');
            })->count(),

            'verified' => Payment::where(
                'status',
                'verified'
            )->count(),

            'rejected' => Payment::where(
                'status',
                'rejected'
            )->count(),
        ];

        return view(
            'admin.payments.index',
            compact('payments', 'status', 'counts')
        );
    }

    public function show(Payment $payment, Request $request)
    {
        $payment->load([
            'booking.user',
            'booking.schedule.route',
            'booking.schedule.vehicle',
            'booking.bookingSeats.seat',
            'verifiedBy',
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $payment,
            ]);
        }

        return view('admin.payments.show', compact('payment'));
    }

    public function showProof(Payment $payment)
    {
        return $this->paymentService->streamProofResponse(
            $payment->proof_path
        );
    }

    public function streamProof(Payment $payment)
    {
        return $this->showProof($payment);
    }

    public function update(
        VerifyPaymentRequest $request,
        Payment $payment
    ) {
        $payment->loadMissing('booking');

        if ($payment->status !== 'pending_verification') {
            $message = 'Pembayaran ini sudah pernah diproses sebelumnya dan statusnya tidak dapat diubah lagi.';

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return redirect()
                ->route('admin.payments.index')
                ->with('error', $message);
        }

        // Jangan izinkan pemrosesan pembayaran jika booking
        // sudah dibatalkan, kedaluwarsa, atau tidak lagi menunggu verifikasi.
        if ($payment->booking?->status !== 'waiting_verification') {
            $message = 'Pembayaran tidak dapat diproses karena status pemesanan sudah tidak menunggu verifikasi.';

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return redirect()
                ->route('admin.payments.index')
                ->with('error', $message);
        }

        $admin = Auth::user();
        $action = $request->validated('action');

        if ($action === 'approve') {
            $this->paymentService->verifyPayment(
                $payment,
                $admin
            );

            $successMessage = 'Pembayaran berhasil disetujui, status pemesanan terkonfirmasi, dan E-Ticket berhasil diterbitkan.';

        } elseif ($action === 'reject') {
            $this->paymentService->rejectPayment(
                $payment,
                $admin,
                (string) $request->validated('rejection_reason')
            );

            $processedPayment = $payment->fresh(['booking']);
            $bookingStatus = $processedPayment?->booking?->status;

            $successMessage = match ($bookingStatus) {
                'pending' => 'Pembayaran ditolak. Pemesanan dikembalikan ke status menunggu pembayaran.',
                'expired' => 'Pembayaran ditolak. Pemesanan telah kedaluwarsa.',
                'cancelled' => 'Pembayaran ditolak. Status pemesanan tetap dibatalkan.',
                default => 'Pembayaran berhasil ditolak.',
            };

        } else {
            $message = 'Aksi verifikasi pembayaran tidak valid.';

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return redirect()
                ->route('admin.payments.index')
                ->with('error', $message);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $successMessage,
                'payment' => $payment->fresh([
                    'booking.bookingSeats.ticket',
                    'verifiedBy',
                ]),
            ]);
        }

        return redirect()
            ->route('admin.payments.index')
            ->with('success', $successMessage);
    }

    public function verify(
        VerifyPaymentRequest $request,
        Payment $payment
    ) {
        return $this->update($request, $payment);
    }
}
