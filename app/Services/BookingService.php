<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingSeat;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    public function createBooking(
        User $user,
        Schedule $schedule,
        array $passengers,
        ?string $notes = null,
        ?string $pickupAddress = null
    ): Booking {
        $count = count($passengers);

        if ($count < 1 || $count > 3) {
            throw ValidationException::withMessages([
                'passengers' => 'Pemesanan harus berisi minimal 1 dan maksimal 3 kursi dalam satu transaksi.',
            ]);
        }

        if (
            $schedule->status !== 'scheduled' ||
            $schedule->departure_time->isPast()
        ) {
            throw ValidationException::withMessages([
                'schedule_id' => 'Jadwal perjalanan tidak tersedia untuk pemesanan tiket.',
            ]);
        }

        $requestedSeatIds = array_column($passengers, 'seat_id');

        if (count($requestedSeatIds) !== count(array_unique($requestedSeatIds))) {
            throw ValidationException::withMessages([
                'seats' => 'Tidak boleh memilih kursi yang sama lebih dari satu kali dalam satu pemesanan.',
            ]);
        }

        $validSeatCount = Seat::where('vehicle_id', $schedule->vehicle_id)
            ->whereIn('id', $requestedSeatIds)
            ->count();

        if ($validSeatCount !== $count) {
            throw ValidationException::withMessages([
                'seats' => 'Satu atau lebih kursi yang dipilih bukan merupakan bagian dari armada jadwal perjalanan ini.',
            ]);
        }

        $totalAmount = (float) $schedule->price * $count;

        try {
            return DB::transaction(function () use (
                $user,
                $schedule,
                $passengers,
                $requestedSeatIds,
                $count,
                $totalAmount,
                $notes,
                $pickupAddress
            ) {
                $occupiedSeatIds = BookingSeat::where('schedule_id', $schedule->id)
                    ->whereIn('seat_id', $requestedSeatIds)
                    ->whereNotNull('active_seat_key')
                    ->lockForUpdate()
                    ->pluck('seat_id')
                    ->all();

                if (! empty($occupiedSeatIds)) {
                    throw ValidationException::withMessages([
                        'seats' => 'Satu atau lebih kursi yang Anda pilih baru saja dipesan oleh pengguna lain. Silakan pilih kursi lain.',
                    ]);
                }

                $bookingCode = $this->generateUniqueBookingCode();

                $booking = new Booking();
                $booking->booking_code = $bookingCode;
                $booking->user_id = $user->id;
                $booking->schedule_id = $schedule->id;
                $booking->total_passengers = $count;
                $booking->total_amount = $totalAmount;
                $booking->status = 'pending';
                $booking->payment_deadline = now()->addMinutes(60);
                $booking->notes = $notes;
                $booking->pickup_address = $pickupAddress !== null
                    ? trim($pickupAddress)
                    : null;
                $booking->save();

                foreach ($passengers as $passenger) {
                    $bookingSeat = new BookingSeat();
                    $bookingSeat->booking_id = $booking->id;
                    $bookingSeat->schedule_id = $schedule->id;
                    $bookingSeat->seat_id = $passenger['seat_id'];
                    $bookingSeat->passenger_name = $passenger['name'];
                    $bookingSeat->passenger_phone = $passenger['phone'] ?? null;
                    $bookingSeat->allocateSeatKey();
                    $bookingSeat->save();
                }

                return $booking->load([
                    'bookingSeats.seat',
                    'schedule.route',
                    'schedule.vehicle',
                ]);
            });
        } catch (QueryException $e) {
            if (isset($e->errorInfo[1]) && $e->errorInfo[1] === 1062) {
                throw ValidationException::withMessages([
                    'seats' => 'Kursi yang Anda pilih baru saja diambil oleh pemesan lain.',
                ]);
            }

            throw $e;
        }
    }

    public function cancelBooking(
        Booking $booking,
        User $actor,
        ?string $reason = null
    ): void {
        if ($actor->id !== $booking->user_id && ! $actor->isAdmin()) {
            throw ValidationException::withMessages([
                'booking' => 'Anda tidak memiliki hak akses untuk membatalkan pemesanan ini.',
            ]);
        }

        DB::transaction(function () use ($booking) {
            $lockedBooking = Booking::where('id', $booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($lockedBooking->status, ['pending', 'waiting_verification'], true)) {
                throw ValidationException::withMessages([
                    'booking' => "Pemesanan dengan status [{$lockedBooking->status}] tidak dapat dibatalkan.",
                ]);
            }

            $lockedBooking->markAsCancelled();

            $lockedBooking->loadMissing('bookingSeats');

            foreach ($lockedBooking->bookingSeats as $seat) {
                $seat->releaseSeatKey();
            }
        });
    }

    public function expireBooking(Booking $booking): void
    {
        if (
            $booking->status === 'pending' &&
            $booking->payment_deadline &&
            now()->isAfter($booking->payment_deadline)
        ) {
            DB::transaction(function () use ($booking) {
                $lockedBooking = Booking::where('id', $booking->id)
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $lockedBooking ||
                    $lockedBooking->status !== 'pending' ||
                    ! $lockedBooking->payment_deadline ||
                    ! now()->isAfter($lockedBooking->payment_deadline)
                ) {
                    return;
                }

                $lockedBooking->markAsExpired();

                $lockedBooking->loadMissing('bookingSeats');

                foreach ($lockedBooking->bookingSeats as $seat) {
                    $seat->releaseSeatKey();
                }
            });
        }
    }

    private function generateUniqueBookingCode(): string
    {
        do {
            $code = 'LG-' . date('Ymd') . '-' . strtoupper(Str::random(5));
        } while (Booking::where('booking_code', $code)->exists());

        return $code;
    }
}
