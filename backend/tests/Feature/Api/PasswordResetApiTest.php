<?php

use App\Actions\SendPasswordResetLink;
use App\Models\User;
use App\Notifications\ResetPasswordLink;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

/*
 * Resetting a forgotten password: the link by email, which never tells
 * whether an address has an account, and the new password.
 */

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');
});

/**
 * The token of the reset link emailed to the account.
 */
function tokenSentTo(User $user): string
{
    $token = null;
    Notification::assertSentTo($user, ResetPasswordLink::class, function (ResetPasswordLink $notification) use (&$token) {
        $token = $notification->token;

        return true;
    });

    return $token;
}

test('a reset link to the spa is emailed', function () {
    Notification::fake();
    $user = User::factory()->create();

    $this->postJson('/api/forgot-password', ['email' => $user->email])
        ->assertOk()
        ->assertJson(['message' => SendPasswordResetLink::MESSAGE]);

    Notification::assertSentTo($user, ResetPasswordLink::class, function (ResetPasswordLink $notification) use ($user) {
        $link = $notification->toMail($user)->actionUrl;

        return $link === config('app.frontend_url').'/account/reset-password/'.$notification->token.'?email='.urlencode($user->email);
    });
});

test('unknown addresses get the same answer', function () {
    Notification::fake();

    $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'])
        ->assertOk()
        ->assertJson(['message' => SendPasswordResetLink::MESSAGE]);

    Notification::assertNothingSent();
});

test('the link request validates the address', function () {
    $this->postJson('/api/forgot-password', ['email' => 'not-an-email'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('the password can be reset with the token of the email', function () {
    Notification::fake();
    Event::fake([PasswordReset::class]);
    $user = User::factory()->create(['remember_token' => 'old-remember-token']);

    $this->postJson('/api/forgot-password', ['email' => $user->email]);

    $this->postJson('/api/reset-password', [
        'token' => tokenSentTo($user),
        'email' => $user->email,
        'password' => 'New-Villain#2026',
        'password_confirmation' => 'New-Villain#2026',
    ])->assertOk();

    $user->refresh();
    expect(Hash::check('New-Villain#2026', $user->password))->toBeTrue();
    expect($user->remember_token)->not->toBe('old-remember-token');
    Event::assertDispatched(PasswordReset::class);
    $this->assertGuest();
});

test('a wrong token is refused', function () {
    $user = User::factory()->create();

    $this->postJson('/api/reset-password', [
        'token' => 'wrong-token',
        'email' => $user->email,
        'password' => 'New-Villain#2026',
        'password_confirmation' => 'New-Villain#2026',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('an unknown address gets the same error as a wrong token', function () {
    $response = $this->postJson('/api/reset-password', [
        'token' => 'wrong-token',
        'email' => 'nobody@example.com',
        'password' => 'New-Villain#2026',
        'password_confirmation' => 'New-Villain#2026',
    ]);

    $response->assertUnprocessable()->assertJsonPath('errors.email.0', __('passwords.token'));
});

test('the new password follows the password policy', function () {
    Notification::fake();
    $user = User::factory()->create();
    $this->postJson('/api/forgot-password', ['email' => $user->email]);

    $this->postJson('/api/reset-password', [
        'token' => tokenSentTo($user),
        'email' => $user->email,
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertUnprocessable()->assertJsonValidationErrors('password');
});

test('reset link requests are rate limited', function () {
    Notification::fake();

    foreach (range(1, 6) as $attempt) {
        $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'])->assertOk();
    }

    $this->postJson('/api/forgot-password', ['email' => 'nobody@example.com'])->assertTooManyRequests();
});

test('logged in users cannot ask for a reset link', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/api/forgot-password', ['email' => $user->email])->assertConflict();
});
