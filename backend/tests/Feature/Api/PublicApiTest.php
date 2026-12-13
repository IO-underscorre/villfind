<?php

namespace Tests\Feature\Api;

use App\Mail\UserContacted;
use App\Models\Rating;
use App\Models\Sponsorship;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\CreatesVillains;
use Tests\TestCase;

class PublicApiTest extends TestCase
{
    use CreatesVillains;
    use RefreshDatabase;

    public function test_a_message_is_mailed_to_the_owner_of_the_villain(): void
    {
        Mail::fake();
        [$user, $villain, $otherUser] = $this->createMismatchedVillains();

        $this->postJson('/api/sent-message', $this->message($villain->id))->assertCreated();

        Mail::assertQueued(UserContacted::class, fn (UserContacted $mail) => $mail->hasTo($user->email));
        Mail::assertNotQueued(UserContacted::class, fn (UserContacted $mail) => $mail->hasTo($otherUser->email));
    }

    public function test_a_villain_profile_shows_the_public_email_and_never_the_login_email(): void
    {
        [$user, $villain] = $this->createMismatchedVillains();
        $villain->update(['contact_email' => 'lair@example.com']);

        $this->getJson('/api/villain/'.$villain->slug)
            ->assertOk()
            ->assertJsonPath('villain.contact_email', 'lair@example.com')
            ->assertJsonMissingPath('villain.user')
            ->assertJsonMissingPath('villain.user_id')
            ->assertDontSee($user->email);
    }

    public function test_an_unknown_villain_is_not_found(): void
    {
        $this->getJson('/api/villain/nobody')
            ->assertNotFound()
            ->assertJsonPath('message', 'Villain not found.');

        $this->assertDatabaseCount('views', 0);
    }

    public function test_villain_lists_do_not_expose_purchase_prices(): void
    {
        [, $villain] = $this->createMismatchedVillains();
        $sponsorship = Sponsorship::create(['name' => 'Gold', 'price' => 2.99, 'hours' => 24, 'description' => 'Test plan']);
        $villain->addSponsorship($sponsorship, 'txn-1');

        foreach (['/api/villains', '/api/list-by-filters'] as $url) {
            $this->getJson($url)->assertOk()->assertDontSee('purchase_price')->assertDontSee('txn-1');
        }
    }

    public function test_public_forms_are_rate_limited(): void
    {
        [, $villain] = $this->createMismatchedVillains();
        $rating = Rating::create(['value' => 5]);
        $review = ['villain_id' => $villain->id, 'rating_id' => $rating->id, 'full_name' => 'Fan'];

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/sent-rating', $review)->assertCreated();
        }

        $this->postJson('/api/sent-rating', $review)->assertTooManyRequests();
    }

    private function message(int $villainId): array
    {
        return [
            'villain_id' => $villainId,
            'full_name' => 'A Fan',
            'email' => 'fan@example.com',
            'content' => 'A message long enough to be valid.',
        ];
    }
}
