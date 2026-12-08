<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PaymentService
{
    public function __construct(
        protected TicketService $ticketService
    ) {}

    /**
     * Resolve the active private storage disk for payment proofs.
     * Uses configured object storage when available, falling back safely to 'local'.
     */
    public function resolveProofDiskName(): string
    {
        $fallbackDisk = (string) config('filesystems.payment_proof_fallback_disk', 'local');
        $configured = config('filesystems.payment_proof_disk');

        if ($configured === $fallbackDisk) {
            return $fallbackDisk;
        }

        $candidate = is_string($configured) && trim($configured) !== ''
            ? trim($configured)
            : 's3';

        if ($candidate === $fallbackDisk) {
            return $fallbackDisk;
        }

        $diskConfig = config("filesystems.disks.{$candidate}");
        if (! is_array($diskConfig)) {
            return $fallbackDisk;
        }

        $driver = $diskConfig['driver'] ?? null;

        // Supports Storage::fake('s3') in tests as well as custom local-driver disks
        if ($driver === 'local') {
            return $candidate;
        }

        if ($driver === 's3') {
            $hasS3Driver = class_exists(\League\Flysystem\AwsS3V3\AwsS3V3Adapter::class);
            $hasCredentials = ! empty($diskConfig['key'])
                && ! empty($diskConfig['secret'])
                && ! empty($diskConfig['region'])
                && ! empty($diskConfig['bucket']);

            if ($hasS3Driver && $hasCredentials) {
                return $candidate;
            }

            try {
                if (Storage::disk($candidate)->getAdapter() instanceof \League\Flysystem\Local\LocalFilesystemAdapter) {
                    return $candidate;
                }
            } catch (Throwable) {
                return $fallbackDisk;
            }

            return $fallbackDisk;
        }

        return is_string($configured) && trim($configured) !== '' ? $candidate : $fallbackDisk;
    }

    /**
     * Resolve which disk currently holds the given proof file, checking primary disk then local fallback.
     */
    public function resolveExistingProofDisk(?string $proofPath): ?string
    {
        if (! is_string($proofPath) || trim($proofPath) === '') {
            return null;
        }

        $fallbackDisk = (string) config('filesystems.payment_proof_fallback_disk', 'local');
        $primaryDisk = $this->resolveProofDiskName();

        $candidates = array_values(array_unique(array_filter([
            $primaryDisk,
            $fallbackDisk,
        ])));

        foreach ($candidates as $disk) {
            try {
                if (Storage::disk($disk)->exists($proofPath)) {
                    return $disk;
                }
            } catch (Throwable $e) {
                Log::warning('Gagal memeriksa berkas bukti pembayaran pada disk storage.', [
                    'disk' => $disk,
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        return null;
    }

    /**
     * Stream a private payment proof file cleanly without exposing public storage URLs.
     */
    public function streamProofResponse(?string $proofPath): StreamedResponse
    {
        $disk = $this->resolveExistingProofDisk($proofPath);

        if (! $disk || ! $proofPath) {
            abort(404, 'Berkas bukti pembayaran tidak ditemukan.');
        }

        return Storage::disk($disk)->response($proofPath, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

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
        // Store proof file in private storage (object storage or local fallback) with random filename
        $extension = strtolower($proofFile->getClientOriginalExtension());
        $safeFilename = Str::random(40) . ($extension ? '.' . $extension : '');
        $directory = 'payments/' . $booking->booking_code;

        $fallbackDisk = (string) config('filesystems.payment_proof_fallback_disk', 'local');
        $targetDisk = $this->resolveProofDiskName();
        $storedDisk = $targetDisk;
        $storedPath = false;

        if ($targetDisk !== $fallbackDisk) {
            try {
                $storedPath = $proofFile->storeAs($directory, $safeFilename, [
                    'disk' => $targetDisk,
                    'visibility' => 'private',
                ]);
            } catch (Throwable $e) {
                Log::warning('Gagal mengunggah bukti pembayaran ke object storage, beralih ke storage lokal.', [
                    'booking_code' => $booking->booking_code,
                    'disk' => $targetDisk,
                    'exception' => $e->getMessage(),
                ]);
                $storedPath = false;
            }
        }

        if (! is_string($storedPath) || $storedPath === '') {
            $storedDisk = $fallbackDisk;
            $storedPath = $proofFile->storeAs($directory, $safeFilename, [
                'disk' => $fallbackDisk,
                'visibility' => 'private',
            ]);
        }

        if (! is_string($storedPath) || $storedPath === '') {
            throw ValidationException::withMessages([
                'proof_file' => 'Gagal menyimpan berkas bukti pembayaran. Silakan coba lagi.',
            ]);
        }

        try {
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
        } catch (Throwable $e) {
            try {
                Storage::disk($storedDisk)->delete($storedPath);
            } catch (Throwable) {
                // Ignore cleanup failure when aborting transaction
            }

            throw $e;
        }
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