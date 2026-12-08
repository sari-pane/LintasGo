<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Driver;
use App\Models\Payment;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\Seat;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Laravel\Socialite\Facades\Socialite;
use Tests\TestCase;

class PaymentStorageValidationAndRateLimitingTest extends TestCase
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

        $this->passenger = new User([
            'name' => 'Penumpang Satu',
            'email' => 'revisi.satu@lintasgo.id',
            'phone' => '081234567890',
            'password' => Hash::make('password123'),
        ]);
        $this->passenger->forceFill(['role' => 'passenger'])->save();

        $this->otherPassenger = new User([
            'name' => 'Penumpang Dua',
            'email' => 'revisi.dua@lintasgo.id',
            'phone' => '081299998888',
            'password' => Hash::make('password123'),
        ]);
        $this->otherPassenger->forceFill(['role' => 'passenger'])->save();

        $this->admin = new User([
            'name' => 'Admin Revisi',
            'email' => 'revisi.admin@lintasgo.id',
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
            'plate_number' => 'P 8811 LG',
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
            'license_number' => 'SIM-A-99011',
            'status' => 'active',
        ]);

        $this->schedule = Schedule::create([
            'route_id' => $this->route->id,
            'vehicle_id' => $this->vehicle->id,
            'driver_id' => $this->driver->id,
            'departure_time' => now()->addHours(12),
            'arrival_time' => now()->addHours(16),
            'price' => 150000,
            'status' => 'scheduled',
        ]);
    }

    public function test_payment_proof_falls_back_to_local_disk_when_s3_is_not_configured(): void
    {
        Storage::fake('local');
        config(['filesystems.payment_proof_disk' => null]);

        /** @var PaymentService $paymentService */
        $paymentService = app(PaymentService::class);
        $this->assertSame('local', $paymentService->resolveProofDiskName());

        /** @var BookingService $bookingService */
        $bookingService = app(BookingService::class);
        $booking = $bookingService->createBooking($this->passenger, $this->schedule, [
            ['seat_id' => $this->seats[1]->id, 'name' => 'Penumpang Satu', 'phone' => '081234567890'],
        ]);

        $proof = UploadedFile::fake()->create('bukti.jpg', 120, 'image/jpeg');
        $payment = $paymentService->submitPaymentProof($booking, 'qris_manual', $proof, 150000);

        $this->assertStringStartsWith('payments/' . $booking->booking_code . '/', $payment->proof_path);
        Storage::disk('local')->assertExists($payment->proof_path);
    }

    public function test_payment_proof_uses_object_storage_disk_when_configured_and_streams_privately(): void
    {
        Storage::fake('local');
        Storage::fake('s3');
        config(['filesystems.payment_proof_disk' => 's3']);

        /** @var PaymentService $paymentService */
        $paymentService = app(PaymentService::class);
        $this->assertSame('s3', $paymentService->resolveProofDiskName());

        /** @var BookingService $bookingService */
        $bookingService = app(BookingService::class);
        $booking = $bookingService->createBooking($this->passenger, $this->schedule, [
            ['seat_id' => $this->seats[1]->id, 'name' => 'Penumpang Satu', 'phone' => '081234567890'],
        ]);

        $proof = UploadedFile::fake()->create('bukti-s3.png', 200, 'image/png');
        $this->actingAs($this->passenger)
            ->post(route('pemesanan.bayar.store', $booking), [
                'payment_method' => 'bank_transfer_manual',
                'amount' => 150000,
                'proof_file' => $proof,
            ])
            ->assertRedirect();

        $payment = Payment::where('booking_id', $booking->id)->firstOrFail();
        Storage::disk('s3')->assertExists($payment->proof_path);
        Storage::disk('local')->assertMissing($payment->proof_path);

        // Admin can view private proof
        $this->actingAs($this->admin)
            ->get(route('admin.payments.proof', $payment))
            ->assertOk();

        // Owner passenger can view own private proof
        $this->actingAs($this->passenger)
            ->get(route('pemesanan.bayar.bukti', $payment))
            ->assertOk();

        // Other passenger is forbidden (403)
        $this->actingAs($this->otherPassenger)
            ->get(route('pemesanan.bayar.bukti', $payment))
            ->assertForbidden();

        // Guest is redirected to respective login pages
        auth()->logout();
        $this->get(route('admin.payments.proof', $payment))
            ->assertRedirect('/admin/login');
        $this->get(route('pemesanan.bayar.bukti', $payment))
            ->assertRedirect('/login');
    }

    public function test_admin_and_owner_can_still_access_legacy_local_proof_when_object_storage_is_active(): void
    {
        Storage::fake('local');
        Storage::fake('s3');

        /** @var BookingService $bookingService */
        $bookingService = app(BookingService::class);
        $booking = $bookingService->createBooking($this->passenger, $this->schedule, [
            ['seat_id' => $this->seats[1]->id, 'name' => 'Penumpang Satu', 'phone' => '081234567890'],
        ]);

        // Simulate legacy proof stored on local disk
        config(['filesystems.payment_proof_disk' => 'local']);
        $legacyProof = UploadedFile::fake()->create('legacy.jpg', 100, 'image/jpeg');
        $payment = app(PaymentService::class)->submitPaymentProof($booking, 'qris_manual', $legacyProof, 150000);
        Storage::disk('local')->assertExists($payment->proof_path);

        // Switch primary disk to object storage (s3)
        config(['filesystems.payment_proof_disk' => 's3']);

        $this->actingAs($this->admin)
            ->get(route('admin.payments.proof', $payment))
            ->assertOk();

        $this->actingAs($this->passenger)
            ->get(route('pemesanan.bayar.bukti', $payment))
            ->assertOk();
    }

    public function test_booking_and_payment_validations_return_clear_indonesian_errors(): void
    {
        // Booking validation: short name, invalid phone, oversized notes, >3 seats
        $bookingResponse = $this->actingAs($this->passenger)
            ->post(route('pemesanan.store'), [
                'schedule_id' => $this->schedule->id,
                'passengers' => [
                    ['seat_id' => $this->seats[1]->id, 'name' => 'A', 'phone' => 'abc-invalid'],
                    ['seat_id' => $this->seats[2]->id, 'name' => 'Budi', 'phone' => '081234567891'],
                    ['seat_id' => $this->seats[3]->id, 'name' => 'Citra', 'phone' => '081234567892'],
                    ['seat_id' => $this->seats[4]->id, 'name' => 'Dedi', 'phone' => '081234567893'],
                ],
                'notes' => str_repeat('Catatan panjang ', 40),
            ]);

        $bookingResponse->assertSessionHasErrors([
            'passengers',
            'passengers.0.name',
            'passengers.0.phone',
            'notes',
        ]);

        $errors = session('errors');
        $this->assertStringContainsString('maksimal 3 kursi', $errors->first('passengers'));
        $this->assertStringContainsString('minimal 2 karakter', $errors->first('passengers.0.name'));
        $this->assertStringContainsString('Format nomor telepon', $errors->first('passengers.0.phone'));
        $this->assertStringContainsString('maksimal 500 karakter', $errors->first('notes'));

        // Payment upload validation: wrong file type & invalid amount
        /** @var BookingService $bookingService */
        $bookingService = app(BookingService::class);
        $booking = $bookingService->createBooking($this->passenger, $this->schedule, [
            ['seat_id' => $this->seats[5]->id, 'name' => 'Penumpang Satu', 'phone' => '081234567890'],
        ]);

        $invalidFile = UploadedFile::fake()->create('catatan.txt', 100, 'text/plain');
        $paymentResponse = $this->actingAs($this->passenger)
            ->post(route('pemesanan.bayar.store', $booking), [
                'payment_method' => 'qris_manual',
                'amount' => 0,
                'proof_file' => $invalidFile,
            ]);

        $paymentResponse->assertSessionHasErrors(['amount', 'proof_file']);
        $paymentErrors = session('errors');
        $this->assertStringContainsString('Nominal pembayaran', $paymentErrors->first('amount'));
        $this->assertStringContainsString('JPG, JPEG, PNG, atau PDF', $paymentErrors->first('proof_file'));
    }

    public function test_admin_and_profile_validations_return_clear_indonesian_errors(): void
    {
        // RouteController validation
        $this->actingAs($this->admin)
            ->post(route('admin.rute.store'), [
                'origin' => 'Jember',
                'destination' => 'Jember',
                'distance_km' => 0,
                'estimated_duration_minutes' => 5,
            ])
            ->assertSessionHasErrors(['destination', 'distance_km', 'estimated_duration_minutes']);

        // DriverController validation
        $this->actingAs($this->admin)
            ->post(route('admin.sopir.store'), [
                'name' => 'A',
                'phone' => 'not-a-phone',
                'license_number' => '12',
                'status' => 'active',
            ])
            ->assertSessionHasErrors(['name', 'phone', 'license_number']);

        // ProfileController validation
        $this->actingAs($this->passenger)
            ->put(route('profil.update'), [
                'name' => 'X',
                'phone' => 'invalid!!',
            ])
            ->assertSessionHasErrors(['name', 'phone']);
    }

    public function test_rate_limiting_protects_booking_payment_admin_verify_checkin_and_oauth(): void
    {
        Storage::fake('local');

        // 1. Booking submit rate limit (10/min)
        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($this->passenger)
                ->postJson(route('pemesanan.store'), [])
                ->assertStatus(422);
        }
        $this->actingAs($this->passenger)
            ->postJson(route('pemesanan.store'), [])
            ->assertStatus(429);

        // 2. Payment upload rate limit (10/min)
        $booking = app(BookingService::class)->createBooking($this->passenger, $this->schedule, [
            ['seat_id' => $this->seats[1]->id, 'name' => 'Penumpang Satu', 'phone' => '081234567890'],
        ]);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($this->passenger)
                ->postJson(route('pemesanan.bayar.store', $booking), [])
                ->assertStatus(422);
        }
        $this->actingAs($this->passenger)
            ->postJson(route('pemesanan.bayar.store', $booking), [])
            ->assertStatus(429);

        // 3. Admin payment verification rate limit (30/min)
        $payment = app(PaymentService::class)->submitPaymentProof(
            $booking,
            'qris_manual',
            UploadedFile::fake()->create('bukti.jpg', 100, 'image/jpeg'),
            150000
        );

        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($this->admin)
                ->postJson(route('admin.payments.verify', $payment), [])
                ->assertStatus(422);
        }
        $this->actingAs($this->admin)
            ->postJson(route('admin.payments.verify', $payment), [])
            ->assertStatus(429);

        // 4. Admin check-in rate limit (60/min)
        for ($i = 0; $i < 60; $i++) {
            $this->actingAs($this->admin)
                ->postJson(route('admin.checkin.process'), [])
                ->assertStatus(422);
        }
        $this->actingAs($this->admin)
            ->postJson(route('admin.checkin.process'), [])
            ->assertStatus(429);

        // 5. OAuth rate limit (10/min)
        auth()->logout();
        Socialite::fake('google');
        for ($i = 0; $i < 10; $i++) {
            $this->get(route('auth.google'))->assertRedirect();
        }
        $this->get(route('auth.google'))->assertStatus(429);
    }
}
