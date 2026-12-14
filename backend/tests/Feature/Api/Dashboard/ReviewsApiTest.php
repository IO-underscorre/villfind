<?php

use App\Models\Rating;
use App\Models\Review;
use App\Models\Villain;
use Illuminate\Support\Carbon;

/*
 * The reviews in the dashboard: the list and its summary of stars, reading
 * one, and no way to delete them.
 */

/**
 * An anonymous review of the villain with the given stars, posted at the given
 * time or now.
 */
function reviewFor(Villain $villain, int $stars, string $name = 'Jane Client', ?Carbon $postedAt = null): Review
{
    $review = Review::create([
        'villain_id' => $villain->id,
        'rating_id' => Rating::firstOrCreate(['value' => $stars])->id,
        'full_name' => $name,
        'content' => 'Ruined my rival, as promised.',
    ]);

    if ($postedAt) {
        $review->forceFill(['created_at' => $postedAt])->save();
    }

    return $review;
}

test('users see their villains reviews newest first with a summary', function () {
    [, $villain] = $this->signInWithVillain();
    reviewFor($villain, 5, 'Older Client', now()->subDay());
    reviewFor($villain, 4, 'Newer Client');
    reviewFor($villain, 4);
    reviewFor($this->createVillain(name: 'Other Villain'), 1, 'Not Yours');

    $this->getJson('/api/dashboard/reviews')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.2.author', 'Older Client')
        ->assertJsonPath('data.2.anonymous', true)
        ->assertJsonPath('data.2.stars', 5)
        ->assertJsonPath('summary', [
            'count' => 3,
            'average' => 4.33,
            'stars' => ['1' => 0, '2' => 0, '3' => 0, '4' => 2, '5' => 1],
        ])
        ->assertJsonStructure(['data' => [['id', 'author', 'anonymous', 'stars', 'content', 'posted_at', 'edited_at']]]);
});

test('a villain without reviews has an empty summary', function () {
    $this->signInWithVillain();

    $this->getJson('/api/dashboard/reviews')
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('summary', [
            'count' => 0,
            'average' => null,
            'stars' => ['1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' => 0],
        ]);
});

test('the summary counts every review not only the page', function () {
    [, $villain] = $this->signInWithVillain();
    for ($i = 1; $i <= 25; $i++) {
        reviewFor($villain, 3, "Client {$i}");
    }

    $this->getJson('/api/dashboard/reviews?page=2')
        ->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('summary.count', 25);
});

test('users can read one of their reviews', function () {
    [, $villain] = $this->signInWithVillain();
    $review = reviewFor($villain, 2);

    $this->getJson("/api/dashboard/reviews/{$review->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $review->id)
        ->assertJsonPath('data.stars', 2)
        ->assertJsonMissingPath('data.villain_id');
});

test('users cannot read another villains review', function () {
    $this->signInWithVillain();
    $review = reviewFor($this->createVillain(name: 'Other Villain'), 5);

    $this->getJson("/api/dashboard/reviews/{$review->id}")->assertNotFound();
});

test('reviews cannot be deleted', function () {
    [, $villain] = $this->signInWithVillain();
    $review = reviewFor($villain, 1);

    $this->deleteJson("/api/dashboard/reviews/{$review->id}")->assertMethodNotAllowed();
    $this->assertModelExists($review);
});

test('the reviews pages are guarded', function () {
    $this->assertVillainPagesAreGuarded([
        ['GET', '/api/dashboard/reviews'],
        ['GET', '/api/dashboard/reviews/1'],
    ]);
});
