<?php

use App\Models\User;

/*
 * Registering a client account, or an account with its villain: validation,
 * the password policy, and the rate limit.
 */

beforeEach(function () {
    $this->withHeader('Referer', config('app.frontend_url').'/');
});

test('new users can register as clients, without a villain', function () {
    $this->postJson('/api/register', clientRegistrationForm())
        ->assertCreated()
        ->assertJsonPath('data.name', 'Jane Client')
        ->assertJsonPath('data.email', 'client@example.com')
        ->assertJsonPath('data.villain', null)
        ->assertJsonMissingPath('data.password');

    $this->assertAuthenticatedAs(User::where('email', 'client@example.com')->firstOrFail());
    $this->assertDatabaseCount('villains', 0);
});

test('client registration validates every field', function () {
    $this->postJson('/api/register', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'password']);

    $this->postJson('/api/register', clientRegistrationForm(['name' => str_repeat('a', 101)]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    $this->assertGuest();
});

test('a client registration with villain fields creates no villain', function () {
    $this->postJson('/api/register', registrationForm())->assertCreated();

    $this->assertDatabaseCount('villains', 0);
});

test('new users can register with their villain', function () {
    $form = registrationForm();

    $this->postJson('/api/register/villain', $form)
        ->assertCreated()
        ->assertJsonPath('data.name', 'Test Villain')
        ->assertJsonPath('data.email', 'test@example.com')
        ->assertJsonPath('data.villain.name', 'Test Villain')
        ->assertJsonPath('data.villain.slug', 'test-villain')
        ->assertJsonMissingPath('data.password');

    $user = User::where('email', 'test@example.com')->firstOrFail();
    $this->assertAuthenticatedAs($user);
    expect($user->villain->skills->pluck('id')->all())->toEqualCanonicalizing($form['skills']);
});

test('registration validates every field', function () {
    $this->postJson('/api/register/villain', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'universe_id', 'skills', 'password']);

    $this->assertGuest();
});

test('registration requires a strong confirmed password', function () {
    $this->postJson('/api/register/villain', registrationForm(['password' => 'password', 'password_confirmation' => 'password']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    $this->postJson('/api/register/villain', registrationForm(['password_confirmation' => 'Different#2026']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    $this->assertDatabaseCount('users', 0);
});

test('an email can be registered only once', function () {
    User::factory()->create(['email' => 'test@example.com']);

    $this->postJson('/api/register/villain', registrationForm())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('unknown universes and skills are refused', function () {
    $this->postJson('/api/register/villain', registrationForm(['universe_id' => 999, 'skills' => [999]]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['universe_id', 'skills.0']);

    $this->assertDatabaseCount('villains', 0);
});

test('fields outside the form are ignored', function () {
    $this->postJson('/api/register/villain', registrationForm(['email_verified_at' => '2020-01-01', 'user_id' => 999]))
        ->assertCreated();

    $user = User::where('email', 'test@example.com')->firstOrFail();
    expect($user->villain->user_id)->toBe($user->id);
});

test('logged in users cannot register', function () {
    $this->actingAs(User::factory()->create());

    $this->postJson('/api/register', clientRegistrationForm())->assertConflict();
    $this->postJson('/api/register/villain', registrationForm())->assertConflict();
});

test('registration is rate limited, for both kinds of account', function () {
    foreach (range(1, 3) as $attempt) {
        $this->postJson('/api/register', [])->assertUnprocessable();
    }
    foreach (range(1, 2) as $attempt) {
        $this->postJson('/api/register/villain', [])->assertUnprocessable();
    }

    $this->postJson('/api/register', clientRegistrationForm())->assertTooManyRequests();
    $this->postJson('/api/register/villain', registrationForm())->assertTooManyRequests();

    $this->assertDatabaseCount('users', 0);
});

/**
 * The client registration form, filled in.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function clientRegistrationForm(array $overrides = []): array
{
    return array_merge([
        'name' => 'Jane Client',
        'email' => 'client@example.com',
        'password' => 'Villain#2026',
        'password_confirmation' => 'Villain#2026',
    ], $overrides);
}
