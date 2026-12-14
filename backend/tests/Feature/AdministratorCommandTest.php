<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;

/*
 * The villfind:admin command, which grants and revokes the administrator
 * role, and the flag the SPA reads to show the admin area.
 */

test('the command makes an account an administrator', function () {
    $user = User::factory()->create(['email' => 'boss@example.com']);

    $this->artisan('villfind:admin', ['email' => 'boss@example.com'])
        ->expectsOutput('boss@example.com is now an administrator.')
        ->assertSuccessful();

    expect($user->fresh()->is_admin)->toBeTrue();
    expect(Gate::forUser($user->fresh())->allows('admin'))->toBeTrue();
});

test('the command takes the role away with --revoke', function () {
    $user = User::factory()->admin()->create(['email' => 'boss@example.com']);

    $this->artisan('villfind:admin', ['email' => 'boss@example.com', '--revoke' => true])
        ->expectsOutput('boss@example.com is no longer an administrator.')
        ->assertSuccessful();

    expect($user->fresh()->is_admin)->toBeFalse();
});

test('the command fails for an unknown address', function () {
    $this->artisan('villfind:admin', ['email' => 'nobody@example.com'])
        ->expectsOutput('No account has this email address.')
        ->assertFailed();
});

test('the command warns about an unconfirmed address', function () {
    User::factory()->unverified()->create(['email' => 'new@example.com']);

    $this->artisan('villfind:admin', ['email' => 'new@example.com'])
        ->expectsOutput('The address is not confirmed yet: the admin area opens once it is.')
        ->assertSuccessful();
});

test('accounts are not administrators unless made so', function () {
    $user = User::factory()->create();

    expect($user->fresh()->is_admin)->toBeFalse();
    expect(Gate::forUser($user)->allows('admin'))->toBeFalse();

    // The role is never taken from a request
    $user->update(['is_admin' => true]);
    expect($user->fresh()->is_admin)->toBeFalse();
});

test('the spa knows whether the user is an administrator', function () {
    $this->withHeader('Referer', config('app.frontend_url').'/');

    $this->actingAs(User::factory()->create())->getJson('/api/user')->assertJsonPath('data.is_admin', false);
    $this->actingAs(User::factory()->admin()->create())->getJson('/api/user')->assertJsonPath('data.is_admin', true);
});
