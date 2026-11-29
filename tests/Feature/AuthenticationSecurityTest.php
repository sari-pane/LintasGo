<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AuthenticationSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $passenger;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        RateLimiter::clear('passenger-login:passenger@lintasgo.com|127.0.0.1');
        RateLimiter::clear('admin-login:admin@lintasgo.com|127.0.0.1');

        $this->passenger = new User([
            'name' => 'Bambang Sudiro',
            'email' => 'passenger@lintasgo.com',
            'phone' => '081234567890',
            'password' => Hash::make('password123'),
        ]);
        $this->passenger->forceFill(['role' => 'passenger'])->save();

        $this->admin = new User([
            'name' => 'Admin Utama',
            'email' => 'admin@lintasgo.com',
            'phone' => '081987654321',
            'password' => Hash::make('adminsecret123'),
        ]);
        $this->admin->forceFill(['role' => 'admin'])->save();
    }

    public function test_passenger_can_login_with_valid_credentials_and_regenerate_session(): void
    {
        $response = $this->post('/login', [
            'email' => 'passenger@lintasgo.com',
            'password' => 'password123',
        ]);

        $response->assertRedirect('/jadwal');
        $this->assertAuthenticatedAs($this->passenger);
    }

    public function test_passenger_registration_hashes_password_and_saves_passenger_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Dewi Sartika',
            'email' => 'dewi@example.com',
            'phone' => '081211223344',
            'password' => 'dewisecret123',
            'password_confirmation' => 'dewisecret123',
        ]);

        $response->assertRedirect('/jadwal');
        $this->assertAuthenticated();

        $user = User::where('email', 'dewi@example.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('passenger', $user->role);
        $this->assertEquals('Dewi Sartika', $user->name);
        $this->assertEquals('081211223344', $user->phone);
        $this->assertTrue(Hash::check('dewisecret123', $user->password));
    }

    public function test_admin_can_login_via_admin_portal_and_redirects_to_admin_dashboard(): void
    {
        $response = $this->post('/admin/login', [
            'email' => 'admin@lintasgo.com',
            'password' => 'adminsecret123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_admin_portal_rejects_passenger_credentials(): void
    {
        $response = $this->post('/admin/login', [
            'email' => 'passenger@lintasgo.com',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_passenger_login_rejects_invalid_password_with_proper_error(): void
    {
        $response = $this->post('/login', [
            'email' => 'passenger@lintasgo.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_passenger_logout_invalidates_session_and_redirects_to_home(): void
    {
        $this->actingAs($this->passenger);
        $this->assertAuthenticated();

        $response = $this->post('/logout');

        $response->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_admin_logout_invalidates_session_and_redirects_to_home(): void
    {
        $this->actingAs($this->admin);
        $this->assertAuthenticated();

        $response = $this->post('/admin/logout');

        $response->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_guest_accessing_passenger_route_is_redirected_to_passenger_login_without_loop(): void
    {
        $response = $this->get('/jadwal');
        $response->assertRedirect('/login');

        $responseBooking = $this->get('/pemesanan');
        $responseBooking->assertRedirect('/login');
    }

    public function test_guest_accessing_admin_route_is_redirected_to_admin_login_without_loop(): void
    {
        $response = $this->get('/admin/dashboard');
        $response->assertRedirect(route('admin.login'));

        $responseRoutes = $this->get('/admin/rute');
        $responseRoutes->assertRedirect(route('admin.login'));
    }

    public function test_passenger_accessing_admin_route_is_forbidden_with_403(): void
    {
        $this->actingAs($this->passenger);

        $this->get('/admin/dashboard')->assertStatus(403);
        $this->get('/admin/rute')->assertStatus(403);
        $this->get('/admin/payments')->assertStatus(403);
    }

    public function test_login_rate_limiting_locks_out_after_repeated_failed_attempts(): void
    {
        $throttleKey = 'passenger-login:passenger@lintasgo.com|127.0.0.1';
        RateLimiter::clear($throttleKey);

        // 5 failed login attempts
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'passenger@lintasgo.com',
                'password' => 'wrongpassword',
            ]);
        }

        // 6th attempt should be throttled
        $response = $this->post('/login', [
            'email' => 'passenger@lintasgo.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertTrue(RateLimiter::tooManyAttempts($throttleKey, 5));
    }
}
