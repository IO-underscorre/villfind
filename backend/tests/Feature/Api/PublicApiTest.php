<?php

use App\Mail\UserContacted;
use App\Models\Rating;
use App\Models\Sponsorship;
use Illuminate\Support\Facades\Mail;

/*
 * The public API of the showcase: the contact form, the profile pages, and
 * what they never expose.
 */

test('a message is mailed to the owner of the villain', function () {
    Mail::fake();
    [$user, $villain, $otherUser] = $this->createMismatchedVillains();

    $this->postJson('/api/sent-message', contactMessage($villain->id))->assertCreated();

    Mail::assertQueued(UserContacted::class, fn (UserContacted $mail) => $mail->hasTo($user->email));
    Mail::assertNotQueued(UserContacted::class, fn (UserContacted $mail) => $mail->hasTo($otherUser->email));
});

test('the lists answer their data alone, an empty list when nothing matches', function () {
    $this->getJson('/api/list-by-filters?universe_id=999')->assertOk()->assertExactJson(['villains' => []]);
    $this->getJson('/api/active-sponsorship')->assertOk()->assertExactJson(['villains' => []]);
    $this->getJson('/api/skills')->assertOk()->assertExactJson(['skills' => []]);
});

test('a villain profile shows the public email and never the login email', function () {
    [$user, $villain] = $this->createMismatchedVillains();
    $villain->update(['contact_email' => 'lair@example.com']);

    $this->getJson('/api/villain/'.$villain->slug)
        ->assertOk()
        ->assertJsonPath('villain.contact_email', 'lair@example.com')
        ->assertJsonMissingPath('villain.user')
        ->assertJsonMissingPath('villain.user_id')
        ->assertDontSee($user->email);
});

test('an unknown villain is not found', function () {
    $this->getJson('/api/villain/nobody')
        ->assertNotFound()
        ->assertJsonPath('message', 'Villain not found.');

    $this->assertDatabaseCount('views', 0);
});

test('villain lists do not expose purchase prices', function () {
    [, $villain] = $this->createMismatchedVillains();
    $sponsorship = Sponsorship::create(['name' => 'Gold', 'price' => 2.99, 'hours' => 24, 'description' => 'Test plan']);
    $villain->addSponsorship($sponsorship, 'txn-1', '2.99');

    foreach (['/api/villains', '/api/list-by-filters'] as $url) {
        $this->getJson($url)->assertOk()->assertDontSee('purchase_price')->assertDontSee('txn-1');
    }
});

test('the contact form is rate limited', function () {
    Mail::fake();
    [, $villain] = $this->createMismatchedVillains();

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/sent-message', contactMessage($villain->id))->assertCreated();
    }

    $this->postJson('/api/sent-message', contactMessage($villain->id))->assertTooManyRequests();
});

test('visitors cannot review without an account', function () {
    [, $villain] = $this->createMismatchedVillains();
    $rating = Rating::create(['value' => 5]);

    $this->postJson('/api/sent-rating', ['villain_id' => $villain->id, 'rating_id' => $rating->id, 'full_name' => 'Fan'])
        ->assertNotFound();

    $this->assertDatabaseCount('rating_villain', 0);
});
