<?php

namespace Tests\Feature\Api;

use App\Actions\SendPasswordResetLink;
use App\Enums\Frontend;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Referer', config('app.frontend_url').'/');
    }

    private function tokenSentTo(User $user): string
    {
        $token = null;
        Notification::assertSentTo($user, ResetPasswordLink::class, function (ResetPasswordLink $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        return $token;
    }

    public function test_a_reset_link_to_the_spa_is_emailed(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->postJson('/api/forgot-password', ['email' => $user->email])
            ->assertOk()
            ->assertJson(['message' => SendPasswordResetLink::MESSAGE]);

        Notification::assertSentTo($user, ResetPasswordLink::class, function (ResetPasswordLink $notification) use ($user) {
            $link = $notification->toMail($user)->actionUrl;

            return $notification->frontend === Frontend::Spa
                && $link === config('app.frontend_url').'/account/reset-password/'.$notification->token.'?email='.urlencode($user->email);
        });
    }

    public function test_unknown_addresses_get_the_same_answer(): void
    {
        Notification::fake();

        $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'])
            ->assertOk()
            ->assertJson(['message' => SendPasswordResetLink::MESSAGE]);

        Notification::assertNothingSent();
    }

    public function test_the_blade_form_does_not_reveal_unknown_addresses_either(): void
    {
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', SendPasswordResetLink::MESSAGE);
    }

    public function test_the_link_request_validates_the_address(): void
    {
        $this->postJson('/api/forgot-password', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_the_password_can_be_reset_with_the_token_of_the_email(): void
    {
        Notification::fake();
        Event::fake([PasswordReset::class]);
        $user = User::factory()->create(['remember_token' => 'old-remember-token']);

        $this->postJson('/api/forgot-password', ['email' => $user->email]);

        $this->postJson('/api/reset-password', [
            'token' => $this->tokenSentTo($user),
            'email' => $user->email,
            'password' => 'New-Villain#2026',
            'password_confirmation' => 'New-Villain#2026',
        ])->assertOk();

        $user->refresh();
        $this->assertTrue(Hash::check('New-Villain#2026', $user->password));
        $this->assertNotSame('old-remember-token', $user->remember_token);
        Event::assertDispatched(PasswordReset::class);
        $this->assertGuest();
    }

    public function test_a_wrong_token_is_refused(): void
    {
        $user = User::factory()->create();

        $this->postJson('/api/reset-password', [
            'token' => 'wrong-token',
            'email' => $user->email,
            'password' => 'New-Villain#2026',
            'password_confirmation' => 'New-Villain#2026',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_an_unknown_address_gets_the_same_error_as_a_wrong_token(): void
    {
        $response = $this->postJson('/api/reset-password', [
            'token' => 'wrong-token',
            'email' => 'nobody@example.com',
            'password' => 'New-Villain#2026',
            'password_confirmation' => 'New-Villain#2026',
        ]);

        $response->assertUnprocessable()->assertJsonPath('errors.email.0', __('passwords.token'));
    }

    public function test_the_new_password_follows_the_password_policy(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->postJson('/api/forgot-password', ['email' => $user->email]);

        $this->postJson('/api/reset-password', [
            'token' => $this->tokenSentTo($user),
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_reset_link_requests_are_rate_limited(): void
    {
        Notification::fake();

        foreach (range(1, 6) as $attempt) {
            $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'])->assertOk();
        }

        $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'])->assertTooManyRequests();
    }

    public function test_logged_in_users_cannot_ask_for_a_reset_link(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/api/forgot-password', ['email' => $user->email])->assertConflict();
    }
}
