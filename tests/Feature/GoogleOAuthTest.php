<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleOAuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeGoogleUser(
        string $id = 'google-uid-12345',
        string $email = 'rina.passenger@gmail.com',
        string $name = 'Rina Amelia',
        bool $emailVerified = true
    ): SocialiteUser {
        return (new SocialiteUser)->setRaw([
            'sub' => $id,
            'email' => $email,
            'name' => $name,
            'email_verified' => $emailVerified,
        ])->map([
            'id' => $id,
            'email' => $email,
            'name' => $name,
        ]);
    }

    public function test_google_redirect_redirects_to_google_oauth(): void
    {
        Socialite::fake('google');

        $response = $this->get(route('auth.google'));

        $response->assertRedirect();
    }

    public function test_google_callback_registers_new_passenger_and_regenerates_session(): void
    {
        Socialite::fake('google', $this->makeGoogleUser());

        $oldSessionId = session()->getId();

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect('/jadwal');
        $this->assertAuthenticated();
        $this->assertNotEquals($oldSessionId, session()->getId());

        $user = User::where('email', 'rina.passenger@gmail.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals('google-uid-12345', $user->google_id);
        $this->assertEquals('passenger', $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNull($user->password);
    }

    public function test_google_callback_links_existing_passenger_with_verified_email_without_duplication(): void
    {
        $existing = new User([
            'name' => 'Rina Lama',
            'email' => 'rina.passenger@gmail.com',
            'phone' => '081234567890',
            'password' => Hash::make('password123'),
        ]);
        $existing->forceFill(['role' => 'passenger'])->save();

        Socialite::fake('google', $this->makeGoogleUser(
            id: 'google-uid-999',
            email: 'Rina.Passenger@gmail.com',
            name: 'Rina Amelia',
            emailVerified: true
        ));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect('/jadwal');
        $this->assertAuthenticatedAs($existing);
        $this->assertDatabaseCount('users', 1);

        $existing->refresh();
        $this->assertEquals('google-uid-999', $existing->google_id);
        $this->assertNotNull($existing->email_verified_at);
    }

    public function test_google_callback_rejects_unverified_google_email(): void
    {
        Socialite::fake('google', $this->makeGoogleUser(
            id: 'google-unverified',
            email: 'unverified@gmail.com',
            emailVerified: false
        ));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'unverified@gmail.com']);
    }

    public function test_google_callback_blocks_admin_account_login_and_takeover(): void
    {
        $admin = new User([
            'name' => 'Admin LintasGo',
            'email' => 'admin@lintasgo.id',
            'password' => Hash::make('admin12345'),
        ]);
        $admin->forceFill(['role' => 'admin'])->save();

        Socialite::fake('google', $this->makeGoogleUser(
            id: 'google-attacker-id',
            email: 'admin@lintasgo.id',
            name: 'Attacker',
            emailVerified: true
        ));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertGuest();
        $this->assertNull($admin->fresh()->google_id);
    }

    public function test_google_callback_prevents_takeover_when_different_google_id_is_already_bound(): void
    {
        $passenger = new User([
            'name' => 'Pemilik Sah',
            'email' => 'sah@gmail.com',
            'google_id' => 'google-original-id',
        ]);
        $passenger->forceFill(['role' => 'passenger'])->save();

        Socialite::fake('google', $this->makeGoogleUser(
            id: 'google-different-id',
            email: 'sah@gmail.com',
            emailVerified: true
        ));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertGuest();
        $this->assertEquals('google-original-id', $passenger->fresh()->google_id);
    }

    public function test_google_callback_handles_oauth_cancellation_gracefully(): void
    {
        $response = $this->get(route('auth.google.callback', ['error' => 'access_denied']));

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_google_callback_handles_invalid_state_exception_gracefully(): void
    {
        Socialite::shouldReceive('driver->user')
            ->once()
            ->andThrow(new InvalidStateException('Invalid state'));

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_google_oauth_passenger_can_set_first_password_in_profile_without_current_password(): void
    {
        $googlePassenger = new User([
            'name' => 'Google User',
            'email' => 'google.user@gmail.com',
            'google_id' => 'g-first-pw',
            'password' => null,
        ]);
        $googlePassenger->forceFill(['role' => 'passenger'])->save();

        $response = $this->actingAs($googlePassenger)->put('/profil', [
            'name' => 'Google User Updated',
            'phone' => '081234567899',
            'new_password' => 'newpass12345',
            'new_password_confirmation' => 'newpass12345',
        ]);

        $response->assertRedirect('/profil');
        $googlePassenger->refresh();
        $this->assertEquals('Google User Updated', $googlePassenger->name);
        $this->assertNotNull($googlePassenger->password);
        $this->assertTrue(Hash::check('newpass12345', $googlePassenger->password));
    }
}
