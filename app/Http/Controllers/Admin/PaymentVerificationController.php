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
            'status' => ['nullable', 'in:pending_verification,verified,rejected,pending'],
        ]);

        $query = Payment::with([
            'booking.user',
            'booking.schedule.route',
            'booking.schedule.vehicle',
            'booking.bookingSeats.seat',
            'verifiedBy',
        ]);

        $status = $validated['status'] ?? null;
        if (! empty($status)) {
            $query->where('status', $status);
        }

        $query->orderByRaw("CASE WHEN status = 'pending_verification' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at');

        $payments = $query->paginate(15)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'data' => $payments]);
        }

        $counts = [
            'all' => Payment::count(),
            'pending_verification' => Payment::where('status', 'pending_verification')->count(),
            'verified' => Payment::where('status', 'verified')->count(),
            'rejected' => Payment::where('status', 'rejected')->count(),
        ];

        return view('admin.payments.index', compact('payments', 'status', 'counts'));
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
            return response()->json(['success' => true, 'data' => $payment]);
        }

        return view('admin.payments.show', compact('payment'));
    }

    public function showProof(Payment $payment)
    {
        return $this->paymentService->streamProofResponse($payment->proof_path);
    }

    public function streamProof(Payment $payment)
    {
        return $this->showProof($payment);
    }

    public function update(VerifyPaymentRequest $request, Payment $payment)
    {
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

        $admin = Auth::user();

        if ($request->validated('action') === 'approve') {
            $this->paymentService->verifyPayment($payment, $admin);
        } elseif ($request->validated('action') === 'reject') {
            $this->paymentService->rejectPayment($payment, $admin, (string) $request->validated('rejection_reason'));
        }

        $successMessage = $request->validated('action') === 'approve'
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

    public function verify(VerifyPaymentRequest $request, Payment $payment)
    {
        return $this->update($request, $payment);
    }
}
