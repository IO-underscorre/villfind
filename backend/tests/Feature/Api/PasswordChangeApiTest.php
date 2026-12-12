<?php

namespace Tests\Feature\Api;

use App\Enums\Frontend;
use App\Models\User;
use App\Notifications\PasswordChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordChangeApiTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'New-Villain#2026';

    protected function setUp(): void
    {
        parent::setUp();

        // Requests come from the SPA, as Sanctum's stateful check expects
        $this->withHeader('Referer', config('app.frontend_url').'/');
        Notification::fake();
    }

    private function change(string $currentPassword = 'password', string $password = self::NEW_PASSWORD, ?string $confirmation = null)
    {
        return $this->putJson('/api/user/password', [
            'current_password' => $currentPassword,
            'password' => $password,
            'password_confirmation' => $confirmation ?? $password,
        ]);
    }

    public function test_users_can_change_their_password(): void
    {
        $user = User::factory()->create(['remember_token' => 'old-remember-token']);

        $this->actingAs($user)->change()->assertNoContent();

        $user->refresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->password));
        $this->assertNotSame('old-remember-token', $user->remember_token);
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_session_that_changes_the_password_stays_logged_in(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->withSession(['password_hash_web' => Auth::guard('web')->hashPasswordForCookie($user->password)])
            ->change()
            ->assertNoContent();

        // The session now holds the new password, so its next requests pass
        $this->assertSame(
            Auth::guard('web')->hashPasswordForCookie($user->fresh()->password),
            session('password_hash_web'),
        );
    }

    public function test_the_owner_is_told_about_the_change(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->change()->assertNoContent();

        Notification::assertSentTo(
            $user,
            PasswordChanged::class,
            fn (PasswordChanged $notification) => $notification->frontend === Frontend::Spa,
        );
    }

    public function test_the_current_password_must_be_right(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->change(currentPassword: 'wrong-password')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        Notification::assertNothingSent();
    }

    public function test_the_new_password_follows_the_policy_and_is_confirmed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->change(password: 'weak')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->actingAs($user)->change(confirmation: 'Something-Else#2026')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_guests_cannot_change_a_password(): void
    {
        $this->change()->assertUnauthorized();
    }

    public function test_guessing_the_current_password_is_rate_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 6) as $attempt) {
            $this->actingAs($user)->change(currentPassword: 'wrong-password')->assertUnprocessable();
        }

        $this->actingAs($user)->change()->assertTooManyRequests();
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }
}
