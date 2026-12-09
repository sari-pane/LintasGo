<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use Illuminate\Http\Request;

class ManifestController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'status' => ['nullable', 'in:scheduled,departed,arrived,cancelled'],
        ]);

        $query = Schedule::with(['route', 'vehicle', 'driver'])
            ->withCount(['bookingSeats as confirmed_seats_count' => function ($q) {
                $q->whereHas('booking', function ($bq) {
                    $bq->where('status', 'confirmed');
                });
            }]);

        if (! empty($validated['date'])) {
            $query->whereDate('departure_time', $request->date);
        }

        if (! empty($validated['status'])) {
            $query->where('status', $request->status);
        }

        $schedules = $query->orderByDesc('departure_time')->paginate(12)->withQueryString();

        return view('admin.manifest.index', compact('schedules'));
    }

    public function show(Schedule $schedule)
    {
        $schedule->load([
            'route',
            'vehicle.seats' => fn ($q) => $q->orderBy('id'),
            'driver',
            'bookingSeats' => fn ($q) => $q->whereNotNull('active_seat_key')
                ->with(['booking.user', 'seat', 'ticket.checkedInBy']),
        ]);

        $bookingSeats = $schedule->bookingSeats()
            ->whereHas('booking', function ($q) {
                $q->where('status', 'confirmed');
            })
            ->with(['seat', 'ticket', 'booking.user'])
            ->get()
            ->sortBy(function ($bs) {
                return $bs->seat->seat_number ?? $bs->id;
            });

        $activeSeatsBySeatId = $schedule->bookingSeats->keyBy('seat_id');

        $totalCapacity = $schedule->vehicle->total_seats ?? ($schedule->vehicle->seats ? $schedule->vehicle->seats->count() : 0);
        $totalBooked = $bookingSeats->count();
        $totalCheckedIn = $bookingSeats->filter(function ($bs) {
            return $bs->ticket && $bs->ticket->status === 'checked_in';
        })->count();
        $totalNotCheckedIn = $totalBooked - $totalCheckedIn;

        $manifestSummary = [
            'total_capacity' => $totalCapacity,
            'booked_seats' => $activeSeatsBySeatId->count(),
            'confirmed_passengers' => $schedule->bookingSeats->filter(fn ($bs) => $bs->booking?->status === 'confirmed')->count(),
            'checked_in_count' => $totalCheckedIn,
        ];

        return view('admin.manifest.show', compact(
            'schedule',
            'bookingSeats',
            'totalCapacity',
            'totalBooked',
            'totalCheckedIn',
            'totalNotCheckedIn',
            'activeSeatsBySeatId',
            'manifestSummary'
        ));
    }
}
