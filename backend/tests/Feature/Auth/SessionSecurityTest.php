<?php

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/*
 * What protects a session: a password change signs out the other sessions,
 * and login lockouts are logged.
 */

/**
 * What a session stores to remember the password it logged in with.
 */
function sessionHashOf(User $user): string
{
    return Auth::guard('web')->hashPasswordForCookie($user->getAuthPassword());
}

/**
 * A session that logged in before the password changed on another device
 * (a reset or a change): it still holds the hash of the old password.
 */
function staleSession(User $user): array
{
    $oldHash = sessionHashOf($user);
    $user->forceFill(['password' => Hash::make('Changed#2026')])->save();

    return ['password_hash_web' => $oldHash];
}

test('a session with the current password stays open', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withHeader('Referer', config('app.frontend_url').'/')
        ->withSession(['password_hash_web' => sessionHashOf($user)])
        ->getJson('/api/user')
        ->assertOk();
});

test('a session ends when the password changes elsewhere', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->withHeader('Referer', config('app.frontend_url').'/')
        ->withSession(staleSession($user))
        ->getJson('/api/user')
        ->assertUnauthorized();

    $this->assertGuest();
});

test('login lockouts are logged', function () {
    Log::spy();
    $user = User::factory()->create();

    foreach (range(1, 6) as $attempt) {
        $this->withHeader('Referer', config('app.frontend_url').'/')
            ->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong-password']);
    }

    Log::shouldHaveReceived('warning')
        ->withArgs(fn (string $message, array $context) => str_contains($message, 'locked out')
            && $context['email'] === $user->email
            && $context['ip'] === '127.0.0.1')
        ->once();
});
