<?php

namespace App\Http\Controllers;

use App\Models\Route;
use App\Models\Schedule;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class HomeController extends Controller
{
    /** Jumlah maksimum card jadwal yang ditampilkan di beranda. */
    private const SUMMARY_LIMIT = 2;

    public function index(): View
    {
        try {
            $publicRoutes = Route::query()
                ->where('is_active', true)
                ->withMin(['schedules' => fn ($q) => $q->where('status', 'scheduled')->where('departure_time', '>', now())], 'price')
                ->orderBy('origin')
                ->orderBy('destination')
                ->get();

            $upcomingQuery = Schedule::query()
                ->whereHas('route', fn ($q) => $q->where('is_active', true))
                ->whereHas('vehicle', fn ($q) => $q->where('status', 'active'))
                ->whereHas('driver', fn ($q) => $q->where('status', 'active'))
                ->where('status', 'scheduled')
                ->where('departure_time', '>', now());

            $totalSchedules = (clone $upcomingQuery)->count();

            // Beranda hanya menampilkan ringkasan (maks. 2 jadwal terdekat).
            // Daftar lengkap + pencarian ada di halaman Jadwal.
            $schedules = (clone $upcomingQuery)
                ->with([
                    'route',
                    'vehicle.seats',
                    'driver',
                    'bookingSeats' => fn ($q) => $q->whereNotNull('active_seat_key'),
                ])
                ->orderBy('departure_time')
                ->limit(self::SUMMARY_LIMIT)
                ->get();

            $tripsData = $schedules->map(function (Schedule $s) {
                $occupiedCount = $s->bookingSeats->pluck('seat_id')->unique()->count();
                $totalSeats = $s->vehicle->seats->count() > 0
                    ? $s->vehicle->seats->count()
                    : ($s->vehicle->total_seats ?? 0);
                $availableSeats = max(0, $totalSeats - $occupiedCount);

                return [
                    'id' => $s->id,
                    'origin' => $s->route?->origin ?? '',
                    'destination' => $s->route?->destination ?? '',
                    'duration' => $s->route?->estimated_duration ?? '-',
                    'dep' => $s->departure_time ? $s->departure_time->format('H:i') : '-',
                    'arr' => $s->arrival_time ? $s->arrival_time->format('H:i') : '-',
                    'date_label' => $s->departure_time ? $s->departure_time->locale('id')->isoFormat('ddd, D MMM Y') : '',
                    'brand' => $s->vehicle?->brand ?? 'Armada LintasGo',
                    'plate' => $s->vehicle?->plate_number ?? '-',
                    'facility' => $s->vehicle?->facility ?? 'AC, Kursi Nyaman',
                    'total_seats' => $totalSeats,
                    'available_seats' => $availableSeats,
                    'price' => (float) $s->price,
                    'book_url' => route('jadwal.pesan', $s),
                ];
            })->values();
        } catch (\Throwable) {
            $publicRoutes = collect();
            $tripsData = collect();
            $totalSchedules = 0;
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

        return view('welcome', compact('publicRoutes', 'tripsData', 'totalSchedules', 'authUser'));
    }
}