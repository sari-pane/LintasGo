<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TicketService
{
    public function issueTicketsForBooking(Booking $booking): Collection
    {
        if ($booking->status !== 'confirmed') {
            throw ValidationException::withMessages([
                'booking' => 'E-tiket hanya dapat diterbitkan untuk pemesanan yang telah terkonfirmasi sah.',
            ]);
        }

        return DB::transaction(function () use ($booking) {
            $issuedTickets = new Collection();

            foreach ($booking->bookingSeats as $bookingSeat) {
                $existingTicket = Ticket::where('booking_seat_id', $bookingSeat->id)->first();
                if ($existingTicket) {
                    $issuedTickets->push($existingTicket);
                    continue;
                }

                $ticketCode = $this->generateUniqueTicketCode();
                $qrIdentifier = $this->generateUniqueQrIdentifier($bookingSeat->id);

                $ticket = new Ticket();
                $ticket->booking_seat_id = $bookingSeat->id;
                $ticket->ticket_code = $ticketCode;
                $ticket->qr_code_identifier = $qrIdentifier;
                $ticket->status = 'issued';
                $ticket->save();

                $issuedTickets->push($ticket);
            }

            return $issuedTickets;
        });
    }

    public function processCheckIn(string $identifierOrCode, User $admin): Ticket
    {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages([
                'checkin' => 'Hanya Administrator yang memiliki otorisasi melakukan proses check-in.',
            ]);
        }

        $cleanCode = trim($identifierOrCode);

        return DB::transaction(function () use ($cleanCode, $admin) {
            $ticket = Ticket::with(['bookingSeat.booking', 'bookingSeat.schedule.route', 'bookingSeat.seat'])
                ->where(function ($query) use ($cleanCode) {
                    $query->where('qr_code_identifier', $cleanCode)
                        ->orWhere('ticket_code', $cleanCode);
                })
                ->lockForUpdate()
                ->first();

            if (! $ticket) {
                throw ValidationException::withMessages([
                    'ticket' => 'Tiket tidak ditemukan dalam sistem LintasGo.',
                ]);
            }

            if ($ticket->status === 'checked_in') {
                $checkedAt = $ticket->checked_in_at ? $ticket->checked_in_at->format('d/m/Y H:i') : '-';
                throw ValidationException::withMessages([
                    'ticket' => "Tiket ini sudah pernah digunakan untuk check-in pada {$checkedAt} WIB.",
                ]);
            }

            if ($ticket->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'ticket' => 'Tiket ini telah dibatalkan dan tidak dapat digunakan untuk boarding.',
                ]);
            }

            if ($ticket->bookingSeat?->booking?->status !== 'confirmed') {
                throw ValidationException::withMessages([
                    'ticket' => 'Pemesanan untuk tiket ini belum berstatus terkonfirmasi.',
                ]);
            }

            $scheduleStatus = $ticket->bookingSeat?->schedule?->status;
            if (! in_array($scheduleStatus, ['scheduled', 'boarding'], true)) {
                throw ValidationException::withMessages([
                    'ticket' => 'Check-in ditolak karena status jadwal perjalanan tidak sedang dibuka untuk boarding.',
                ]);
            }

            $ticket->checkIn($admin->id);

            return $ticket->fresh();
        });
    }

    private function generateUniqueTicketCode(): string
    {
        do {
            $code = 'TIX-' . date('ymd') . '-' . strtoupper(Str::random(5));
        } while (Ticket::where('ticket_code', $code)->exists());

        return $code;
    }

    private function generateUniqueQrIdentifier(int $bookingSeatId): string
    {
        do {
            $hash = hash('sha256', $bookingSeatId . Str::random(32) . microtime(true));
        } while (Ticket::where('qr_code_identifier', $hash)->exists());

        return $hash;
    }
}
