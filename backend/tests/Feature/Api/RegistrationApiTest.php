<?php

use App\Models\User;

beforeEach(function () {
    $this->withHeader('Referer', config('app.frontend_url').'/');
});

test('new users can register with their villain', function () {
    $form = registrationForm();

    $this->postJson('/api/register', $form)
        ->assertCreated()
        ->assertJsonPath('data.email', 'test@example.com')
        ->assertJsonPath('data.villain.name', 'Test Villain')
        ->assertJsonPath('data.villain.slug', 'test-villain')
        ->assertJsonMissingPath('data.password');

    $user = User::where('email', 'test@example.com')->firstOrFail();
    $this->assertAuthenticatedAs($user);
    expect($user->villain->skills->pluck('id')->all())->toEqualCanonicalizing($form['skills']);
});

test('registration validates every field', function () {
    $this->postJson('/api/register', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'universe_id', 'skills', 'password']);

    $this->assertGuest();
});

test('registration requires a strong confirmed password', function () {
    $this->postJson('/api/register', registrationForm(['password' => 'password', 'password_confirmation' => 'password']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    $this->postJson('/api/register', registrationForm(['password_confirmation' => 'Different#2026']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    $this->assertDatabaseCount('users', 0);
});

test('an email can be registered only once', function () {
    User::factory()->create(['email' => 'test@example.com']);

    $this->postJson('/api/register', registrationForm())
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('unknown universes and skills are refused', function () {
    $this->postJson('/api/register', registrationForm(['universe_id' => 999, 'skills' => [999]]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['universe_id', 'skills.0']);

    $this->assertDatabaseCount('villains', 0);
});

test('fields outside the form are ignored', function () {
    $this->postJson('/api/register', registrationForm(['email_verified_at' => '2020-01-01', 'user_id' => 999]))
        ->assertCreated();

    $user = User::where('email', 'test@example.com')->firstOrFail();
    expect($user->villain->user_id)->toBe($user->id);
});

test('logged in users cannot register', function () {
    $this->actingAs(User::factory()->create())
        ->postJson('/api/register', registrationForm())
        ->assertConflict();
});

test('registration is rate limited', function () {
    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/register', [])->assertUnprocessable();
    }

    $this->postJson('/api/register', registrationForm())->assertTooManyRequests();

    $this->assertDatabaseCount('users', 0);
});
