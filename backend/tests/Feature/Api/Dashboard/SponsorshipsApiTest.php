<?php

use App\Models\Sponsorship;
use App\Models\Villain;
use Braintree\Gateway;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->gold = Sponsorship::create(['name' => 'Gold', 'price' => 5.99, 'hours' => 72, 'description' => 'Three days']);
    Sponsorship::create(['name' => 'Bronze', 'price' => 2.99, 'hours' => 24, 'description' => 'One day']);

    // Fake Braintree gateway: no network calls, no API keys needed
    $clientTokens = Mockery::mock();
    $clientTokens->shouldReceive('generate')->andReturn('fake-client-token');
    $this->transactions = Mockery::mock();
    $gateway = Mockery::mock(Gateway::class);
    $gateway->shouldReceive('clientToken')->andReturn($clientTokens);
    $gateway->shouldReceive('transaction')->andReturn($this->transactions);
    $this->app->instance(Gateway::class, $gateway);
});

/**
 * A Gold sponsorship the villain bought.
 */
function recordOrder(Villain $villain, string $transactionId, string $purchasedAt, string $expiresAt): void
{
    DB::table('sponsorship_villain')->insert([
        'villain_id' => $villain->id,
        'sponsorship_id' => test()->gold->id,
        'purchase_price' => 4.5,
        'transaction_id' => $transactionId,
        'expiration_date' => $expiresAt,
        'created_at' => $purchasedAt,
        'updated_at' => $purchasedAt,
    ]);
}

function successfulSale(string $transactionId): object
{
    return (object) ['success' => true, 'transaction' => (object) ['id' => $transactionId]];
}

test('users see the plans cheapest first and when their sponsorship ends', function () {
    $this->travelTo('2026-12-13 10:00:00');
    [, $villain] = $this->signInWithVillain();
    recordOrder($villain, 'txn-1', '2026-12-12 10:00:00', '2026-12-15 10:00:00');

    $this->getJson('/api/dashboard/sponsorships')
        ->assertOk()
        ->assertJsonPath('data.plans.0.name', 'Bronze')
        ->assertJsonPath('data.plans.0.price', '2.99')
        ->assertJsonPath('data.plans.1', [
            'id' => $this->gold->id,
            'name' => 'Gold',
            'price' => '5.99',
            'hours' => 72,
            'description' => 'Three days',
        ])
        ->assertJsonPath('data.active_until', now()->setDateTime(2026, 12, 15, 10, 0)->toIso8601String());
});

test('an expired sponsorship is not active', function () {
    [, $villain] = $this->signInWithVillain();
    recordOrder($villain, 'txn-1', now()->subDays(5), now()->subDay());

    $this->getJson('/api/dashboard/sponsorships')->assertOk()->assertJsonPath('data.active_until', null);
});

test('users see their orders newest first', function () {
    [, $villain] = $this->signInWithVillain();
    recordOrder($villain, 'txn-old', '2026-11-01 10:00:00', '2026-11-04 10:00:00');
    recordOrder($villain, 'txn-new', '2026-12-01 10:00:00', '2026-12-04 10:00:00');
    recordOrder($this->createVillain(name: 'Other Villain'), 'txn-other', '2026-12-02 10:00:00', '2026-12-05 10:00:00');

    $this->getJson('/api/dashboard/sponsorships/orders')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.transaction_id', 'txn-new')
        ->assertJsonPath('data.0.plan', 'Gold')
        ->assertJsonPath('data.0.price', '4.50')
        ->assertJsonPath('data.1.transaction_id', 'txn-old')
        ->assertJsonStructure(['data' => [['id', 'plan', 'price', 'transaction_id', 'purchased_at', 'expires_at']], 'meta']);
});

test('users get a client token for the drop in', function () {
    $this->signInWithVillain();

    $this->postJson('/api/dashboard/sponsorships/client-token')
        ->assertOk()
        ->assertExactJson(['data' => ['client_token' => 'fake-client-token']]);
});

test('a successful payment records the plan at its price', function () {
    $this->travelTo('2026-12-13 10:00:00');
    [, $villain] = $this->signInWithVillain();

    $this->transactions->shouldReceive('sale')->once()
        ->with(Mockery::on(fn (array $sale) => $sale['amount'] === '5.99'
            && $sale['paymentMethodNonce'] === 'fake-valid-nonce'))
        ->andReturn(successfulSale('txn-1'));

    // A price sent by the browser is ignored
    $this->postJson("/api/dashboard/sponsorships/{$this->gold->id}/purchase", [
        'payment_method_nonce' => 'fake-valid-nonce',
        'price' => '0.01',
    ])
        ->assertCreated()
        ->assertJsonPath('data.active_until', now()->addHours(72)->toIso8601String());

    $this->assertDatabaseHas('sponsorship_villain', [
        'villain_id' => $villain->id,
        'sponsorship_id' => $this->gold->id,
        'purchase_price' => 5.99,
        'transaction_id' => 'txn-1',
        'expiration_date' => '2026-12-16 10:00:00',
    ]);
});

test('a new purchase extends the active sponsorship', function () {
    $this->travelTo('2026-12-13 10:00:00');
    $this->signInWithVillain();

    $this->transactions->shouldReceive('sale')->twice()
        ->andReturn(successfulSale('txn-1'), successfulSale('txn-2'));

    foreach (range(1, 2) as $purchase) {
        $this->postJson("/api/dashboard/sponsorships/{$this->gold->id}/purchase", ['payment_method_nonce' => 'fake-valid-nonce'])
            ->assertCreated();
    }

    $this->assertDatabaseHas('sponsorship_villain', [
        'transaction_id' => 'txn-2',
        'expiration_date' => '2026-12-19 10:00:00',
    ]);
});

test('a declined payment records nothing', function () {
    $this->signInWithVillain();
    $this->transactions->shouldReceive('sale')->once()
        ->andReturn((object) ['success' => false, 'message' => 'Card declined']);

    $this->postJson("/api/dashboard/sponsorships/{$this->gold->id}/purchase", ['payment_method_nonce' => 'fake-declined-nonce'])
        ->assertStatus(402)
        ->assertJsonPath('reason', 'payment-declined')
        ->assertJsonPath('message', 'The payment was declined: Card declined');

    $this->assertDatabaseCount('sponsorship_villain', 0);
});

test('the charge is voided when the sponsorship cannot be recorded', function () {
    [, $villain] = $this->signInWithVillain();

    // A transaction id already on record makes the insert fail
    recordOrder($villain, 'txn-1', now()->subDays(3), now()->subDay());

    $this->transactions->shouldReceive('sale')->once()->andReturn(successfulSale('txn-1'));
    $this->transactions->shouldReceive('void')->once()->with('txn-1')->andReturn((object) ['success' => true]);

    $this->postJson("/api/dashboard/sponsorships/{$this->gold->id}/purchase", ['payment_method_nonce' => 'fake-valid-nonce'])
        ->assertStatus(500)
        ->assertJsonPath('reason', 'not-recorded');

    $this->assertDatabaseCount('sponsorship_villain', 1);
});

test('the nonce is required and the plan must exist', function () {
    $this->signInWithVillain();
    $this->transactions->shouldNotReceive('sale');

    $this->postJson("/api/dashboard/sponsorships/{$this->gold->id}/purchase")
        ->assertUnprocessable()
        ->assertJsonValidationErrors('payment_method_nonce');

    $this->postJson('/api/dashboard/sponsorships/999999/purchase', ['payment_method_nonce' => 'fake-valid-nonce'])
        ->assertNotFound();
});

test('calls to braintree are rate limited', function () {
    $this->signInWithVillain();

    for ($i = 0; $i < 10; $i++) {
        $this->postJson('/api/dashboard/sponsorships/client-token')->assertOk();
    }

    $this->postJson('/api/dashboard/sponsorships/client-token')->assertTooManyRequests();
});

test('the sponsorship pages are guarded', function () {
    $this->transactions->shouldNotReceive('sale');

    $this->assertVillainPagesAreGuarded([
        ['GET', '/api/dashboard/sponsorships'],
        ['GET', '/api/dashboard/sponsorships/orders'],
        ['POST', '/api/dashboard/sponsorships/client-token'],
        ['POST', "/api/dashboard/sponsorships/{$this->gold->id}/purchase"],
    ]);
});
