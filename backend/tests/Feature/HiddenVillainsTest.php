<?php

use App\Functions\Helper;
use App\Models\Rating;
use App\Models\Sponsorship;
use App\Models\User;
use App\Models\Villain;

test('deleting the account hides the villain', function () {
    $user = User::factory()->create();
    $villain = $this->createVillain($user);

    $this->actingAs($user)
        ->withHeader('Referer', config('app.frontend_url').'/')
        ->deleteJson('/api/user', ['password' => 'password'])
        ->assertNoContent();

    $this->assertSoftDeleted($user);
    $this->assertSoftDeleted($villain);
    $this->getJson('/api/villain/'.$villain->slug)->assertNotFound();
    $this->getJson('/api/villains')->assertJsonPath('villains.total', 0);
    $this->getJson('/api/list-by-filters')->assertJsonPath('villains', []);
});

test('restoring the account brings the villain back', function () {
    $user = User::factory()->create();
    $villain = $this->createVillain($user);
    $user->delete();

    $user->restore();

    $this->assertNotSoftDeleted($villain);
});

test('hidden villains cannot receive messages or reviews', function () {
    $villain = $this->createVillain();
    $villain->delete();
    $rating = Rating::create(['value' => 5]);

    $this->postJson('/api/sent-message', [
        'villain_id' => $villain->id,
        'full_name' => 'A Fan',
        'email' => 'fan@example.com',
        'content' => 'A message long enough to be valid.',
    ])->assertUnprocessable()->assertJsonValidationErrors('villain_id');

    $this->postJson('/api/sent-rating', [
        'villain_id' => $villain->id,
        'rating_id' => $rating->id,
        'full_name' => 'A Fan',
    ])->assertUnprocessable()->assertJsonValidationErrors('villain_id');
});

test('a villain with orders can be deleted and the orders are kept', function () {
    $user = User::factory()->create();
    $villain = $this->createVillain($user);
    $sponsorship = Sponsorship::create(['name' => 'Gold', 'price' => 2.99, 'hours' => 24, 'description' => 'Test plan']);
    $villain->addSponsorship($sponsorship, 'txn-1', '2.99');

    $this->actingAs($user)
        ->withHeader('Referer', config('app.frontend_url').'/')
        ->deleteJson('/api/dashboard/villain')
        ->assertNoContent();

    $this->assertSoftDeleted($villain);
    $this->assertDatabaseHas('sponsorship_villain', ['villain_id' => $villain->id, 'transaction_id' => 'txn-1']);
});

test('slugs of hidden villains are not reused', function () {
    $this->createVillain(name: 'Joker', id: null)->forceFill(['slug' => 'joker'])->save();
    Villain::where('slug', 'joker')->first()->delete();
    $this->createVillain(name: 'Jokerman')->forceFill(['slug' => 'jokerman'])->save();

    expect(Helper::generateSlug('Joker', Villain::class))->toBe('joker-1');
    expect(Helper::generateSlug('Jokerman', Villain::class))->toBe('jokerman-1');
    expect(Helper::generateSlug('The Riddler', Villain::class))->toBe('the-riddler');
});
