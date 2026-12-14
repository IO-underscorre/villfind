<?php

use App\Models\User;
use Illuminate\Support\Facades\Log;

/*
 * The admin area's accounts: the list, its search, and granting and revoking
 * the administrator role, never one's own.
 */

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');
});

test('administrators list the accounts, administrators first', function () {
    $admin = User::factory()->admin()->create(['name' => 'Zed Admin']);
    $owner = User::factory()->create(['name' => 'Alice', 'email' => 'alice@example.com']);
    $this->createVillain($owner, 'Joker');
    User::factory()->unverified()->create(['name' => 'Bob']);
    User::factory()->create(['name' => 'Gone'])->delete();

    $this->actingAs($admin)
        ->getJson('/api/admin/accounts')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.name', 'Zed Admin')
        ->assertJsonPath('data.0.is_admin', true)
        ->assertJsonPath('data.1.name', 'Alice')
        ->assertJsonPath('data.1.email', 'alice@example.com')
        ->assertJsonPath('data.1.villain.name', 'Joker')
        ->assertJsonPath('data.2.verified', false)
        ->assertJsonMissingPath('data.0.password');
});

test('the account list is searchable and can show only administrators', function () {
    $admin = User::factory()->admin()->create(['name' => 'Boss']);
    User::factory()->create(['name' => 'Alice', 'email' => 'alice@lair.test']);
    User::factory()->create(['name' => 'Bob', 'email' => 'bob@example.com']);
    $this->actingAs($admin);

    $names = fn (string $query) => collect($this->getJson("/api/admin/accounts?{$query}")->json('data'))->pluck('name')->all();

    expect($names('search=lair'))->toBe(['Alice']);
    expect($names('search=bob'))->toBe(['Bob']);
    expect($names('admins=1'))->toBe(['Boss']);
});

test('administrators grant and revoke the role', function () {
    Log::spy();
    $admin = User::factory()->admin()->create();
    $account = User::factory()->create();
    $this->actingAs($admin);

    $this->putJson("/api/admin/accounts/{$account->id}/role", ['admin' => true])
        ->assertOk()
        ->assertJsonPath('data.is_admin', true);
    expect($account->fresh()->is_admin)->toBeTrue();

    $this->putJson("/api/admin/accounts/{$account->id}/role", ['admin' => false])
        ->assertOk()
        ->assertJsonPath('data.is_admin', false);
    expect($account->fresh()->is_admin)->toBeFalse();

    Log::shouldHaveReceived('notice')->with('Administrator role granted', ['account' => $account->id, 'by' => $admin->id]);
});

test('administrators do not change their own role', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->putJson("/api/admin/accounts/{$admin->id}/role", ['admin' => false])
        ->assertConflict();

    expect($admin->fresh()->is_admin)->toBeTrue();
});

test('the role change is validated and deleted accounts are left alone', function () {
    $deleted = User::factory()->create();
    $deleted->delete();
    $this->actingAs(User::factory()->admin()->create());

    $this->putJson('/api/admin/accounts/'.User::factory()->create()->id.'/role', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('admin');
    $this->putJson("/api/admin/accounts/{$deleted->id}/role", ['admin' => true])->assertNotFound();
});

test('only verified administrators manage the role', function () {
    $account = User::factory()->create();

    $this->putJson("/api/admin/accounts/{$account->id}/role", ['admin' => true])->assertUnauthorized();

    $this->actingAs(User::factory()->create());
    $this->getJson('/api/admin/accounts')->assertForbidden();
    $this->putJson("/api/admin/accounts/{$account->id}/role", ['admin' => true])->assertForbidden();

    expect($account->fresh()->is_admin)->toBeFalse();
});
