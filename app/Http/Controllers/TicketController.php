<?php

namespace App\Http\Controllers;

use App\Models\Ticket;

class TicketController extends Controller
{
    /**
     * Tampilkan halaman E-Ticket resmi dan kode QR untuk penumpang.
     */
    public function show(Ticket $ticket)
    {
        // Muat relasi pemesanan, pengguna, rute, jadwal, armada, sopir, dan kursi
        $ticket->load([
            'bookingSeat.booking.user',
            'bookingSeat.booking.schedule.route',
            'bookingSeat.booking.schedule.vehicle',
            'bookingSeat.booking.schedule.driver',
            'bookingSeat.seat',
        ]);

        $booking = $ticket->bookingSeat->booking;

        // Pastikan hanya pemilik pemesanan yang dapat melihat e-ticket
        if ($booking->user_id !== auth()->id()) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat tiket ini.');
        }

        // Pastikan status pemesanan sudah confirmed
        if ($booking->status !== 'confirmed') {
            abort(403, 'E-Ticket hanya dapat diakses untuk pemesanan yang telah terkonfirmasi.');
        }

        return view('passenger.ticket.show', compact('ticket'));
    }
}
