<?php

use App\Models\User;

/*
 * Changing the name an account shows on its reviews and conversations.
 */

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');
});

test('users change the name they show to others', function () {
    $user = User::factory()->create(['name' => 'Old Name']);

    $this->actingAs($user)
        ->putJson('/api/user/name', ['name' => 'New Name'])
        ->assertOk()
        ->assertJsonPath('data.name', 'New Name');

    expect($user->fresh()->name)->toBe('New Name');
});

test('the name is validated', function () {
    $user = User::factory()->create(['name' => 'Old Name']);
    $this->actingAs($user);

    $this->putJson('/api/user/name', ['name' => ''])->assertUnprocessable()->assertJsonValidationErrors('name');
    $this->putJson('/api/user/name', ['name' => str_repeat('a', 101)])->assertUnprocessable()->assertJsonValidationErrors('name');

    expect($user->fresh()->name)->toBe('Old Name');
});

test('only a logged in user changes a name', function () {
    $this->putJson('/api/user/name', ['name' => 'New Name'])->assertUnauthorized();
});
