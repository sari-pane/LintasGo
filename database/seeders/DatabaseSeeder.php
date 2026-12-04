<?php

namespace Database\Seeders;

use App\Models\Driver;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun demo
        User::updateOrCreate(
            ['email' => 'admin@lintasgo.id'],
            [
                'name' => 'Sari Oktaviani',
                'phone' => '081100001111',
                'password' => Hash::make('admin12345'),
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'febiola@lintasgo.id'],
            [
                'name' => 'Febiola Safira',
                'phone' => '081234567890',
                'password' => Hash::make('password123'),
                'role' => 'passenger',
            ]
        );

        // 2. Data rute
        $routesData = [
            [
                'origin' => 'Jember',
                'destination' => 'Surabaya',
                'distance_km' => 195,
                'estimated_duration_minutes' => 270,
                'description' => 'Via Probolinggo & Pasuruan. Tersedia pengantaran Bandara Juanda & Terminal Bungurasih.',
            ],
            [
                'origin' => 'Jember',
                'destination' => 'Malang',
                'distance_km' => 180,
                'estimated_duration_minutes' => 255,
                'description' => 'Via Lumajang atau Tol Pandaan. Armada HiAce & MPV Executive ber-AC penuh.',
            ],
            [
                'origin' => 'Jember',
                'destination' => 'Banyuwangi',
                'distance_km' => 105,
                'estimated_duration_minutes' => 165,
                'description' => 'Jalur Gumitir dengan jadwal keberangkatan pagi hingga malam menuju Pelabuhan Ketapang.',
            ],
            [
                'origin' => 'Surabaya',
                'destination' => 'Jember',
                'distance_km' => 195,
                'estimated_duration_minutes' => 270,
                'description' => 'Penjemputan Terminal Bungurasih / Bandara Juanda menuju Pool Utama Jember.',
            ],
        ];

        $routes = collect($routesData)->map(function ($data) {
            return Route::updateOrCreate(
                [
                    'origin' => $data['origin'],
                    'destination' => $data['destination'],
                ],
                array_merge($data, ['is_active' => true])
            );
        });

        // 3. Data kendaraan dan kursi
        $vehiclesData = [
            [
                'plate_number' => 'P 7011 LG',
                'brand' => 'Toyota HiAce Premio',
                'total_seats' => 7,
                'facility' => 'AC Executive, Reclining Seat, USB Port, Audio Travel',
                'seat_codes' => ['1A', '2A', '2B', '3A', '3B', '4A', '4B'],
            ],
            [
                'plate_number' => 'P 7022 LG',
                'brand' => 'MPV Innova Zenix',
                'total_seats' => 5,
                'facility' => 'Captain Seat, AC Double Blower, Kabin Senyap',
                'seat_codes' => ['1A', '2A', '2B', '3A', '3B'],
            ],
            [
                'plate_number' => 'P 7033 LG',
                'brand' => 'Isuzu Elf Long Microbus',
                'total_seats' => 10,
                'facility' => 'AC Ducting, Bagasi Luas, Legroom Lega',
                'seat_codes' => ['1A', '1B', '2A', '2B', '3A', '3B', '4A', '4B', '5A', '5B'],
            ],
        ];

        $vehicles = collect($vehiclesData)->map(function ($data) {
            $vehicle = Vehicle::updateOrCreate(
                ['plate_number' => $data['plate_number']],
                [
                    'brand' => $data['brand'],
                    'total_seats' => $data['total_seats'],
                    'facility' => $data['facility'],
                    'status' => 'active',
                ]
            );

            foreach ($data['seat_codes'] as $index => $code) {
                Seat::updateOrCreate(
                    [
                        'vehicle_id' => $vehicle->id,
                        'seat_number' => $code,
                    ],
                    [
                        'seat_position' => 'row-' . (intdiv($index, 2) + 1),
                    ]
                );
            }

            return $vehicle;
        });

        // 4. Data sopir
        $driversData = [
            [
                'name' => 'Mark Hutabarat',
                'phone' => '082233445501',
                'license_number' => 'SIM-B1-10001',
            ],
            [
                'name' => 'Joshua Safira',
                'phone' => '082233445502',
                'license_number' => 'SIM-B1-10002',
            ],
            [
                'name' => 'James Trisna',
                'phone' => '082233445503',
                'license_number' => 'SIM-B1-10003',
            ],
        ];

        $drivers = collect($driversData)->map(function ($data) {
            return Driver::updateOrCreate(
                ['license_number' => $data['license_number']],
                array_merge($data, ['status' => 'active'])
            );
        });

        // 5. Jadwal keberangkatan
        $slots = [
            [
                'hour' => 6,
                'minute' => 0,
                'vehicle_idx' => 0,
                'driver_idx' => 0,
                'route_idx' => 0,
                'price' => 150000,
            ],
            [
                'hour' => 10,
                'minute' => 30,
                'vehicle_idx' => 1,
                'driver_idx' => 1,
                'route_idx' => 1,
                'price' => 175000,
            ],
            [
                'hour' => 15,
                'minute' => 0,
                'vehicle_idx' => 2,
                'driver_idx' => 2,
                'route_idx' => 2,
                'price' => 135000,
            ],
            [
                'hour' => 20,
                'minute' => 0,
                'vehicle_idx' => 0,
                'driver_idx' => 0,
                'route_idx' => 0,
                'price' => 160000,
            ],
        ];

        for ($day = 1; $day <= 4; $day++) {
            foreach ($slots as $slot) {
                $route = $routes[$slot['route_idx']];

                $departure = Carbon::today('Asia/Jakarta')
                    ->addDays($day)
                    ->setTime($slot['hour'], $slot['minute']);

                $arrival = (clone $departure)
                    ->addMinutes($route->estimated_duration_minutes);

                Schedule::updateOrCreate(
                    [
                        'route_id' => $route->id,
                        'departure_time' => $departure,
                    ],
                    [
                        'vehicle_id' => $vehicles[$slot['vehicle_idx']]->id,
                        'driver_id' => $drivers[$slot['driver_idx']]->id,
                        'arrival_time' => $arrival,
                        'price' => $slot['price'],
                        'status' => 'scheduled',
                    ]
                );
            }
        }
    }
}