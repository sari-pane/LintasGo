<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\Payment;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AllPagesAndEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    protected User $passenger;
    protected User $otherPassenger;
    protected User $admin;
    protected Route $route;
    protected Vehicle $vehicle;
    protected Driver $driver;
    protected Schedule $schedule;

    /** @var array<int, Seat> */
    protected array $seats = [];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->passenger = new User([
            'name' => 'Penumpang Satu',
            'email' => 'satu@lintasgo.id',
            'phone' => '081234567890',
            'password' => Hash::make('password123'),
        ]);
        $this->passenger->forceFill(['role' => 'passenger'])->save();

        $this->otherPassenger = new User([
            'name' => 'Penumpang Dua',
            'email' => 'dua@lintasgo.id',
            'phone' => '081299998888',
            'password' => Hash::make('password123'),
        ]);
        $this->otherPassenger->forceFill(['role' => 'passenger'])->save();

        $this->admin = new User([
            'name' => 'Admin Operasional',
            'email' => 'admin.ops@lintasgo.id',
            'phone' => '081100001111',
            'password' => Hash::make('admin12345'),
        ]);
        $this->admin->forceFill(['role' => 'admin'])->save();

        $this->route = Route::create([
            'origin' => 'Jember',
            'destination' => 'Surabaya',
            'distance_km' => 195,
            'estimated_duration_minutes' => 270,
            'is_active' => true,
        ]);

        $this->vehicle = Vehicle::create([
            'plate_number' => 'P 9011 LG',
            'brand' => 'Toyota HiAce Premio',
            'total_seats' => 5,
            'facility' => 'AC, Reclining Seat',
            'status' => 'active',
        ]);

        foreach (['1A', '2A', '2B', '3A', '3B'] as $idx => $code) {
            $this->seats[$idx + 1] = Seat::create([
                'vehicle_id' => $this->vehicle->id,
                'seat_number' => $code,
                'seat_position' => 'row-' . (intdiv($idx, 2) + 1),
            ]);
        }

        $this->driver = Driver::create([
            'name' => 'Pak Hendra',
            'phone' => '082211223344',
            'license_number' => 'SIM-B1-112233',
            'status' => 'active',
        ]);

        $dep = Carbon::tomorrow('Asia/Jakarta')->setTime(9, 0);

        $this->schedule = Schedule::create([
            'route_id' => $this->route->id,
            'vehicle_id' => $this->vehicle->id,
            'driver_id' => $this->driver->id,
            'departure_time' => $dep,
            'arrival_time' => (clone $dep)->addMinutes(270),
            'price' => 140000,
            'status' => 'scheduled',
        ]);
    }

    public function test_landing_page_handles_empty_database_cleanly_without_dummy_trips(): void
    {
        Schedule::query()->delete();

        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Belum Ada Jadwal Keberangkatan Aktif');
        $response->assertDontSee('FALLBACK_TRIPS');
    }

    public function test_all_passenger_and_admin_pages_render_without_error(): void
    {
        // Create full transactional records (booking -> payment -> verified -> ticket)
        $this->actingAs($this->passenger)->post('/pemesanan', [
            'schedule_id' => $this->schedule->id,
            'pickup_address' => 'Jl. Kalimantan No. 10, Jember',
            'passengers' => [
                ['seat_id' => $this->seats[1]->id, 'name' => 'Penumpang Satu', 'phone' => '081234567890'],
            ],
        ]);

        $booking = Booking::firstOrFail();

        $proof = UploadedFile::fake()->create('bukti.jpg', 150, 'image/jpeg');
        $this->actingAs($this->passenger)->post("/pemesanan/{$booking->id}/bayar", [
            'payment_method' => 'bank_transfer_manual',
            'amount' => 140000,
            'proof_file' => $proof,
        ]);

        $payment = Payment::firstOrFail();

        $this->actingAs($this->admin)->post("/admin/pembayaran/{$payment->id}/verify", [
            'action' => 'approve',
        ]);

        $ticket = Ticket::firstOrFail();

        // Check all passenger pages
        $passengerUrls = [
            '/',
            '/review-armada',
            '/jadwal',
            '/jadwal/cari?' . http_build_query([
                'origin' => 'Jember',
                'destination' => 'Surabaya',
                'date' => Carbon::tomorrow('Asia/Jakarta')->toDateString(),
            ]),
            "/jadwal/{$this->schedule->id}",
            "/jadwal/{$this->schedule->id}/pesan",
            '/pemesanan',
            "/pemesanan/{$booking->id}",
            "/pemesanan/{$booking->id}/bayar",
            '/tiket',
            "/tiket/{$ticket->id}",
            '/profil',
        ];

        foreach ($passengerUrls as $url) {
            $this->actingAs($this->passenger)->get($url)->assertStatus(200);
        }

        // Check all admin pages
        $adminUrls = [
            '/admin/dashboard',
            '/admin/rute',
            '/admin/rute/create',
            "/admin/rute/{$this->route->id}/edit",
            '/admin/armada',
            '/admin/armada/create',
            "/admin/armada/{$this->vehicle->id}",
            "/admin/armada/{$this->vehicle->id}/edit",
            '/admin/sopir',
            '/admin/sopir/create',
            "/admin/sopir/{$this->driver->id}/edit",
            '/admin/jadwal',
            '/admin/jadwal/create',
            "/admin/jadwal/{$this->schedule->id}",
            "/admin/jadwal/{$this->schedule->id}/edit",
            '/admin/pemesanan',
            "/admin/pemesanan/{$booking->id}",
            '/admin/pembayaran',
            "/admin/pembayaran/{$payment->id}",
            '/admin/checkin',
            '/admin/manifest',
            "/admin/manifest/{$this->schedule->id}",
            '/admin/laporan',
        ];

        foreach ($adminUrls as $url) {
            $this->actingAs($this->admin)->get($url)->assertStatus(200);
        }
    }

    public function test_overdue_pending_booking_auto_expires_on_view_and_releases_seat(): void
    {
        $this->actingAs($this->passenger)->post('/pemesanan', [
            'schedule_id' => $this->schedule->id,
            'pickup_address' => 'Jl. Kalimantan No. 10, Jember',
            'passengers' => [
                ['seat_id' => $this->seats[2]->id, 'name' => 'Penumpang Satu', 'phone' => '081234567890'],
            ],
        ]);

        $booking = Booking::firstOrFail();

        // Simulate passed payment deadline
        $booking->payment_deadline = now()->subMinutes(5);
        $booking->save();

        // Visiting booking history triggers auto-expiry
        $this->actingAs($this->passenger)->get('/pemesanan')->assertStatus(200);

        $this->assertEquals('expired', $booking->fresh()->status);
        $this->assertNull($booking->bookingSeats()->first()->active_seat_key);

        // Other passenger can now book seat 2
        $this->actingAs($this->otherPassenger)->post('/pemesanan', [
            'schedule_id' => $this->schedule->id,
            'pickup_address' => 'Jl. Ahmad Yani No. 15, Jember',
            'passengers' => [
                ['seat_id' => $this->seats[2]->id, 'name' => 'Penumpang Dua', 'phone' => '081299998888'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseCount('bookings', 2);
    }

    public function test_checkin_rejects_completed_or_cancelled_schedule_and_prevents_double_checkin(): void
    {
        $this->actingAs($this->passenger)->post('/pemesanan', [
            'schedule_id' => $this->schedule->id,
            'pickup_address' => 'Jl. Kalimantan No. 10, Jember',
            'passengers' => [
                ['seat_id' => $this->seats[3]->id, 'name' => 'Penumpang Satu', 'phone' => '081234567890'],
            ],
        ]);

        $booking = Booking::firstOrFail();

        $proof = UploadedFile::fake()->create('bukti.jpg', 150, 'image/jpeg');
        $this->actingAs($this->passenger)->post("/pemesanan/{$booking->id}/bayar", [
            'payment_method' => 'qris_manual',
            'amount' => 140000,
            'proof_file' => $proof,
        ]);

        $payment = Payment::firstOrFail();

        $this->actingAs($this->admin)->post("/admin/pembayaran/{$payment->id}/verify", [
            'action' => 'approve',
        ]);

        $ticket = Ticket::firstOrFail();

        // Completed schedule cannot accept check-in
        $this->schedule->update(['status' => 'completed']);

        $this->actingAs($this->admin)->postJson('/admin/checkin', [
            'identifier' => $ticket->qr_code_identifier,
        ])->assertStatus(422);

        // Switch back to boarding -> first check-in via QR succeeds
        $this->schedule->update(['status' => 'boarding']);

        $this->actingAs($this->admin)->postJson('/admin/checkin', [
            'identifier' => $ticket->qr_code_identifier,
        ])->assertStatus(200)->assertJsonPath('success', true);

        // Second check-in via ticket_code fails cleanly
        $this->actingAs($this->admin)->postJson('/admin/checkin', [
            'identifier' => $ticket->ticket_code,
        ])->assertStatus(422);
    }
}
