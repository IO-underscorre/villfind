<?php

use App\Models\Rating;
use App\Models\Review;
use App\Models\User;
use App\Models\Villain;

/*
 * The admin area's reviews: the list of every review, its search, and
 * removing one.
 */

beforeEach(function () {
    // Requests come from the SPA, as Sanctum's stateful check expects
    $this->withHeader('Referer', config('app.frontend_url').'/');
});

/**
 * A review of the villain: by the author's account, or anonymous, as written
 * before reviews needed one, when there is no author.
 */
function adminReview(Villain $villain, ?User $author, string $content, int $stars = 3): Review
{
    $review = new Review([
        'villain_id' => $villain->id,
        'rating_id' => Rating::firstOrCreate(['value' => $stars])->id,
        'full_name' => $author ? null : 'Old Visitor',
        'content' => $content,
    ]);
    $review->user_id = $author?->id;
    $review->save();

    return $review;
}

test('administrators list every review newest first with its villain', function () {
    $joker = $this->createVillain(name: 'Joker');
    $hidden = $this->createVillain(name: 'Hidden One');
    adminReview($joker, null, 'Old and anonymous.');
    $this->travel(1)->minutes();
    adminReview($hidden, User::factory()->create(['name' => 'Jane Client']), 'Spam spam spam.', 1);
    $hidden->delete();

    $this->actingAs(User::factory()->admin()->create())
        ->getJson('/api/admin/reviews')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.author', 'Jane Client')
        ->assertJsonPath('data.0.stars', 1)
        ->assertJsonPath('data.0.villain.name', 'Hidden One')
        ->assertJsonPath('data.0.villain.hidden', true)
        ->assertJsonPath('data.1.anonymous', true)
        ->assertJsonPath('data.1.villain.slug', $joker->slug);
});

test('the review list is searchable', function () {
    $joker = $this->createVillain(name: 'Joker');
    adminReview($joker, null, 'Buy cheap watches here');
    adminReview($this->createVillain(name: 'Bane'), User::factory()->create(['name' => 'Selina']), 'Strong.');
    $this->actingAs(User::factory()->admin()->create());

    $contents = fn (string $search) => collect($this->getJson('/api/admin/reviews?search='.urlencode($search))->json('data'))->pluck('content')->all();

    expect($contents('watches'))->toBe(['Buy cheap watches here']);
    expect($contents('bane'))->toBe(['Strong.']);
    expect($contents('selina'))->toBe(['Strong.']);
    expect($contents('old visitor'))->toBe(['Buy cheap watches here']);
});

test('administrators remove a review', function () {
    $review = adminReview($this->createVillain(), User::factory()->create(), 'Rude words.');

    $this->actingAs(User::factory()->admin()->create())
        ->deleteJson("/api/admin/reviews/{$review->id}")
        ->assertNoContent();

    $this->assertModelMissing($review);
    $this->deleteJson("/api/admin/reviews/{$review->id}")->assertNotFound();
});

test('only verified administrators moderate reviews', function () {
    $review = adminReview($this->createVillain(), null, 'Fine.');

    $this->getJson('/api/admin/reviews')->assertUnauthorized();

    foreach ([User::factory()->create(), User::factory()->admin()->unverified()->create()] as $user) {
        $this->actingAs($user);
        $this->getJson('/api/admin/reviews')->assertForbidden();
        $this->deleteJson("/api/admin/reviews/{$review->id}")->assertForbidden();
    }

    $this->assertModelExists($review);
});
