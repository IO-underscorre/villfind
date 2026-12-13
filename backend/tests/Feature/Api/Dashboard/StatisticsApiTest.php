<?php

namespace Tests\Feature\Api\Dashboard;

use App\Models\Message;
use App\Models\Rating;
use App\Models\Review;
use App\Models\View;
use App\Models\Villain;

class StatisticsApiTest extends DashboardTestCase
{
    private function viewOf(Villain $villain, string $at): void
    {
        $view = new View;
        $view->villain_id = $villain->id;
        $view->visitor_ip = '203.0.113.7';
        $view->created_at = $at;
        $view->save();
    }

    private function reviewOf(Villain $villain, string $at): void
    {
        Review::create([
            'villain_id' => $villain->id,
            'rating_id' => Rating::firstOrCreate(['value' => 5])->id,
            'full_name' => 'Jane Client',
        ])->forceFill(['created_at' => $at])->save();
    }

    private function messageTo(Villain $villain, string $at): void
    {
        Message::create([
            'villain_id' => $villain->id,
            'full_name' => 'Jane Client',
            'email' => 'client@example.com',
            'content' => 'Hello.',
        ])->forceFill(['created_at' => $at])->save();
    }

    public function test_users_see_twelve_months_of_their_villains_activity(): void
    {
        $this->travelTo('2026-12-13 10:00:00');
        [, $villain] = $this->signInWithVillain();

        $this->viewOf($villain, '2026-12-01 00:00:00');
        $this->viewOf($villain, '2026-12-12 23:59:59');
        $this->viewOf($villain, '2026-01-01 00:00:00');
        $this->viewOf($villain, '2025-12-31 23:59:59'); // thirteen months ago: left out
        $this->reviewOf($villain, '2026-06-15 12:00:00');
        $this->messageTo($villain, '2026-11-30 18:00:00');
        $this->messageTo($villain, '2026-11-02 09:00:00');

        $other = $this->createVillain(name: 'Other Villain');
        $this->viewOf($other, '2026-12-05 00:00:00');
        $this->messageTo($other, '2026-12-05 00:00:00');

        $zeros = array_fill(0, 12, 0);

        $this->getJson('/api/dashboard/statistics')
            ->assertOk()
            ->assertExactJson(['data' => [
                'months' => [
                    '2026-01', '2026-02', '2026-03', '2026-04', '2026-05', '2026-06',
                    '2026-07', '2026-08', '2026-09', '2026-10', '2026-11', '2026-12',
                ],
                'views' => array_replace($zeros, [0 => 1, 11 => 2]),
                'reviews' => array_replace($zeros, [5 => 1]),
                'messages' => array_replace($zeros, [10 => 2]),
            ]]);
    }

    public function test_the_months_do_not_skip_after_a_long_month(): void
    {
        // Subtracting months from the 31st would land on March 3 and skip February
        $this->travelTo('2026-03-31 10:00:00');
        $this->signInWithVillain();

        $this->getJson('/api/dashboard/statistics')
            ->assertOk()
            ->assertJsonPath('data.months.0', '2025-04')
            ->assertJsonPath('data.months.10', '2026-02')
            ->assertJsonPath('data.months.11', '2026-03');
    }

    public function test_the_statistics_page_is_guarded(): void
    {
        $this->assertVillainPagesAreGuarded([['GET', '/api/dashboard/statistics']]);
    }
}
