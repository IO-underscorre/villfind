<?php

namespace Tests\Feature;

use App\Functions\Helper;
use App\Models\Rating;
use App\Models\Sponsorship;
use App\Models\User;
use App\Models\Villain;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesVillains;
use Tests\TestCase;

class HiddenVillainsTest extends TestCase
{
    use CreatesVillains;
    use RefreshDatabase;

    public function test_deleting_the_account_hides_the_villain(): void
    {
        $user = User::factory()->create();
        $villain = $this->createVillain($user);

        $this->actingAs($user)
            ->withHeader('Referer', config('app.frontend_url').'/')
            ->deleteJson('/api/user', ['password' => 'password'])
            ->assertNoContent();

        $this->assertSoftDeleted($user);
        $this->assertSoftDeleted($villain);
        $this->getJson('/api/villain/'.$villain->slug)->assertJsonPath('success', false);
        $this->getJson('/api/villains')->assertJsonPath('villains.total', 0);
        $this->getJson('/api/list-by-filters')->assertJsonPath('villains', []);
    }

    public function test_restoring_the_account_brings_the_villain_back(): void
    {
        $user = User::factory()->create();
        $villain = $this->createVillain($user);
        $user->delete();

        $user->restore();

        $this->assertNotSoftDeleted($villain);
    }

    public function test_hidden_villains_cannot_receive_messages_or_reviews(): void
    {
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
    }

    public function test_a_villain_with_orders_can_be_deleted_and_the_orders_are_kept(): void
    {
        $user = User::factory()->create();
        $villain = $this->createVillain($user);
        $sponsorship = Sponsorship::create(['name' => 'Gold', 'price' => 2.99, 'hours' => 24, 'description' => 'Test plan']);
        $villain->addSponsorship($sponsorship, 'txn-1');

        $this->actingAs($user)
            ->withHeader('Referer', config('app.frontend_url').'/')
            ->deleteJson('/api/dashboard/villain')
            ->assertNoContent();

        $this->assertSoftDeleted($villain);
        $this->assertDatabaseHas('sponsorship_villain', ['villain_id' => $villain->id, 'transaction_id' => 'txn-1']);
    }

    public function test_slugs_of_hidden_villains_are_not_reused(): void
    {
        $this->createVillain(name: 'Joker', id: null)->forceFill(['slug' => 'joker'])->save();
        Villain::where('slug', 'joker')->first()->delete();
        $this->createVillain(name: 'Jokerman')->forceFill(['slug' => 'jokerman'])->save();

        $this->assertSame('joker-1', Helper::generateSlug('Joker', Villain::class));
        $this->assertSame('jokerman-1', Helper::generateSlug('Jokerman', Villain::class));
        $this->assertSame('the-riddler', Helper::generateSlug('The Riddler', Villain::class));
    }
}
