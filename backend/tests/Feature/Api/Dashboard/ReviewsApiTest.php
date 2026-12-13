<?php

namespace Tests\Feature\Api\Dashboard;

use App\Models\Rating;
use App\Models\Review;
use App\Models\Villain;
use Illuminate\Support\Carbon;

class ReviewsApiTest extends DashboardTestCase
{
    private function reviewFor(Villain $villain, int $stars, string $name = 'Jane Client', ?Carbon $postedAt = null): Review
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

    public function test_users_see_their_villains_reviews_newest_first_with_a_summary(): void
    {
        [, $villain] = $this->signInWithVillain();
        $this->reviewFor($villain, 5, 'Older Client', now()->subDay());
        $this->reviewFor($villain, 4, 'Newer Client');
        $this->reviewFor($villain, 4);
        $this->reviewFor($this->createVillain(name: 'Other Villain'), 1, 'Not Yours');

        $this->getJson('/api/dashboard/reviews')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.2.full_name', 'Older Client')
            ->assertJsonPath('data.2.stars', 5)
            ->assertJsonPath('summary', [
                'count' => 3,
                'average' => 4.33,
                'stars' => ['1' => 0, '2' => 0, '3' => 0, '4' => 2, '5' => 1],
            ])
            ->assertJsonStructure(['data' => [['id', 'full_name', 'stars', 'content', 'posted_at']]]);
    }

    public function test_a_villain_without_reviews_has_an_empty_summary(): void
    {
        $this->signInWithVillain();

        $this->getJson('/api/dashboard/reviews')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('summary', [
                'count' => 0,
                'average' => null,
                'stars' => ['1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' => 0],
            ]);
    }

    public function test_the_summary_counts_every_review_not_only_the_page(): void
    {
        [, $villain] = $this->signInWithVillain();
        for ($i = 1; $i <= 25; $i++) {
            $this->reviewFor($villain, 3, "Client {$i}");
        }

        $this->getJson('/api/dashboard/reviews?page=2')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('summary.count', 25);
    }

    public function test_users_can_read_one_of_their_reviews(): void
    {
        [, $villain] = $this->signInWithVillain();
        $review = $this->reviewFor($villain, 2);

        $this->getJson("/api/dashboard/reviews/{$review->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $review->id)
            ->assertJsonPath('data.stars', 2)
            ->assertJsonMissingPath('data.villain_id');
    }

    public function test_users_cannot_read_another_villains_review(): void
    {
        $this->signInWithVillain();
        $review = $this->reviewFor($this->createVillain(name: 'Other Villain'), 5);

        $this->getJson("/api/dashboard/reviews/{$review->id}")->assertNotFound();
    }

    public function test_reviews_cannot_be_deleted(): void
    {
        [, $villain] = $this->signInWithVillain();
        $review = $this->reviewFor($villain, 1);

        $this->deleteJson("/api/dashboard/reviews/{$review->id}")->assertMethodNotAllowed();
        $this->assertModelExists($review);
    }

    public function test_the_reviews_pages_are_guarded(): void
    {
        $this->assertVillainPagesAreGuarded([
            ['GET', '/api/dashboard/reviews'],
            ['GET', '/api/dashboard/reviews/1'],
        ]);
    }
}
