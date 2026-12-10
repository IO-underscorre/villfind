<?php

namespace Tests\Feature;

use App\Models\Sponsorship;
use App\Models\Universe;
use App\Models\User;
use App\Models\Villain;
use Braintree\Gateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Sponsorship $sponsorship;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $universe = Universe::create(['name' => 'Test Universe']);
        Villain::create([
            'name' => 'Test Villain',
            'slug' => 'test-villain',
            'universe_id' => $universe->id,
            'user_id' => $this->user->id,
        ]);
        $this->sponsorship = Sponsorship::create([
            'name' => 'Gold',
            'price' => 2.99,
            'hours' => 24,
            'description' => 'Test plan',
        ]);

        // Fake Braintree gateway: no network calls, no API keys needed
        $clientTokenGateway = Mockery::mock();
        $clientTokenGateway->shouldReceive('generate')->andReturn('fake-client-token');
        $gateway = Mockery::mock(Gateway::class);
        $gateway->shouldReceive('clientToken')->andReturn($clientTokenGateway);
        $this->app->instance(Gateway::class, $gateway);
    }

    public function test_checkout_stores_the_client_token_in_the_session_as_a_string(): void
    {
        $response = $this->actingAs($this->user)->get(route('checkout.show', $this->sponsorship));

        $response->assertRedirect(route('admin.sponsorship.index'));
        $response->assertSessionHas('clientToken', 'fake-client-token');
        $response->assertSessionHas('price', $this->sponsorship->price);
        $response->assertSessionHas('hours', $this->sponsorship->hours);
    }

    public function test_sponsorship_page_passes_the_client_token_to_the_drop_in(): void
    {
        $this->actingAs($this->user)->get(route('checkout.show', $this->sponsorship));

        $this->get(route('admin.sponsorship.index'))
            ->assertOk()
            ->assertSee('var clientToken = "fake-client-token";', false);
    }
}
