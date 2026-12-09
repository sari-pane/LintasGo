<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\BookingSeat;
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

class BackendIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $passengerA;
    protected User $passengerB;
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

        $this->passengerA = new User([
            'name' => 'Ahmad Penumpang A',
            'email' => 'penumpang.a@example.com',
            'phone' => '081234567890',
            'password' => Hash::make('password123'),
        ]);
        $this->passengerA->forceFill(['role' => 'passenger'])->save();

        $this->passengerB = new User([
            'name' => 'Budi Penumpang B',
            'email' => 'penumpang.b@example.com',
            'phone' => '081298765432',
            'password' => Hash::make('password123'),
        ]);
        $this->passengerB->forceFill(['role' => 'passenger'])->save();

        $this->admin = new User([
            'name' => 'Admin Operasional LintasGo',
            'email' => 'admin@lintasgo.com',
            'phone' => '08111222333',
            'password' => Hash::make('admin12345'),
        ]);
        $this->admin->forceFill(['role' => 'admin'])->save();

        $this->route = Route::create([
            'origin' => 'Surabaya',
            'destination' => 'Malang',
            'distance_km' => 95,
            'estimated_duration_minutes' => 120,
        ]);

        $this->vehicle = Vehicle::create([
            'brand' => 'Toyota HiAce Premio Luxury',
            'plate_number' => 'L 7788 AB',
            'total_seats' => 10,
            'status' => 'active',
        ]);

        for ($i = 1; $i <= 10; $i++) {
            $this->seats[$i] = Seat::create([
                'vehicle_id' => $this->vehicle->id,
                'seat_number' => 'A' . $i,
                'seat_position' => 'row-' . $i,
            ]);
        }

        $this->driver = Driver::create([
            'name' => 'Pak Joko Santoso',
            'license_number' => 'SIM-B1-998877',
            'phone' => '082233445566',
            'status' => 'active',
        ]);

        $dep = Carbon::tomorrow('Asia/Jakarta')->setTime(8, 0);
        $arr = (clone $dep)->addMinutes(120);

        $this->schedule = Schedule::create([
            'route_id' => $this->route->id,
            'vehicle_id' => $this->vehicle->id,
            'driver_id' => $this->driver->id,
            'departure_time' => $dep,
            'arrival_time' => $arr,
            'price' => 125000,
            'status' => 'scheduled',
        ]);
    }

    public function test_passenger_registration_and_login_flow(): void
    {
        $regResponse = $this->post('/register', [
            'name' => 'Citra Lestari',
            'email' => 'citra@example.com',
            'phone' => '081345678901',
            'password' => 'citrasecret123',
            'password_confirmation' => 'citrasecret123',
        ]);

        $regResponse->assertRedirect('/jadwal');
        $this->assertAuthenticated();

        $user = User::where('email', 'citra@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('passenger', $user->role);

        $logoutResponse = $this->post('/logout');
        $logoutResponse->assertRedirect('/');
        $this->assertGuest();

        $loginResponse = $this->post('/login', [
            'email' => 'citra@example.com',
            'password' => 'citrasecret123',
        ]);
        $loginResponse->assertRedirect('/jadwal');
        $this->assertAuthenticatedAs($user);
    }

    public function test_admin_login_rejects_passenger_and_accepts_admin(): void
    {
        $failResponse = $this->post('/admin/login', [
            'email' => $this->passengerA->email,
            'password' => 'password123',
        ]);
        $failResponse->assertSessionHasErrors('email');
        $this->assertGuest();

        $adminResponse = $this->post('/admin/login', [
            'email' => $this->admin->email,
            'password' => 'admin12345',
        ]);
        $adminResponse->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($this->admin);

        $dashResponse = $this->actingAs($this->admin)->getJson('/admin/dashboard');
        $dashResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'metrics',
                'recent_pending_payments',
                'upcoming_schedules',
            ]);
    }

    public function test_schedule_search_validation_and_results(): void
    {
        $invalidResponse = $this->actingAs($this->passengerA)->getJson('/passenger/schedules/search?' . http_build_query([
            'origin' => 'Surabaya',
            'destination' => 'Surabaya',
            'date' => Carbon::tomorrow()->format('Y-m-d'),
        ]));
        $invalidResponse->assertStatus(422);

        $pastResponse = $this->actingAs($this->passengerA)->getJson('/passenger/schedules/search?' . http_build_query([
            'origin' => 'Surabaya',
            'destination' => 'Malang',
            'date' => Carbon::yesterday()->format('Y-m-d'),
        ]));
        $pastResponse->assertStatus(422);

        $validResponse = $this->actingAs($this->passengerA)->getJson('/passenger/schedules/search?' . http_build_query([
            'origin' => 'Surabaya',
            'destination' => 'Malang',
            'date' => Carbon::tomorrow('Asia/Jakarta')->format('Y-m-d'),
        ]));
        $validResponse->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertCount(1, $validResponse->json('data'));

        $seatsResponse = $this->actingAs($this->passengerA)->getJson("/passenger/schedules/{$this->schedule->id}/seats");
        $seatsResponse->assertStatus(200)
            ->assertJsonPath('success', true);
        $this->assertCount(10, $seatsResponse->json('seats'));
        $this->assertTrue($seatsResponse->json('seats.0.is_available'));
    }

    public function test_booking_creation_enforces_max_3_seats_and_server_price_calculation(): void
    {
        $fourSeatsResponse = $this->actingAs($this->passengerA)->postJson('/passenger/bookings', [
            'schedule_id' => $this->schedule->id,
            'pickup_address' => 'Jl. Kalimantan No. 10, Jember',
            'passengers' => [
                ['seat_id' => $this->seats[1]->id, 'name' => 'P1', 'phone' => '0811'],
                ['seat_id' => $this->seats[2]->id, 'name' => 'P2', 'phone' => '0812'],
                ['seat_id' => $this->seats[3]->id, 'name' => 'P3', 'phone' => '0813'],
                ['seat_id' => $this->seats[4]->id, 'name' => 'P4', 'phone' => '0814'],
            ],
            'notes' => 'Pesan 4 kursi',
        ]);

        $fourSeatsResponse->assertStatus(422)
            ->assertJsonValidationErrors('passengers');

        $bookingResponse = $this->actingAs($this->passengerA)->postJson('/passenger/bookings', [
            'schedule_id' => $this->schedule->id,
            'pickup_address' => 'Jl. Kalimantan No. 10, Jember',
            'passengers' => [
                ['seat_id' => $this->seats[1]->id, 'name' => 'Ahmad', 'phone' => '081234567890'],
                ['seat_id' => $this->seats[2]->id, 'name' => 'Rina', 'phone' => '081234567891'],
            ],
            'total_price' => 1000,
            'notes' => 'Dekat jendela',
        ]);

        $bookingResponse->assertStatus(201)
            ->assertJsonPath('success', true);

        $bookingId = $bookingResponse->json('booking.id');
        $booking = Booking::with('bookingSeats')->find($bookingId);

        $this->assertNotNull($booking);
        $this->assertEquals(250000.00, (float) $booking->total_amount);
        $this->assertEquals('pending', $booking->status);
        $this->assertCount(2, $booking->bookingSeats);

        $this->assertEquals("{$this->schedule->id}-{$this->seats[1]->id}", $booking->bookingSeats[0]->active_seat_key);
        $this->assertEquals("{$this->schedule->id}-{$this->seats[2]->id}", $booking->bookingSeats[1]->active_seat_key);
    }

    public function test_anti_double_booking_prevention_on_same_seat(): void
    {
        $this->actingAs($this->passengerA)->postJson('/passenger/bookings', [
            'schedule_id' => $this->schedule->id,
            'pickup_address' => 'Jl. Kalimantan No. 10, Jember',
            'passengers' => [
                ['seat_id' => $this->seats[1]->id, 'name' => 'Ahmad', 'phone' => '081234567890'],
            ],
        ])->assertStatus(201);

        $conflictResponse = $this->actingAs($this->passengerB)->postJson('/passenger/bookings', [
            'schedule_id' => $this->schedule->id,
            'pickup_address' => 'Jl. Kalimantan No. 10, Jember',
            'passengers' => [
                ['seat_id' => $this->seats[1]->id, 'name' => 'Budi', 'phone' => '081298765432'],
            ],
        ]);

        $conflictResponse->assertStatus(422);

        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseCount('booking_seats', 1);
    }

    public function test_data_ownership_protection_passenger_cannot_access_other_passenger_booking(): void
    {
        $bookingResponse = $this->actingAs($this->passengerA)->postJson('/passenger/bookings', [
            'schedule_id' => $this->schedule->id,
            'pickup_address' => 'Jl. Kalimantan No. 10, Jember',
            'passengers' => [
                ['seat_id' => $this->seats[1]->id, 'name' => 'Ahmad', 'phone' => '081234567890'],
            ],
        ]);

        $bookingResponse->assertStatus(201);
        $bookingId = $bookingResponse->json('booking.id');

        $this->actingAs($this->passengerB)->get("/passenger/bookings/{$bookingId}")
            ->assertStatus(403);

        $this->actingAs($this->passengerB)->post("/passenger/bookings/{$bookingId}/cancel")
            ->assertStatus(403);

        $file = UploadedFile::fake()->create('proof.png', 200, 'image/png');
        $this->actingAs($this->passengerB)->post("/passenger/bookings/{$bookingId}/payment", [
            'payment_method' => 'qris_manual',
            'amount' => 125000,
            'proof_file' => $file,
        ])->assertStatus(403);
    }

    public function test_end_to_end_payment_verification_ticket_issuance_and_checkin(): void
    {
        $bookResp = $this->actingAs($this->passengerA)->postJson('/passenger/bookings', [
            'schedule_id' => $this->schedule->id,
            'pickup_address' => 'Jl. Kalimantan No. 10, Jember',
            'passengers' => [
                ['seat_id' => $this->seats[5]->id, 'name' => 'Ahmad Santoso', 'phone' => '081234567890'],
            ],
        ]);

        $bookResp->assertStatus(201);
        $bookingId = $bookResp->json('booking.id');
        $booking = Booking::find($bookingId);

        $this->assertNotNull($booking);

        $file = UploadedFile::fake()->create('struk_qris.jpg', 300, 'image/jpeg');
        $uploadResp = $this->actingAs($this->passengerA)->postJson("/passenger/bookings/{$bookingId}/payment", [
            'payment_method' => 'qris_manual',
            'amount' => 125000,
            'proof_file' => $file,
        ]);
        $uploadResp->assertStatus(200)
            ->assertJsonPath('success', true);

        $paymentId = $uploadResp->json('payment.id');
        $payment = Payment::find($paymentId);
        $this->assertNotNull($payment);
        $this->assertEquals('pending_verification', $payment->status);
        $this->assertEquals('waiting_verification', $booking->fresh()->status);
        $this->assertEquals(1, $payment->attempt_number);

        $this->actingAs($this->passengerA)->get("/admin/payments/{$paymentId}/proof")
            ->assertStatus(403);

        $adminProofResp = $this->actingAs($this->admin)->get("/admin/payments/{$paymentId}/proof");
        $adminProofResp->assertStatus(200);

        $verifyResp = $this->actingAs($this->admin)->postJson("/admin/payments/{$paymentId}/verify", [
            'action' => 'approve',
        ]);
        $verifyResp->assertStatus(200)
            ->assertJsonPath('success', true);

        $payment->refresh();
        $this->assertEquals('verified', $payment->status);
        $this->assertEquals($this->admin->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);

        $booking->refresh();
        $this->assertEquals('confirmed', $booking->status);

        $ticket = Ticket::whereHas('bookingSeat', fn ($q) => $q->where('booking_id', $booking->id))->first();
        $this->assertNotNull($ticket);
        $this->assertEquals('issued', $ticket->status);
        $this->assertStringStartsWith('TIX-', $ticket->ticket_code);
        $this->assertEquals(64, strlen($ticket->qr_code_identifier));

        $checkinResp = $this->actingAs($this->admin)->postJson('/admin/check-in', [
            'identifier' => $ticket->ticket_code,
        ]);
        $checkinResp->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('ticket.status', 'checked_in');

        $ticket->refresh();
        $this->assertEquals('checked_in', $ticket->status);
        $this->assertEquals($this->admin->id, $ticket->checked_in_by);
        $this->assertNotNull($ticket->checked_in_at);

        $secondCheckin = $this->actingAs($this->admin)->postJson('/admin/check-in', [
            'identifier' => $ticket->ticket_code,
        ]);
        $secondCheckin->assertStatus(422);
    }

    public function test_payment_rejection_and_multi_attempt_history(): void
    {
        $bookResp = $this->actingAs($this->passengerA)->postJson('/passenger/bookings', [
            'schedule_id' => $this->schedule->id,
            'pickup_address' => 'Jl. Kalimantan No. 10, Jember',
            'passengers' => [
                ['seat_id' => $this->seats[3]->id, 'name' => 'Ahmad', 'phone' => '081234567890'],
            ],
        ]);

        $bookResp->assertStatus(201);
        $bookingId = $bookResp->json('booking.id');
        $booking = Booking::find($bookingId);

        $this->assertNotNull($booking);

        $file1 = UploadedFile::fake()->create('proof_1.jpg', 200, 'image/jpeg');
        $this->actingAs($this->passengerA)->postJson("/passenger/bookings/{$bookingId}/payment", [
            'payment_method' => 'bank_transfer_manual',
            'amount' => 100000,
            'proof_file' => $file1,
        ])->assertStatus(200);

        $payment1 = Payment::where('booking_id', $bookingId)->where('attempt_number', 1)->first();
        $this->assertNotNull($payment1);

        $this->actingAs($this->admin)->postJson("/admin/payments/{$payment1->id}/verify", [
            'action' => 'reject',
            'rejection_reason' => 'Nominal transfer kurang dari total tagihan (Rp 125.000).',
        ])->assertStatus(200);

        $payment1->refresh();
        $this->assertEquals('rejected', $payment1->status);
        $this->assertEquals('Nominal transfer kurang dari total tagihan (Rp 125.000).', $payment1->rejection_reason);
        $this->assertEquals('pending', $booking->fresh()->status);

        $file2 = UploadedFile::fake()->create('proof_2.jpg', 250, 'image/jpeg');
        $upload2 = $this->actingAs($this->passengerA)->postJson("/passenger/bookings/{$bookingId}/payment", [
            'payment_method' => 'bank_transfer_manual',
            'amount' => 125000,
            'proof_file' => $file2,
        ]);

        $upload2->assertStatus(200)
            ->assertJsonPath('payment.attempt_number', 2);

        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseHas('payments', [
            'booking_id' => $bookingId,
            'attempt_number' => 1,
            'status' => 'rejected',
        ]);
        $this->assertDatabaseHas('payments', [
            'booking_id' => $bookingId,
            'attempt_number' => 2,
            'status' => 'pending_verification',
        ]);
    }

    public function test_cancelled_booking_releases_seats_for_others(): void
    {
        $bookResp = $this->actingAs($this->passengerA)->postJson('/passenger/bookings', [
            'schedule_id' => $this->schedule->id,
            'pickup_address' => 'Jl. Kalimantan No. 10, Jember',
            'passengers' => [
                ['seat_id' => $this->seats[7]->id, 'name' => 'Ahmad', 'phone' => '081234567890'],
            ],
        ]);

        $bookResp->assertStatus(201);
        $bookingId = $bookResp->json('booking.id');
        $booking = Booking::find($bookingId);

        $this->assertNotNull($booking);

        $seatA = BookingSeat::where('booking_id', $bookingId)->first();
        $this->assertNotNull($seatA);
        $this->assertEquals("{$this->schedule->id}-{$this->seats[7]->id}", $seatA->active_seat_key);

        $this->actingAs($this->passengerA)->postJson("/passenger/bookings/{$bookingId}/cancel")
            ->assertStatus(200);

        $booking->refresh();
        $this->assertEquals('cancelled', $booking->status);
        $this->assertNull($seatA->fresh()->active_seat_key);

        $bookRespB = $this->actingAs($this->passengerB)->postJson('/passenger/bookings', [
            'schedule_id' => $this->schedule->id,
            'pickup_address' => 'Jl. Kalimantan No. 10, Jember',
            'passengers' => [
                ['seat_id' => $this->seats[7]->id, 'name' => 'Budi', 'phone' => '081298765432'],
            ],
        ]);

        $bookRespB->assertStatus(201);
    }

    public function test_admin_schedule_conflict_prevention_with_60_minute_buffer(): void
    {
        $conflictDep = Carbon::tomorrow('Asia/Jakarta')->setTime(9, 0);
        $conflictArr = Carbon::tomorrow('Asia/Jakarta')->setTime(11, 0);

        $conflictResp = $this->actingAs($this->admin)->post('/admin/schedules', [
            'route_id' => $this->route->id,
            'vehicle_id' => $this->vehicle->id,
            'driver_id' => $this->driver->id,
            'departure_time' => $conflictDep->toDateTimeString(),
            'arrival_time' => $conflictArr->toDateTimeString(),
            'price' => 150000,
        ]);

        $conflictResp->assertSessionHasErrors('vehicle_id');
        $this->assertDatabaseCount('schedules', 1);
    }
}
