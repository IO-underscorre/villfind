<?php

use App\Models\User;

/*
 * Signing in and out with Sanctum's session: the CSRF cookie, the login and
 * its limit, the current user, and what only the SPA may call.
 */

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');
});

test('the csrf cookie endpoint sets the xsrf token', function () {
    $this->get('/sanctum/csrf-cookie')
        ->assertNoContent()
        ->assertCookie('XSRF-TOKEN');
});

test('users can log in', function () {
    $user = User::factory()->create();
    $villain = $this->createVillain($user, 'Doctor Test');

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonPath('data.villain.slug', $villain->slug);

    $this->assertAuthenticatedAs($user);
});

test('users cannot log in with a wrong password', function () {
    $user = User::factory()->create();

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    $this->assertGuest();
});

test('login validates its fields as json even without the accept header', function () {
    $this->post('/api/login', ['email' => 'not-an-email'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password']);
});

test('login is rate limited after five failed attempts', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertUnprocessable();
    }

    // Even the right password is refused until the lockout expires
    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
        ->assertUnprocessable()
        ->assertJsonPath('errors.email.0', fn (string $message) => str_contains($message, 'Too many login attempts'));

    $this->assertGuest();
});

test('logged in users cannot log in again', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
        ->assertConflict();
});

test('the current user endpoint returns the user and their villain', function () {
    $user = User::factory()->create();
    $villain = $this->createVillain($user, 'Doctor Test');

    $this->actingAs($user)
        ->getJson('/api/user')
        ->assertOk()
        ->assertExactJson([
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'locale' => 'en',
                'email' => $user->email,
                'email_verified_at' => $user->email_verified_at->toIso8601String(),
                'is_admin' => false,
                'pending_email' => null,
                'villain_hidden' => false,
                'villain' => [
                    'id' => $villain->id,
                    'name' => $villain->name,
                    'slug' => $villain->slug,
                    'image_url' => null,
                ],
            ],
        ]);
});

test('the current user endpoint never exposes sensitive fields', function () {
    $user = User::factory()->create(['remember_token' => 'secret-remember-token']);
    $this->createVillain($user, 'Doctor Test');

    $response = $this->actingAs($user)->getJson('/api/user')->assertOk();

    $response->assertExactJsonStructure([
        'data' => ['id', 'name', 'locale', 'email', 'email_verified_at', 'is_admin', 'pending_email', 'villain_hidden', 'villain' => ['id', 'name', 'slug', 'image_url']],
    ]);
    $response->assertJsonMissingPaths([
        'data.password',
        'data.remember_token',
        'data.deleted_at',
        'data.villain.user_id',
        'data.villain.deleted_at',
    ]);
    $response->assertDontSee($user->password, false);
    $response->assertDontSee('secret-remember-token');
});

test('the current user endpoint works for users without a villain', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson('/api/user')
        ->assertOk()
        ->assertJsonPath('data.villain', null);
});

test('guests get 401 as json from the current user endpoint', function () {
    // No Accept header: the API answers in JSON anyway, never with a redirect
    $this->get('/api/user')
        ->assertUnauthorized()
        ->assertJson(['message' => 'Unauthenticated.']);
});

test('users can log out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->postJson('/api/logout')->assertNoContent();

    $this->assertGuest('web');
});

test('guests cannot log out', function () {
    $this->postJson('/api/logout')->assertUnauthorized();
});

test('the session api refuses clients other than the spa', function () {
    $user = User::factory()->create();

    // An origin that is not a stateful domain gets no session
    $this->withHeader('Referer', 'https://evil.example/')
        ->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
        ->assertForbidden();

    $this->assertGuest();
});

test('the public api stays stateless', function () {
    $this->getJson('/api/universes')
        ->assertOk()
        ->assertCookieMissing(config('session.cookie'))
        ->assertCookieMissing('XSRF-TOKEN');
});
