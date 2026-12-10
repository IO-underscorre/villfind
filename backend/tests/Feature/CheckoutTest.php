<?php

namespace Tests\Feature;

use App\Models\Sponsorship;
use App\Models\User;
use App\Models\Villain;
use Braintree\Gateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Mockery;
use Mockery\MockInterface;
use Tests\CreatesVillains;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use CreatesVillains;
    use RefreshDatabase;

    private User $user;

    private Villain $villain;

    private Sponsorship $sponsorship;

    private MockInterface $transactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->villain = $this->createVillain($this->user);
        $this->sponsorship = Sponsorship::create([
            'name' => 'Gold',
            'price' => 2.99,
            'hours' => 24,
            'description' => 'Test plan',
        ]);

        // Fake Braintree gateway: no network calls, no API keys needed
        $clientTokens = Mockery::mock();
        $clientTokens->shouldReceive('generate')->andReturn('fake-client-token');
        $this->transactions = Mockery::mock();
        $gateway = Mockery::mock(Gateway::class);
        $gateway->shouldReceive('clientToken')->andReturn($clientTokens);
        $gateway->shouldReceive('transaction')->andReturn($this->transactions);
        $this->app->instance(Gateway::class, $gateway);
    }

    public function test_checkout_stores_the_client_token_in_the_session_as_a_string(): void
    {
        $response = $this->actingAs($this->user)->get(route('admin.checkout.show', $this->sponsorship));

        $response->assertRedirect(route('admin.sponsorship.index'));
        $response->assertSessionHas('checkout_sponsorship_id', $this->sponsorship->id);
        $response->assertSessionHas('clientToken', 'fake-client-token');
        $response->assertSessionHas('price', $this->sponsorship->price);
        $response->assertSessionHas('hours', $this->sponsorship->hours);
    }

    public function test_sponsorship_page_passes_the_client_token_to_the_drop_in(): void
    {
        $this->actingAs($this->user)->get(route('admin.checkout.show', $this->sponsorship));

        $this->get(route('admin.sponsorship.index'))
            ->assertOk()
            ->assertSee('var clientToken = "fake-client-token";', false);
    }

    public function test_guests_cannot_reach_the_checkout(): void
    {
        $this->transactions->shouldNotReceive('sale');

        $this->get(route('admin.checkout.show', $this->sponsorship))->assertRedirect(route('login'));
        $this->post(route('admin.checkout.process'), ['payment_method_nonce' => 'fake-valid-nonce'])
            ->assertRedirect(route('login'));
    }

    public function test_a_sponsorship_cannot_be_obtained_without_paying(): void
    {
        // The old unpaid purchase URL is gone
        $this->actingAs($this->user)
            ->get('/admin/sponsorship/purchase/' . $this->sponsorship->id)
            ->assertNotFound();

        $this->assertDatabaseCount('sponsorship_villain', 0);
    }

    public function test_a_successful_payment_records_the_sponsorship_at_the_plan_price(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');

        $this->transactions->shouldReceive('sale')->once()
            ->with(Mockery::on(fn (array $sale) => $sale['amount'] === '2.99'
                && $sale['paymentMethodNonce'] === 'fake-valid-nonce'))
            ->andReturn($this->successfulSale('txn-1'));

        $this->actingAs($this->user)->get(route('admin.checkout.show', $this->sponsorship));

        // A price sent by the browser is ignored
        $this->post(route('admin.checkout.process'), [
            'payment_method_nonce' => 'fake-valid-nonce',
            'price' => '0.01',
        ])
            ->assertRedirect(route('admin.sponsorship.index'))
            ->assertSessionHas('message')
            ->assertSessionMissing('checkout_sponsorship_id')
            ->assertSessionMissing('clientToken');

        $this->assertDatabaseHas('sponsorship_villain', [
            'villain_id' => $this->villain->id,
            'sponsorship_id' => $this->sponsorship->id,
            'purchase_price' => 2.99,
            'transaction_id' => 'txn-1',
            'expiration_date' => '2026-12-11 12:00:00',
        ]);
    }

    public function test_a_new_purchase_extends_the_active_sponsorship(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');

        $this->transactions->shouldReceive('sale')->twice()
            ->andReturn($this->successfulSale('txn-1'), $this->successfulSale('txn-2'));

        foreach (range(1, 2) as $purchase) {
            $this->actingAs($this->user)->get(route('admin.checkout.show', $this->sponsorship));
            $this->post(route('admin.checkout.process'), ['payment_method_nonce' => 'fake-valid-nonce']);
        }

        $this->assertDatabaseHas('sponsorship_villain', [
            'transaction_id' => 'txn-2',
            'expiration_date' => '2026-12-12 12:00:00',
        ]);
    }

    public function test_a_failed_payment_records_nothing(): void
    {
        $this->transactions->shouldReceive('sale')->once()
            ->andReturn((object) ['success' => false, 'message' => 'Card declined']);

        $this->actingAs($this->user)->get(route('admin.checkout.show', $this->sponsorship));

        $this->post(route('admin.checkout.process'), ['payment_method_nonce' => 'fake-declined-nonce'])
            ->assertRedirect(route('admin.sponsorship.index'))
            ->assertSessionHas('error', 'Transaction failed: Card declined');

        $this->assertDatabaseCount('sponsorship_villain', 0);
    }

    public function test_nothing_is_charged_without_an_open_checkout(): void
    {
        $this->transactions->shouldNotReceive('sale');

        $this->actingAs($this->user)
            ->post(route('admin.checkout.process'), ['payment_method_nonce' => 'fake-valid-nonce'])
            ->assertRedirect(route('admin.sponsorship.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('sponsorship_villain', 0);
    }

    public function test_the_payment_nonce_is_required(): void
    {
        $this->transactions->shouldNotReceive('sale');

        $this->actingAs($this->user)->get(route('admin.checkout.show', $this->sponsorship));

        $this->post(route('admin.checkout.process'))->assertSessionHasErrors('payment_method_nonce');
    }

    public function test_the_charge_is_voided_when_the_sponsorship_cannot_be_recorded(): void
    {
        // A transaction id already on record makes the insert fail
        DB::table('sponsorship_villain')->insert([
            'villain_id' => $this->villain->id,
            'sponsorship_id' => $this->sponsorship->id,
            'purchase_price' => 2.99,
            'transaction_id' => 'txn-1',
            'expiration_date' => now()->subDay(),
        ]);

        $this->transactions->shouldReceive('sale')->once()->andReturn($this->successfulSale('txn-1'));
        $this->transactions->shouldReceive('void')->once()->with('txn-1')
            ->andReturn((object) ['success' => true]);

        $this->actingAs($this->user)->get(route('admin.checkout.show', $this->sponsorship));

        $this->post(route('admin.checkout.process'), ['payment_method_nonce' => 'fake-valid-nonce'])
            ->assertRedirect(route('admin.sponsorship.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('sponsorship_villain', 1);
    }

    private function successfulSale(string $transactionId): object
    {
        return (object) ['success' => true, 'transaction' => (object) ['id' => $transactionId]];
    }
}
