<?php

use App\Models\User;
use App\Models\Villain;
use Illuminate\Support\Facades\Auth;

/*
 * Deleting one's own account from the settings page: the password it needs,
 * the rate limit, and the account that cannot sign in afterwards.
 */

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');
});

test('users can delete their account', function () {
    $user = User::factory()->create();
    $villain = $this->createVillain($user, 'Doctor Test');

    $this->actingAs($user)
        ->deleteJson('/api/user', ['password' => 'password'])
        ->assertNoContent();

    $this->assertGuest('web');
    $this->assertSoftDeleted($user);

    // The villain leaves the showcase with its account
    $this->assertSoftDeleted($villain);
    $this->getJson("/api/villain/{$villain->slug}")->assertNotFound();
});

test('a deleted account cannot log in', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->deleteJson('/api/user', ['password' => 'password'])
        ->assertNoContent();

    expect(Auth::guard('web')->validate(['email' => $user->email, 'password' => 'password']))->toBeFalse();
});

test('the password must be right', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->deleteJson('/api/user', ['password' => 'wrong-password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    $this->assertNotSoftDeleted($user);
    $this->assertAuthenticatedAs($user);
});

test('guests cannot delete an account', function () {
    $user = User::factory()->create();

    $this->deleteJson('/api/user', ['password' => 'password'])->assertUnauthorized();

    $this->assertNotSoftDeleted($user);
});

test('guessing the password is rate limited', function () {
    $user = User::factory()->create();

    foreach (range(1, 6) as $attempt) {
        $this->actingAs($user)
            ->deleteJson('/api/user', ['password' => 'wrong-password'])
            ->assertUnprocessable();
    }

    $this->actingAs($user)
        ->deleteJson('/api/user', ['password' => 'password'])
        ->assertTooManyRequests();
    $this->assertNotSoftDeleted($user);
});
