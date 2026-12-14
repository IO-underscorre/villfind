<?php

use App\Models\User;
use App\Models\Villain;

/*
 * The admin area's villains: the list and its filters, hiding a villain
 * from the showcase and bringing it back, and what its owner can do
 * meanwhile.
 */

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');
});

test('administrators list every villain with its owner', function () {
    $owner = User::factory()->create(['name' => 'Owner One', 'email' => 'owner@example.com']);
    $this->createVillain($owner, 'Bane');
    $this->createVillain(name: 'Alpha')->delete();

    $this->actingAs(User::factory()->admin()->create())
        ->getJson('/api/admin/villains')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Alpha')
        ->assertJsonPath('data.0.hidden_by_admin', false)
        ->assertJsonPath('data.0.hidden_at', fn ($hiddenAt) => $hiddenAt !== null)
        ->assertJsonPath('data.1.name', 'Bane')
        ->assertJsonPath('data.1.hidden_at', null)
        ->assertJsonPath('data.1.owner', ['name' => 'Owner One', 'email' => 'owner@example.com', 'deleted' => false]);
});

test('the villain list is filtered by status and search', function () {
    $this->createVillain(User::factory()->create(['email' => 'gotham@example.com']), 'Bane');
    $this->createVillain(name: 'Joker');
    $this->createVillain(name: 'Riddler')->delete();
    $this->actingAs(User::factory()->admin()->create());

    $names = fn (string $query) => collect($this->getJson("/api/admin/villains?{$query}")->assertOk()->json('data'))->pluck('name')->all();

    expect($names('status=visible'))->toBe(['Bane', 'Joker']);
    expect($names('status=hidden'))->toBe(['Riddler']);
    expect($names('search=jok'))->toBe(['Joker']);
    expect($names('search=gotham'))->toBe(['Bane']);
    expect($names('search=gotham&status=hidden'))->toBe([]);

    $this->getJson('/api/admin/villains?status=lost')->assertUnprocessable();
});

test('administrators hide a villain from the showcase and bring it back', function () {
    $villain = $this->createVillain(name: 'Joker');
    $this->actingAs(User::factory()->admin()->create());

    $this->postJson("/api/admin/villains/{$villain->id}/hide")
        ->assertOk()
        ->assertJsonPath('data.hidden_by_admin', true);

    $this->assertSoftDeleted($villain);
    $this->getJson("/api/villain/{$villain->slug}")->assertNotFound();

    $this->postJson("/api/admin/villains/{$villain->id}/restore")
        ->assertOk()
        ->assertJsonPath('data.hidden_at', null)
        ->assertJsonPath('data.hidden_by_admin', false);

    $this->assertNotSoftDeleted($villain);
    $this->getJson("/api/villain/{$villain->slug}")->assertOk()->assertJsonMissingPath('villain.hidden_by_admin_at');
});

test('a hidden villain cannot be hidden again', function () {
    $villain = $this->createVillain();
    $villain->delete();

    $this->actingAs(User::factory()->admin()->create())
        ->postJson("/api/admin/villains/{$villain->id}/hide")
        ->assertNotFound();
});

test('administrators do not bring back what owners deleted', function () {
    $deletedByOwner = $this->createVillain(name: 'Deleted');
    $deletedByOwner->delete();
    $owner = User::factory()->create();
    $ofDeletedAccount = $this->createVillain($owner, 'Of Deleted Account');
    $this->actingAs(User::factory()->admin()->create());
    $this->postJson("/api/admin/villains/{$ofDeletedAccount->id}/hide")->assertOk();
    $owner->delete();

    $this->postJson("/api/admin/villains/{$deletedByOwner->id}/restore")
        ->assertConflict()
        ->assertJsonPath('message', 'Its owner deleted this villain.');
    $this->postJson("/api/admin/villains/{$ofDeletedAccount->id}/restore")
        ->assertConflict()
        ->assertJsonPath('message', 'Its owner deleted their account.');
    $this->postJson('/api/admin/villains/'.$this->createVillain()->id.'/restore')->assertNotFound();

    $this->assertSoftDeleted($deletedByOwner);
    $this->assertSoftDeleted($ofDeletedAccount);
});

test('the owner of a hidden villain can neither run it nor create another', function () {
    $owner = User::factory()->create();
    $villain = $this->createVillain($owner);
    $villain->forceFill(['hidden_by_admin_at' => now()])->save();
    $villain->delete();
    $this->actingAs($owner);

    $this->getJson('/api/user')
        ->assertJsonPath('data.villain', null)
        ->assertJsonPath('data.villain_hidden', true);
    $this->getJson('/api/dashboard/messages')
        ->assertForbidden()
        ->assertJsonPath('reason', 'villain-hidden');
    $form = registrationForm(['name' => 'Second Try']);
    $this->postJson('/api/dashboard/villain', ['name' => $form['name'], 'universe_id' => $form['universe_id'], 'skills' => $form['skills']])
        ->assertForbidden()
        ->assertJsonPath('reason', 'villain-hidden');

    expect(Villain::withTrashed()->where('user_id', $owner->id)->count())->toBe(1);
});

test('a villain its owner deleted can be created again', function () {
    $owner = User::factory()->create();
    $this->createVillain($owner)->delete();

    $this->actingAs($owner)->getJson('/api/user')->assertJsonPath('data.villain_hidden', false);
    $this->getJson('/api/dashboard/messages')->assertNotFound()->assertJsonPath('reason', 'no-villain');
});

test('only verified administrators moderate villains', function () {
    $villain = $this->createVillain();
    $requests = [
        ['GET', '/api/admin/villains'],
        ['POST', "/api/admin/villains/{$villain->id}/hide"],
        ['POST', "/api/admin/villains/{$villain->id}/restore"],
    ];

    foreach ($requests as [$method, $uri]) {
        $this->json($method, $uri)->assertUnauthorized();
    }

    foreach ([User::factory()->create(), User::factory()->admin()->unverified()->create()] as $user) {
        $this->actingAs($user);
        foreach ($requests as [$method, $uri]) {
            $this->json($method, $uri)->assertForbidden();
        }
    }

    $this->assertNotSoftDeleted($villain);
});
