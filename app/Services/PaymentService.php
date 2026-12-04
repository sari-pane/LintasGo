<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        protected TicketService $ticketService
    ) {}

    /**
     * Submit manual payment proof for a booking.
     *
     * @param Booking $booking
     * @param string $paymentMethod
     * @param UploadedFile $proofFile
     * @param float $amount
     * @return Payment
     * @throws ValidationException
     */
    public function submitPaymentProof(
        Booking $booking,
        string $paymentMethod,
        UploadedFile $proofFile,
        float $amount
    ): Payment {
        // Store proof file in private storage with random filename
        $extension = strtolower($proofFile->getClientOriginalExtension());
        $safeFilename = Str::random(40) . ($extension ? '.' . $extension : '');
        $storedPath = $proofFile->storeAs('payments/' . $booking->booking_code, $safeFilename, 'local');

        return DB::transaction(function () use ($booking, $paymentMethod, $amount, $storedPath) {
            $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();

            // Rule 1: Booking must be in pending status
            if ($lockedBooking->status !== 'pending') {
                throw ValidationException::withMessages([
                    'payment' => "Pemesanan dengan status [{$lockedBooking->status}] tidak menerima pengunggahan bukti pembayaran.",
                ]);
            }

            // Rule 2: Cannot upload if payment deadline has already passed
            if ($lockedBooking->payment_deadline && now()->isAfter($lockedBooking->payment_deadline)) {
                throw ValidationException::withMessages([
                    'payment' => 'Batas waktu pembayaran telah berakhir. Pemesanan ini tidak dapat diproses lagi.',
                ]);
            }

            // Rule 3: Only one attempt waiting for verification allowed at a time
            $hasPendingVerification = $lockedBooking->payments()
                ->where('status', 'pending_verification')
                ->lockForUpdate()
                ->exists();

            if ($hasPendingVerification) {
                throw ValidationException::withMessages([
                    'payment' => 'Bukti pembayaran sebelumnya masih dalam antrean verifikasi Admin. Harap tunggu konfirmasi.',
                ]);
            }

            // Rule 4: Compute next attempt number
            $lastAttempt = $lockedBooking->payments()->max('attempt_number') ?? 0;
            $attemptNumber = $lastAttempt + 1;

            $payment = new Payment();
            $payment->booking_id = $lockedBooking->id;
            $payment->attempt_number = $attemptNumber;
            $payment->payment_method = $paymentMethod;
            $payment->amount = $amount > 0 ? $amount : (float) $lockedBooking->total_amount;
            $payment->proof_path = $storedPath;
            $payment->status = 'pending_verification';
            $payment->save();

            // Transition booking to waiting_verification
            $lockedBooking->markAsWaitingVerification();

            return $payment;
        });
    }

    /**
     * Verify and approve a payment by an Administrator.
     * Transitions booking to confirmed and issues e-tickets.
     *
     * @param Payment $payment
     * @param User $admin
     * @return void
     * @throws ValidationException
     */
    public function verifyPayment(Payment $payment, User $admin): void
    {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages([
                'payment' => 'Hanya Administrator yang memiliki wewenang memverifikasi pembayaran.',
            ]);
        }

        DB::transaction(function () use ($payment, $admin) {
            $lockedPayment = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== 'pending_verification') {
                throw ValidationException::withMessages([
                    'payment' => "Pembayaran dengan status [{$lockedPayment->status}] tidak dapat diverifikasi.",
                ]);
            }

            $booking = Booking::where('id', $lockedPayment->booking_id)->lockForUpdate()->firstOrFail();

            if (! in_array($booking->status, ['waiting_verification', 'pending'], true)) {
                throw ValidationException::withMessages([
                    'payment' => "Pemesanan dengan status [{$booking->status}] tidak dapat dikonfirmasi.",
                ]);
            }

            if (abs((float) $lockedPayment->amount - (float) $booking->total_amount) > 0.01) {
                throw ValidationException::withMessages([
                    'payment' => 'Nominal pembayaran (Rp ' . number_format((float) $lockedPayment->amount, 0, ',', '.') . ') tidak sesuai dengan total tagihan pemesanan (Rp ' . number_format((float) $booking->total_amount, 0, ',', '.') . ').',
                ]);
            }

            $lockedPayment->verify($admin->id);
            $booking->markAsConfirmed();

            $this->ticketService->issueTicketsForBooking($booking);
        });
    }

    /**
     * Reject a payment attempt with a reason.
     * If the payment deadline has passed, the booking expires and seats are released.
     * If the payment deadline is still valid, booking returns to pending allowing re-upload.
     *
     * @param Payment $payment
     * @param User $admin
     * @param string $reason
     * @return void
     * @throws ValidationException
     */
    public function rejectPayment(Payment $payment, User $admin, string $reason): void
    {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages([
                'payment' => 'Hanya Administrator yang berwenang menolak pembayaran.',
            ]);
        }

        DB::transaction(function () use ($payment, $admin, $reason) {
            $lockedPayment = Payment::where('id', $payment->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayment->status !== 'pending_verification') {
                throw ValidationException::withMessages([
                    'payment' => "Pembayaran dengan status [{$lockedPayment->status}] tidak dapat diproses penolakan.",
                ]);
            }

            $lockedPayment->reject($admin->id, $reason);

            $booking = Booking::where('id', $lockedPayment->booking_id)->lockForUpdate()->firstOrFail();

            if ($booking->payment_deadline && now()->isAfter($booking->payment_deadline)) {
                $booking->markAsExpired();

                foreach ($booking->bookingSeats as $seat) {
                    $seat->releaseSeatKey();
                }
            } else {
                $booking->status = 'pending';
                $booking->save();
            }
        });
    }
}