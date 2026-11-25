<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CheckinController extends Controller
{
    /**
     * Tampilkan halaman pemindai QR & input kode tiket manual serta riwayat check-in hari ini.
     */
    public function index()
    {
        // Otorisasi admin
        if (! auth()->check() || auth()->user()->role !== 'admin') {
            abort(403, 'Akses tidak sah. Halaman ini hanya dapat diakses oleh Administrator.');
        }

        // Ambil tiket yang sudah di-check-in hari ini
        $todayCheckedInTickets = Ticket::with([
            'bookingSeat.seat',
            'bookingSeat.booking.schedule.route',
            'checkedInBy',
        ])
            ->where('status', 'checked_in')
            ->whereDate('checked_in_at', Carbon::today())
            ->orderByDesc('checked_in_at')
            ->take(15)
            ->get();

        return view('admin.check-in.index', compact('todayCheckedInTickets'));
    }

    /**
     * Proses validasi check-in tiket penumpang via QR code identifier atau kode tiket manual.
     */
    public function store(Request $request)
    {
        // Otorisasi admin
        if (! auth()->check() || auth()->user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Akses tidak sah. Hanya Administrator yang dapat memproses check-in.',
            ], 403);
        }

        $request->validate([
            'code' => ['required', 'string'],
        ], [
            'code.required' => 'Kode tiket atau QR code tidak boleh kosong.',
        ]);

        $code = trim($request->input('code'));

        // Cari tiket berdasarkan qr_code_identifier atau ticket_code
        $ticket = Ticket::with([
            'bookingSeat.booking.schedule.route',
            'bookingSeat.booking.schedule.vehicle',
            'bookingSeat.seat',
        ])
            ->where(function ($query) use ($code) {
                $query->where('qr_code_identifier', $code)
                    ->orWhere('ticket_code', $code);
            })
            ->first();

        // 1. Jika tiket tidak ditemukan
        if (! $ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Tiket tidak terdaftar di sistem. Periksa kembali kode tiket atau kode QR yang dipindai.',
            ], 404);
        }

        $bookingSeat = $ticket->bookingSeat;
        $booking = $bookingSeat?->booking;
        $schedule = $booking?->schedule;

        // 2. Jika status booking belum confirmed
        if (! $booking || $booking->status !== 'confirmed') {
            $statusText = $booking ? $booking->status : 'tidak valid';

            return response()->json([
                'success' => false,
                'message' => "Pemesanan untuk tiket ini belum terkonfirmasi (status saat ini: {$statusText}).",
                'ticket_code' => $ticket->ticket_code,
            ], 422);
        }

        // 3. Jika tiket sudah pernah digunakan check-in
        if ($ticket->status === 'checked_in') {
            $checkedInTime = $ticket->checked_in_at ? $ticket->checked_in_at->format('d/m/Y H:i') . ' WIB' : '-';

            return response()->json([
                'success' => false,
                'message' => "Tiket ini sudah pernah digunakan untuk check-in pada {$checkedInTime}.",
                'ticket_code' => $ticket->ticket_code,
                'passenger_name' => $bookingSeat->passenger_name,
                'seat_number' => $bookingSeat->seat->seat_number ?? '-',
                'checked_in_at' => $checkedInTime,
            ], 422);
        }

        // 4. Jika status tiket bukan issued
        if ($ticket->status !== 'issued') {
            return response()->json([
                'success' => false,
                'message' => "Tiket tidak valid untuk check-in (status tiket: {$ticket->status}).",
                'ticket_code' => $ticket->ticket_code,
            ], 422);
        }

        // 5. Validasi status jadwal keberangkatan (harus scheduled atau boarding)
        if ($schedule && ! in_array($schedule->status, ['scheduled', 'boarding'])) {
            return response()->json([
                'success' => false,
                'message' => "Jadwal perjalanan tidak aktif untuk check-in (status perjalanan: {$schedule->status}).",
                'ticket_code' => $ticket->ticket_code,
            ], 422);
        }

        // Check-in valid: perbarui status tiket
        $ticket->update([
            'status' => 'checked_in',
            'checked_in_at' => now(),
            'checked_in_by' => auth()->id(),
        ]);

        $routeText = ($schedule && $schedule->route)
            ? ($schedule->route->origin . ' → ' . $schedule->route->destination)
            : '-';

        $departureText = ($schedule && $schedule->departure_time)
            ? $schedule->departure_time->format('d M Y, H:i') . ' WIB'
            : '-';

        return response()->json([
            'success' => true,
            'message' => 'Check-in BERHASIL! Tiket diverifikasi resmi.',
            'ticket_code' => $ticket->ticket_code,
            'passenger_name' => $bookingSeat->passenger_name,
            'passenger_phone' => $bookingSeat->passenger_phone ?? '-',
            'seat_number' => $bookingSeat->seat->seat_number ?? '-',
            'seat_position' => $bookingSeat->seat->seat_position ?? '-',
            'route' => $routeText,
            'departure_time' => $departureText,
            'vehicle' => ($schedule && $schedule->vehicle) ? ($schedule->vehicle->brand . ' (' . $schedule->vehicle->plate_number . ')') : '-',
            'checked_in_at' => $ticket->checked_in_at->format('d/m/Y H:i:s') . ' WIB',
        ], 200);
    }
}
