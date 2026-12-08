<?php

namespace App\Http\Controllers\Passenger;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\Ticket;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class TicketController extends Controller
{
    public const CHECK_IN_BEFORE_MINUTES = 120;
    public const CHECK_IN_AFTER_MINUTES = 30;

    public function __construct(
        protected TicketService $ticketService
    ) {}

    public function index(Request $request): View|JsonResponse
    {
        $tickets = Ticket::query()
            ->whereHas('bookingSeat.booking', function ($q) {
                $q->where('user_id', Auth::id())
                    ->where('status', 'confirmed');
            })
            ->with([
                'bookingSeat.seat',
                'bookingSeat.booking.schedule.route',
                'bookingSeat.booking.schedule.vehicle',
            ])
            ->latest()
            ->paginate(10);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'data' => $tickets,
            ]);
        }

        return view('passenger.tickets.index', compact('tickets'));
    }

    public function show(Ticket $ticket, Request $request): View|JsonResponse
    {
        $ticket->load([
            'bookingSeat.seat',
            'bookingSeat.booking.schedule.route',
            'bookingSeat.booking.schedule.vehicle',
            'bookingSeat.booking.schedule.driver',
        ]);

        // Enforce passenger ownership via booking
        if ($ticket->bookingSeat?->booking?->user_id !== Auth::id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat tiket ini.');
        }

        // E-ticket is only accessible after booking confirmation
        if ($ticket->bookingSeat?->booking?->status !== 'confirmed') {
            abort(403, 'E-Tiket hanya dapat diakses setelah pembayaran diverifikasi dan pemesanan terkonfirmasi.');
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'ticket' => $ticket,
            ]);
        }

        return view('passenger.tickets.show', compact('ticket'));
    }

    public function checkIn(Request $request, Ticket $ticket): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'qr_token' => ['required', 'string', 'max:255'],
        ], [
            'qr_token.required' => 'Token QR check-in wajib diisi.',
            'qr_token.string' => 'Token QR check-in harus berupa teks yang valid.',
            'qr_token.max' => 'Token QR check-in maksimal 255 karakter.',
        ]);

        if ($validator->fails()) {
            return $this->checkInError($validator->errors()->first());
        }

        $ticket->loadMissing(['bookingSeat.booking.schedule']);

        if ($ticket->bookingSeat?->booking?->user_id !== Auth::id()) {
            return $this->checkInError('Anda tidak memiliki hak akses untuk melakukan check-in tiket ini.', 403);
        }

        $scannedScheduleId = Schedule::scheduleIdFromCheckInToken((string) $validator->validated()['qr_token']);
        if ($scannedScheduleId === null) {
            return $this->checkInError('QR tidak valid');
        }

        $booking = $ticket->bookingSeat?->booking;
        $schedule = $booking?->schedule;
        $ticketScheduleId = $ticket->bookingSeat?->schedule_id ?? $booking?->schedule_id;

        if ($schedule === null || $scannedScheduleId !== (int) $ticketScheduleId) {
            return $this->checkInError('QR kendaraan tidak sesuai dengan jadwal tiket ini.');
        }

        if ($booking?->status !== 'confirmed') {
            return $this->checkInError('Pemesanan untuk tiket ini belum berstatus terkonfirmasi.');
        }

        if ($ticket->status === 'cancelled') {
            return $this->checkInError('Tiket ini telah dibatalkan dan tidak dapat digunakan untuk check-in.');
        }

        if ($ticket->status === 'checked_in') {
            return $this->checkInError(
                'Tiket ini sudah melakukan check-in sebelumnya.',
                422,
                $ticket->checked_in_at?->toIso8601String()
            );
        }

        $now = now();
        $windowStart = $schedule->departure_time->copy()->subMinutes(self::CHECK_IN_BEFORE_MINUTES);
        $windowEnd = $schedule->departure_time->copy()->addMinutes(self::CHECK_IN_AFTER_MINUTES);

        if ($now->lt($windowStart)) {
            return $this->checkInError(
                sprintf(
                    'Check-in baru dibuka %d menit sebelum keberangkatan (%s WIB).',
                    self::CHECK_IN_BEFORE_MINUTES,
                    $windowStart->format('d M Y H:i')
                )
            );
        }

        if ($now->gt($windowEnd)) {
            return $this->checkInError(
                sprintf(
                    'Batas waktu check-in (%d menit setelah keberangkatan) telah berakhir.',
                    self::CHECK_IN_AFTER_MINUTES
                )
            );
        }

        $userId = (int) Auth::id();

        return DB::transaction(function () use ($ticket, $userId): JsonResponse {
            $lockedTicket = Ticket::query()
                ->whereKey($ticket->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedTicket) {
                return $this->checkInError('Tiket tidak ditemukan.');
            }

            if ($lockedTicket->status === 'cancelled') {
                return $this->checkInError('Tiket ini telah dibatalkan dan tidak dapat digunakan untuk check-in.');
            }

            if ($lockedTicket->status === 'checked_in') {
                return $this->checkInError(
                    'Tiket ini sudah melakukan check-in sebelumnya.',
                    422,
                    $lockedTicket->checked_in_at?->toIso8601String()
                );
            }

            $lockedTicket->checkIn($userId);

            return response()->json([
                'success' => true,
                'message' => 'Check-in berhasil! Selamat menikmati perjalanan Anda.',
                'checked_in_at' => $lockedTicket->checked_in_at?->toIso8601String(),
            ]);
        });
    }

    private function checkInError(string $message, int $status = 422, ?string $checkedInAt = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'checked_in_at' => $checkedInAt,
        ], $status);
    }
}
