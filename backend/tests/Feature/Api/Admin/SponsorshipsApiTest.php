<?php

use App\Models\Sponsorship;
use App\Models\User;

/*
 * The admin area's sponsorships: every order, and the summary of all of
 * them.
 */

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');
});

test('administrators follow every sponsorship order with a summary', function () {
    $gold = Sponsorship::create(['name' => 'Gold', 'price' => 5.99, 'hours' => 72, 'description' => 'Three days']);
    $joker = $this->createVillain(name: 'Joker');
    $bane = $this->createVillain(name: 'Bane');
    $joker->addSponsorship($gold, 'txn-old', '4.99');
    $this->travel(5)->days();
    $bane->addSponsorship($gold, 'txn-new', '5.99');
    $joker->delete();

    $this->actingAs(User::factory()->admin()->create())
        ->getJson('/api/admin/sponsorships')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.villain.name', 'Bane')
        ->assertJsonPath('data.0.plan', 'Gold')
        ->assertJsonPath('data.0.price', '5.99')
        ->assertJsonPath('data.0.transaction_id', 'txn-new')
        ->assertJsonPath('data.0.active', true)
        ->assertJsonPath('data.1.villain.hidden', true)
        ->assertJsonPath('data.1.price', '4.99')
        ->assertJsonPath('data.1.active', false)
        ->assertJsonPath('summary', ['orders' => 2, 'revenue' => '10.98', 'active' => 1]);
});

test('only verified administrators follow sponsorships', function () {
    $this->getJson('/api/admin/sponsorships')->assertUnauthorized();
    $this->actingAs(User::factory()->create())->getJson('/api/admin/sponsorships')->assertForbidden();
    $this->actingAs(User::factory()->admin()->unverified()->create())->getJson('/api/admin/sponsorships')->assertForbidden();
});
