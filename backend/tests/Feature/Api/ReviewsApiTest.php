<?php

use App\Models\Rating;
use App\Models\Review;
use App\Models\User;
use App\Models\Villain;

/*
 * Reviews from the author's side: one per account and villain, written,
 * changed and deleted by its author, and shown on the villain's page.
 */

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');

    foreach (range(1, 5) as $value) {
        Rating::firstOrCreate(['value' => $value]);
    }
});

/**
 * An anonymous review, as visitors wrote them before reviews needed an account.
 */
function anonymousReview(Villain $villain, string $name = 'Old Visitor'): Review
{
    return Review::create([
        'villain_id' => $villain->id,
        'rating_id' => Rating::where('value', 3)->value('id'),
        'full_name' => $name,
        'content' => 'Written before accounts.',
    ]);
}

test('an account reviews a villain under its own name', function () {
    $client = User::factory()->create(['name' => 'Jane Client']);
    $villain = $this->createVillain();

    $this->actingAs($client)
        ->putJson("/api/villains/{$villain->id}/review", ['stars' => 4, 'content' => 'Ruthless and on time.'])
        ->assertCreated()
        ->assertJsonPath('data.author', 'Jane Client')
        ->assertJsonPath('data.anonymous', false)
        ->assertJsonPath('data.stars', 4)
        ->assertJsonPath('data.content', 'Ruthless and on time.')
        ->assertJsonPath('data.edited_at', null);

    $this->assertDatabaseHas('rating_villain', [
        'villain_id' => $villain->id,
        'user_id' => $client->id,
        'full_name' => null,
    ]);
});

test('an account has one review per villain, which it changes', function () {
    $client = User::factory()->create();
    $villain = $this->createVillain();
    $this->actingAs($client);

    $this->putJson("/api/villains/{$villain->id}/review", ['stars' => 2])->assertCreated();
    $this->travel(1)->minutes();
    $this->putJson("/api/villains/{$villain->id}/review", ['stars' => 5, 'content' => 'Changed my mind.'])
        ->assertOk()
        ->assertJsonPath('data.stars', 5)
        ->assertJsonPath('data.content', 'Changed my mind.');

    expect($client->reviews()->count())->toBe(1);
    $this->getJson("/api/villains/{$villain->id}/review")
        ->assertOk()
        ->assertJsonPath('data.stars', 5)
        ->assertJsonPath('data.edited_at', fn ($editedAt) => $editedAt !== null);
});

test('an account without a review of the villain gets null', function () {
    $this->actingAs(User::factory()->create());

    $this->getJson('/api/villains/'.$this->createVillain()->id.'/review')
        ->assertOk()
        ->assertExactJson(['data' => null]);
});

test('an account deletes its review', function () {
    $client = User::factory()->create();
    $villain = $this->createVillain();
    $this->actingAs($client);
    $this->putJson("/api/villains/{$villain->id}/review", ['stars' => 1])->assertCreated();

    $this->deleteJson("/api/villains/{$villain->id}/review")->assertNoContent();
    $this->deleteJson("/api/villains/{$villain->id}/review")->assertNotFound();

    $this->assertDatabaseCount('rating_villain', 0);
});

test('an account cannot touch another accounts review', function () {
    $villain = $this->createVillain();
    $author = User::factory()->create(['name' => 'The Author']);
    $this->actingAs($author)->putJson("/api/villains/{$villain->id}/review", ['stars' => 5])->assertCreated();
    $anonymous = anonymousReview($villain);

    $this->actingAs(User::factory()->create());
    $this->getJson("/api/villains/{$villain->id}/review")->assertExactJson(['data' => null]);
    $this->deleteJson("/api/villains/{$villain->id}/review")->assertNotFound();

    // Writing makes a review of its own and leaves the others alone
    $this->putJson("/api/villains/{$villain->id}/review", ['stars' => 1])->assertCreated();
    expect($author->reviews()->first()->rating->value)->toBe(5);
    $this->assertModelExists($anonymous);
});

test('nobody reviews their own villain', function () {
    $owner = User::factory()->create();
    $villain = $this->createVillain($owner);

    $this->actingAs($owner)
        ->putJson("/api/villains/{$villain->id}/review", ['stars' => 5])
        ->assertForbidden();

    $this->assertDatabaseCount('rating_villain', 0);
});

test('the review is validated', function () {
    $villain = $this->createVillain();
    $this->actingAs(User::factory()->create());

    $this->putJson("/api/villains/{$villain->id}/review", [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('stars');
    $this->putJson("/api/villains/{$villain->id}/review", ['stars' => 6])
        ->assertJsonValidationErrors('stars');
    $this->putJson("/api/villains/{$villain->id}/review", ['stars' => 3, 'content' => str_repeat('a', 1001)])
        ->assertJsonValidationErrors('content');

    $this->assertDatabaseCount('rating_villain', 0);
});

test('hidden and unknown villains cannot be reviewed', function () {
    $villain = $this->createVillain();
    $villain->delete();
    $this->actingAs(User::factory()->create());

    $this->putJson("/api/villains/{$villain->id}/review", ['stars' => 5])->assertNotFound();
    $this->putJson('/api/villains/999999/review', ['stars' => 5])->assertNotFound();
});

test('only verified accounts review', function () {
    $villain = $this->createVillain();

    $this->putJson("/api/villains/{$villain->id}/review", ['stars' => 5])->assertUnauthorized();

    $this->actingAs(User::factory()->unverified()->create())
        ->putJson("/api/villains/{$villain->id}/review", ['stars' => 5])
        ->assertForbidden();
});

test('the villain page shows reviews with their authors names', function () {
    $villain = $this->createVillain();
    anonymousReview($villain, 'Old Visitor');
    $this->travel(1)->minutes();
    $client = User::factory()->create(['name' => 'Jane Client', 'email' => 'jane@example.com']);
    $this->actingAs($client)->putJson("/api/villains/{$villain->id}/review", ['stars' => 4])->assertCreated();

    // The page shows the account's current name
    $client->update(['name' => 'Jane Renamed']);

    $this->getJson("/api/villain/{$villain->slug}")
        ->assertOk()
        ->assertJsonCount(2, 'reviews')
        ->assertJsonPath('reviews.0.author', 'Jane Renamed')
        ->assertJsonPath('reviews.0.anonymous', false)
        ->assertJsonPath('reviews.0.stars', 4)
        ->assertJsonPath('reviews.1.author', 'Old Visitor')
        ->assertJsonPath('reviews.1.anonymous', true)
        ->assertJsonMissingPath('reviews.0.user_id')
        ->assertDontSee('jane@example.com');
});

test('a deleted accounts reviews stay without its name', function () {
    $villain = $this->createVillain();
    $client = User::factory()->create(['name' => 'Gone Client']);
    $this->actingAs($client)->putJson("/api/villains/{$villain->id}/review", ['stars' => 2])->assertCreated();

    $client->delete();

    $this->getJson("/api/villain/{$villain->slug}")
        ->assertJsonCount(1, 'reviews')
        ->assertJsonPath('reviews.0.author', null)
        ->assertJsonPath('reviews.0.anonymous', false)
        ->assertDontSee('Gone Client');

    $client->forceDelete();

    $this->getJson("/api/villain/{$villain->slug}")
        ->assertJsonPath('reviews.0.author', null)
        ->assertJsonPath('reviews.0.anonymous', false);
});
