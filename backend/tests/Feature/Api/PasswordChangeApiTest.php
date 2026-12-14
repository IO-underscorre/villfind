<?php

use App\Models\User;
use App\Notifications\PasswordChanged;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

/*
 * Changing the password from the settings page, and the notice to the
 * owner.
 */

const NEW_PASSWORD = 'New-Villain#2026';

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');
    Notification::fake();
});

/**
 * The request of the settings page that changes the password.
 */
function changePassword(string $currentPassword = 'password', string $password = NEW_PASSWORD, ?string $confirmation = null): TestResponse
{
    return test()->putJson('/api/user/password', [
        'current_password' => $currentPassword,
        'password' => $password,
        'password_confirmation' => $confirmation ?? $password,
    ]);
}

test('users can change their password', function () {
    $user = User::factory()->create(['remember_token' => 'old-remember-token']);
    $this->actingAs($user);

    changePassword()->assertNoContent();

    $user->refresh();
    expect(Hash::check(NEW_PASSWORD, $user->password))->toBeTrue();
    expect($user->remember_token)->not->toBe('old-remember-token');
    $this->assertAuthenticatedAs($user);
});

test('the session that changes the password stays logged in', function () {
    $user = User::factory()->create();
    $this->actingAs($user)
        ->withSession(['password_hash_web' => Auth::guard('web')->hashPasswordForCookie($user->password)]);

    changePassword()->assertNoContent();

    // The session now holds the new password, so its next requests pass
    expect(session('password_hash_web'))->toBe(Auth::guard('web')->hashPasswordForCookie($user->fresh()->password));
});

test('the owner is told about the change', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    changePassword()->assertNoContent();

    Notification::assertSentTo($user, PasswordChanged::class);
});

test('the current password must be right', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    changePassword(currentPassword: 'wrong-password')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('current_password');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
    Notification::assertNothingSent();
});

test('the new password follows the policy and is confirmed', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    changePassword(password: 'weak')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    changePassword(confirmation: 'Something-Else#2026')
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('guests cannot change a password', function () {
    changePassword()->assertUnauthorized();
});

test('guessing the current password is rate limited', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    foreach (range(1, 6) as $attempt) {
        changePassword(currentPassword: 'wrong-password')->assertUnprocessable();
    }

    changePassword()->assertTooManyRequests();
    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});
