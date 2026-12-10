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
     * Menentukan disk utama untuk penyimpanan bukti pembayaran.
     */
    public function resolveProofDiskName(): string
    {
        $fallbackDisk = (string) config(
            'filesystems.payment_proof_fallback_disk',
            'local'
        );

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

        if ($driver === 'local') {
            return $candidate;
        }

        if ($driver === 's3') {
            $hasS3Driver = class_exists(
                'League\\Flysystem\\AwsS3V3\\AwsS3V3Adapter'
            );

            $hasCredentials = ! empty($diskConfig['key'])
                && ! empty($diskConfig['secret'])
                && ! empty($diskConfig['region'])
                && ! empty($diskConfig['bucket']);

            if ($hasS3Driver && $hasCredentials) {
                return $candidate;
            }

            try {
                $filesystem = Storage::disk($candidate);

                if (
                    $filesystem->getAdapter()
                    instanceof \League\Flysystem\Local\LocalFilesystemAdapter
                ) {
                    return $candidate;
                }
            } catch (Throwable) {
                return $fallbackDisk;
            }

            return $fallbackDisk;
        }

        return is_string($configured) && trim($configured) !== ''
            ? $candidate
            : $fallbackDisk;
    }

    /**
     * Menentukan disk tempat bukti pembayaran tersimpan.
     */
    public function resolveExistingProofDisk(?string $proofPath): ?string
    {
        if (! is_string($proofPath) || trim($proofPath) === '') {
            return null;
        }

        $fallbackDisk = (string) config(
            'filesystems.payment_proof_fallback_disk',
            'local'
        );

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
                Log::warning(
                    'Gagal memeriksa berkas bukti pembayaran pada disk storage.',
                    [
                        'disk' => $disk,
                        'exception' => $e->getMessage(),
                    ]
                );
            }
        }

        return null;
    }

    /**
     * Menampilkan bukti pembayaran dari penyimpanan privat.
     */
    public function streamProofResponse(?string $proofPath): StreamedResponse
    {
        $disk = $this->resolveExistingProofDisk($proofPath);

        if (! $disk || ! $proofPath) {
            abort(404, 'Berkas bukti pembayaran tidak ditemukan.');
        }

        $filesystem = Storage::disk($disk);

        return $filesystem->response($proofPath, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    /**
     * Menyimpan bukti pembayaran dan mengirim pembayaran
     * ke antrean verifikasi Admin.
     */
    public function submitPaymentProof(
        Booking $booking,
        string $paymentMethod,
        UploadedFile $proofFile,
        float $amount
    ): Payment {
        $extension = strtolower(
            $proofFile->getClientOriginalExtension()
        );

        $safeFilename = Str::random(40)
            . ($extension ? '.' . $extension : '');

        $directory = 'payments/' . $booking->booking_code;

        $fallbackDisk = (string) config(
            'filesystems.payment_proof_fallback_disk',
            'local'
        );

        $targetDisk = $this->resolveProofDiskName();
        $storedDisk = $targetDisk;
        $storedPath = false;

        if ($targetDisk !== $fallbackDisk) {
            try {
                $storedPath = $proofFile->storeAs(
                    $directory,
                    $safeFilename,
                    [
                        'disk' => $targetDisk,
                        'visibility' => 'private',
                    ]
                );
            } catch (Throwable $e) {
                Log::warning(
                    'Gagal mengunggah bukti pembayaran ke object storage, beralih ke storage lokal.',
                    [
                        'booking_code' => $booking->booking_code,
                        'disk' => $targetDisk,
                        'exception' => $e->getMessage(),
                    ]
                );

                $storedPath = false;
            }
        }

        if (! is_string($storedPath) || $storedPath === '') {
            $storedDisk = $fallbackDisk;

            $storedPath = $proofFile->storeAs(
                $directory,
                $safeFilename,
                [
                    'disk' => $fallbackDisk,
                    'visibility' => 'private',
                ]
            );
        }

        if (! is_string($storedPath) || $storedPath === '') {
            throw ValidationException::withMessages([
                'proof_file' => 'Gagal menyimpan berkas bukti pembayaran. Silakan coba lagi.',
            ]);
        }

        try {
            return DB::transaction(function () use (
                $booking,
                $paymentMethod,
                $amount,
                $storedPath
            ) {
                $lockedBooking = Booking::where('id', $booking->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedBooking->status !== 'pending') {
                    throw ValidationException::withMessages([
                        'payment' => "Pemesanan dengan status [{$lockedBooking->status}] tidak menerima pengunggahan bukti pembayaran.",
                    ]);
                }

                if (
                    $lockedBooking->payment_deadline
                    && now()->isAfter($lockedBooking->payment_deadline)
                ) {
                    throw ValidationException::withMessages([
                        'payment' => 'Batas waktu pembayaran telah berakhir. Pemesanan ini tidak dapat diproses lagi.',
                    ]);
                }

                $hasPendingVerification = $lockedBooking->payments()
                    ->where('status', 'pending_verification')
                    ->lockForUpdate()
                    ->exists();

                if ($hasPendingVerification) {
                    throw ValidationException::withMessages([
                        'payment' => 'Bukti pembayaran sebelumnya masih dalam antrean verifikasi Admin. Harap tunggu konfirmasi.',
                    ]);
                }

                $lastAttempt = $lockedBooking->payments()
                    ->max('attempt_number') ?? 0;

                $attemptNumber = $lastAttempt + 1;

                $payment = new Payment();
                $payment->booking_id = $lockedBooking->id;
                $payment->attempt_number = $attemptNumber;
                $payment->payment_method = $paymentMethod;
                $payment->amount = $amount > 0
                    ? $amount
                    : (float) $lockedBooking->total_amount;
                $payment->proof_path = $storedPath;
                $payment->status = 'pending_verification';
                $payment->save();

                $lockedBooking->markAsWaitingVerification();

                return $payment;
            });
        } catch (Throwable $e) {
            try {
                Storage::disk($storedDisk)->delete($storedPath);
            } catch (Throwable) {
                // Abaikan kegagalan penghapusan berkas sementara.
            }

            throw $e;
        }
    }

    /**
     * Memverifikasi pembayaran dan menerbitkan e-tiket.
     */
    public function verifyPayment(
        Payment $payment,
        User $admin
    ): void {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages([
                'payment' => 'Hanya Administrator yang berwenang memverifikasi pembayaran.',
            ]);
        }

        DB::transaction(function () use ($payment, $admin) {
            $lockedPayment = Payment::where('id', $payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== 'pending_verification') {
                throw ValidationException::withMessages([
                    'payment' => "Pembayaran dengan status [{$lockedPayment->status}] tidak dapat diverifikasi.",
                ]);
            }

            $booking = Booking::where('id', $lockedPayment->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($booking->status !== 'waiting_verification') {
                throw ValidationException::withMessages([
                    'payment' => "Pemesanan dengan status [{$booking->status}] tidak dapat dikonfirmasi melalui verifikasi pembayaran.",
                ]);
            }

            $paymentAmount = number_format(
                (float) $lockedPayment->amount,
                2,
                '.',
                ''
            );

            $bookingAmount = number_format(
                (float) $booking->total_amount,
                2,
                '.',
                ''
            );

            if ($paymentAmount !== $bookingAmount) {
                throw ValidationException::withMessages([
                    'payment' => 'Nominal pembayaran tidak sesuai dengan total tagihan pemesanan.',
                ]);
            }

            $booking->load('bookingSeats');

            if ($booking->bookingSeats->isEmpty()) {
                throw ValidationException::withMessages([
                    'booking' => 'Pemesanan tidak memiliki data kursi. E-tiket tidak dapat diterbitkan.',
                ]);
            }

            // Catat pembayaran telah diverifikasi.
            $lockedPayment->verify($admin->id);

            // Konfirmasi booking sebelum menerbitkan tiket.
            $booking->markAsConfirmed();

            // Terbitkan tiket untuk seluruh kursi dalam booking.
            // Jika penerbitan gagal, transaksi akan dibatalkan.
            $this->ticketService->issueTicketsForBooking($booking);
        });
    }

    /**
     * Menolak pembayaran yang tidak valid.
     *
     * Booking yang sudah dibatalkan atau kedaluwarsa
     * tetap mempertahankan statusnya.
     */
    public function rejectPayment(
        Payment $payment,
        User $admin,
        string $reason
    ): void {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages([
                'payment' => 'Hanya Administrator yang berwenang menolak pembayaran.',
            ]);
        }

        DB::transaction(function () use (
            $payment,
            $admin,
            $reason
        ) {
            $lockedPayment = Payment::where('id', $payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayment->status !== 'pending_verification') {
                throw ValidationException::withMessages([
                    'payment' => "Pembayaran dengan status [{$lockedPayment->status}] tidak dapat diproses penolakan.",
                ]);
            }

            $booking = Booking::where('id', $lockedPayment->booking_id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array(
                $booking->status,
                ['waiting_verification', 'cancelled', 'expired'],
                true
            )) {
                throw ValidationException::withMessages([
                    'payment' => "Pemesanan dengan status [{$booking->status}] tidak dapat diproses penolakan.",
                ]);
            }

            // Catat pembayaran ditolak oleh Admin.
            $lockedPayment->reject($admin->id, $reason);

            // Booking yang sudah dibatalkan atau kedaluwarsa
            // tidak boleh diubah kembali menjadi pending.
            if ($booking->status !== 'waiting_verification') {
                return;
            }

            if (
                $booking->payment_deadline
                && now()->isAfter($booking->payment_deadline)
            ) {
                $booking->markAsExpired();

                $booking->loadMissing('bookingSeats');

                foreach ($booking->bookingSeats as $seat) {
                    $seat->releaseSeatKey();
                }

                return;
            }

            // Jika pembayaran ditolak sebelum tenggat,
            // penumpang dapat mengunggah bukti pembayaran ulang.
            $booking->status = 'pending';
            $booking->save();
        });
    }
}
