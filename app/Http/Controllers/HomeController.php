<?php

namespace App\Http\Controllers;

use App\Models\Route;
use App\Models\Schedule;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        try {
            $publicRoutes = Route::query()
                ->where('is_active', true)
                ->withMin(['schedules' => fn ($q) => $q->where('status', 'scheduled')->where('departure_time', '>', now())], 'price')
                ->orderBy('origin')
                ->orderBy('destination')
                ->get();

            $origins = $publicRoutes->pluck('origin')->unique()->values();
            $destinations = $publicRoutes->pluck('destination')->unique()->values();

            $schedules = Schedule::query()
                ->with([
                    'route',
                    'vehicle.seats' => fn ($q) => $q->orderBy('id'),
                    'driver',
                    'bookingSeats' => fn ($q) => $q->whereNotNull('active_seat_key'),
                ])
                ->whereHas('route', fn ($q) => $q->where('is_active', true))
                ->whereHas('vehicle', fn ($q) => $q->where('status', 'active'))
                ->whereHas('driver', fn ($q) => $q->where('status', 'active'))
                ->where('status', 'scheduled')
                ->where('departure_time', '>', now())
                ->orderBy('departure_time')
                ->get();

            $tripsData = $schedules->map(function (Schedule $s) {
                $occupiedSeatIds = $s->bookingSeats->pluck('seat_id')->flip()->all();

                $seats = $s->vehicle
                    ? $s->vehicle->seats->map(fn ($seat) => [
                        'id' => $seat->id,
                        'seat_number' => $seat->seat_number,
                        'seat_position' => $seat->seat_position,
                        'is_available' => ! isset($occupiedSeatIds[$seat->id]),
                    ])->values()->all()
                    : [];

                $totalSeats = count($seats) > 0 ? count($seats) : ($s->vehicle->total_seats ?? 0);
                $occupiedCount = count($occupiedSeatIds);
                $availableSeats = max(0, $totalSeats - $occupiedCount);

                return [
                    'id' => $s->id,
                    'origin' => $s->route?->origin ?? '',
                    'destination' => $s->route?->destination ?? '',
                    'duration' => $s->route?->estimated_duration ?? '-',
                    'dep' => $s->departure_time ? $s->departure_time->format('H:i') : '-',
                    'arr' => $s->arrival_time ? $s->arrival_time->format('H:i') : '-',
                    'date' => $s->departure_time ? $s->departure_time->format('Y-m-d') : '',
                    'date_label' => $s->departure_time ? $s->departure_time->locale('id')->isoFormat('ddd, D MMM Y') : '',
                    'brand' => $s->vehicle?->brand ?? 'Armada LintasGo',
                    'plate' => $s->vehicle?->plate_number ?? '-',
                    'facility' => $s->vehicle?->facility ?? 'AC, Kursi Nyaman',
                    'total_seats' => $totalSeats,
                    'available_seats' => $availableSeats,
                    'price' => (float) $s->price,
                    'seats' => $seats,
                    'book_url' => route('jadwal.pesan', $s),
                ];
            })->values();
        } catch (\Throwable) {
            $publicRoutes = collect();
            $origins = collect();
            $destinations = collect();
            $schedules = collect();
            $tripsData = collect();
        }

        $authUser = null;
        if (Auth::check()) {
            /** @var \App\Models\User $user */
            $user = Auth::user();
            $authUser = [
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone ?? '',
                'role' => $user->role,
                'isAdmin' => $user->isAdmin(),
            ];
        }

        return view('welcome', compact('publicRoutes', 'origins', 'destinations', 'schedules', 'tripsData', 'authUser'));
    }
}
