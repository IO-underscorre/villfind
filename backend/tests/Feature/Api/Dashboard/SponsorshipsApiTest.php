<?php

use App\Models\Sponsorship;
use App\Models\Villain;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Stripe\Checkout\Session;
use Stripe\Exception\ApiConnectionException;
use Stripe\Exception\InvalidRequestException;
use Stripe\Service\Checkout\SessionService;

/*
 * Sponsorships in the dashboard: the plans, the orders, the Stripe checkout
 * and its webhook. Stripe is never called: its Checkout Sessions API is a
 * mock, and the webhook's events are signed here with a test secret.
 */

const WEBHOOK_SECRET = 'whsec_test_secret';

beforeEach(function () {
    $this->gold = Sponsorship::create(['name' => 'Gold', 'price' => 5.99, 'hours' => 72, 'description' => 'Three days']);
    Sponsorship::create(['name' => 'Bronze', 'price' => 2.99, 'hours' => 24, 'description' => 'One day']);

    config([
        'app.frontend_url' => 'http://localhost:5174',
        'services.stripe.key' => 'pk_test_villfind',
        'services.stripe.secret' => 'sk_test_villfind',
        'services.stripe.webhook_secret' => WEBHOOK_SECRET,
        'services.stripe.currency' => 'eur',
    ]);

    // Fake Checkout Sessions API: no network calls, no real keys needed
    $this->sessions = Mockery::mock(SessionService::class);
    $this->app->instance(SessionService::class, $this->sessions);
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

/**
 * A Checkout Session for the Gold plan as Stripe returns it, paid by card
 * unless the overrides say otherwise.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function checkoutSession(Villain $villain, array $overrides = []): array
{
    return array_replace_recursive([
        'id' => 'cs_test_1',
        'object' => 'checkout.session',
        'status' => 'complete',
        'payment_status' => 'paid',
        'payment_intent' => 'pi_1',
        'amount_total' => 599,
        'currency' => 'eur',
        'metadata' => [
            'villain_id' => (string) $villain->id,
            'sponsorship_id' => (string) test()->gold->id,
        ],
    ], $overrides);
}

/**
 * Posts an event to the webhook as Stripe does, signed with the secret.
 *
 * @param  array<string, mixed>  $object
 */
function sendStripeEvent(string $type, array $object, string $secret = WEBHOOK_SECRET)
{
    $payload = json_encode([
        'id' => 'evt_'.Str::random(8),
        'object' => 'event',
        'type' => $type,
        'data' => ['object' => $object],
    ]);
    $timestamp = time();
    $signature = hash_hmac('sha256', "{$timestamp}.{$payload}", $secret);

    return test()->call('POST', '/api/stripe/webhook', server: [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
    ], content: $payload);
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
            'currency' => 'EUR',
            'hours' => 72,
            'description' => 'Three days',
        ])
        ->assertJsonPath('data.active_until', now()->setDateTime(2026, 12, 15, 10, 0)->toIso8601String());
});

test('prices come in the currency payments are taken in', function () {
    config(['services.stripe.currency' => 'usd']);
    [, $villain] = $this->signInWithVillain();
    recordOrder($villain, 'txn-usd', '2026-12-01 10:00:00', '2026-12-04 10:00:00');

    $this->getJson('/api/dashboard/sponsorships')->assertJsonPath('data.plans.0.currency', 'USD');
    $this->getJson('/api/dashboard/sponsorships/orders')->assertJsonPath('data.0.currency', 'USD');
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
        ->assertJsonPath('data.0.currency', 'EUR')
        ->assertJsonPath('data.1.transaction_id', 'txn-old')
        ->assertJsonStructure(['data' => [['id', 'plan', 'price', 'transaction_id', 'purchased_at', 'expires_at']], 'meta']);
});

test('a checkout charges the plan at its price in the database', function () {
    $this->travelTo('2026-12-13 10:00:00');
    [$user, $villain] = $this->signInWithVillain();

    $this->sessions->shouldReceive('create')->once()
        ->with(Mockery::on(fn (array $params) => $params['ui_mode'] === 'embedded_page'
            && $params['mode'] === 'payment'
            && $params['locale'] === 'en'
            && $params['line_items'][0]['quantity'] === 1
            && $params['line_items'][0]['price_data']['unit_amount'] === 599
            && $params['line_items'][0]['price_data']['currency'] === 'eur'
            && $params['line_items'][0]['price_data']['product_data']['name'] === 'Gold sponsorship'
            && $params['metadata'] === ['villain_id' => (string) $villain->id, 'sponsorship_id' => (string) $this->gold->id]
            && $params['payment_intent_data']['metadata'] === $params['metadata']
            && $params['customer_email'] === $user->email
            && $params['return_url'] === 'http://localhost:5174/dashboard/sponsorships?checkout={CHECKOUT_SESSION_ID}'
            && $params['expires_at'] === now()->addMinutes(30)->timestamp))
        ->andReturn(Session::constructFrom(['id' => 'cs_test_1', 'client_secret' => 'cs_test_1_secret_abc']));

    // A price sent by the browser is ignored
    $this->postJson("/api/dashboard/sponsorships/{$this->gold->id}/checkout", ['price' => '0.01'])
        ->assertCreated()
        ->assertExactJson(['data' => [
            'session_id' => 'cs_test_1',
            'client_secret' => 'cs_test_1_secret_abc',
            'publishable_key' => 'pk_test_villfind',
        ]]);

    // Nothing is recorded until Stripe says it is paid
    $this->assertDatabaseCount('sponsorship_villain', 0);
});

test('a checkout opens in the language of the page', function () {
    $this->signInWithVillain();

    $this->sessions->shouldReceive('create')->once()
        ->with(Mockery::on(fn (array $params) => $params['locale'] === 'it'
            && $params['line_items'][0]['price_data']['product_data']['name'] === 'Sponsorizzazione Gold'))
        ->andReturn(Session::constructFrom(['id' => 'cs_test_1', 'client_secret' => 'cs_test_1_secret_abc']));

    $this->withHeader('Accept-Language', 'it')
        ->postJson("/api/dashboard/sponsorships/{$this->gold->id}/checkout")
        ->assertCreated();
});

test('a checkout needs the stripe keys', function () {
    $this->signInWithVillain();
    config(['services.stripe.secret' => null]);
    $this->sessions->shouldNotReceive('create');

    $this->postJson("/api/dashboard/sponsorships/{$this->gold->id}/checkout")
        ->assertServiceUnavailable()
        ->assertJsonPath('reason', 'payments-not-configured');
});

test('users are told when stripe cannot be reached', function () {
    $this->signInWithVillain();
    $this->sessions->shouldReceive('create')->once()->andThrow(ApiConnectionException::factory('Could not connect'));

    $this->postJson("/api/dashboard/sponsorships/{$this->gold->id}/checkout")
        ->assertStatus(502)
        ->assertJsonPath('reason', 'payment-service');
});

test('a checkout needs an existing plan', function () {
    $this->signInWithVillain();
    $this->sessions->shouldNotReceive('create');

    $this->postJson('/api/dashboard/sponsorships/999999/checkout')->assertNotFound();
});

test('a paid checkout is recorded when the user comes back from it', function () {
    $this->travelTo('2026-12-13 10:00:00');
    [, $villain] = $this->signInWithVillain();
    $this->sessions->shouldReceive('retrieve')->once()->with('cs_test_1')
        ->andReturn(Session::constructFrom(checkoutSession($villain)));

    $this->getJson('/api/dashboard/sponsorships/checkout/cs_test_1')
        ->assertOk()
        ->assertExactJson(['data' => [
            'status' => 'complete',
            'paid' => true,
            'active_until' => now()->addHours(72)->toIso8601String(),
        ]]);

    $this->assertDatabaseHas('sponsorship_villain', [
        'villain_id' => $villain->id,
        'sponsorship_id' => $this->gold->id,
        'purchase_price' => 5.99,
        'transaction_id' => 'pi_1',
        'expiration_date' => '2026-12-16 10:00:00',
    ]);
});

test('the webhook records a paid checkout at the price paid', function () {
    $this->travelTo('2026-12-13 10:00:00');
    $villain = $this->createVillain();

    // The plan cost less when the checkout opened
    sendStripeEvent('checkout.session.completed', checkoutSession($villain, ['amount_total' => 499]))
        ->assertOk();

    $this->assertDatabaseHas('sponsorship_villain', [
        'villain_id' => $villain->id,
        'purchase_price' => 4.99,
        'transaction_id' => 'pi_1',
        'expiration_date' => '2026-12-16 10:00:00',
    ]);
});

test('a payment is recorded once however many times it is reported', function () {
    [, $villain] = $this->signInWithVillain();
    $this->sessions->shouldReceive('retrieve')->andReturn(Session::constructFrom(checkoutSession($villain)));

    sendStripeEvent('checkout.session.completed', checkoutSession($villain))->assertOk();
    sendStripeEvent('checkout.session.completed', checkoutSession($villain))->assertOk();
    $this->getJson('/api/dashboard/sponsorships/checkout/cs_test_1')
        ->assertOk()
        ->assertJsonPath('data.paid', true);

    $this->assertDatabaseCount('sponsorship_villain', 1);
});

test('a new purchase extends the active sponsorship', function () {
    $this->travelTo('2026-12-13 10:00:00');
    $villain = $this->createVillain();

    sendStripeEvent('checkout.session.completed', checkoutSession($villain))->assertOk();
    sendStripeEvent('checkout.session.completed', checkoutSession($villain, ['id' => 'cs_test_2', 'payment_intent' => 'pi_2']))
        ->assertOk();

    $this->assertDatabaseHas('sponsorship_villain', [
        'transaction_id' => 'pi_2',
        'expiration_date' => '2026-12-19 10:00:00',
    ]);
});

test('a delayed payment is recorded when the money arrives', function () {
    [, $villain] = $this->signInWithVillain();
    $unpaid = checkoutSession($villain, ['payment_status' => 'unpaid']);
    $this->sessions->shouldReceive('retrieve')->once()->andReturn(Session::constructFrom($unpaid));

    sendStripeEvent('checkout.session.completed', $unpaid)->assertOk();
    $this->getJson('/api/dashboard/sponsorships/checkout/cs_test_1')
        ->assertOk()
        ->assertJsonPath('data.status', 'complete')
        ->assertJsonPath('data.paid', false)
        ->assertJsonPath('data.active_until', null);
    $this->assertDatabaseCount('sponsorship_villain', 0);

    sendStripeEvent('checkout.session.async_payment_succeeded', checkoutSession($villain))->assertOk();
    $this->assertDatabaseHas('sponsorship_villain', ['villain_id' => $villain->id, 'transaction_id' => 'pi_1']);
});

test('a villain hidden after paying still gets its sponsorship', function () {
    $villain = $this->createVillain();
    $villain->delete();

    sendStripeEvent('checkout.session.completed', checkoutSession($villain))->assertOk();

    $this->assertDatabaseHas('sponsorship_villain', ['villain_id' => $villain->id, 'transaction_id' => 'pi_1']);
});

test('a paid checkout that cannot be recorded is logged, not retried', function () {
    $villain = $this->createVillain();
    Log::shouldReceive('critical')->once()->with('Paid sponsorship checkout cannot be recorded', Mockery::any());

    sendStripeEvent('checkout.session.completed', checkoutSession($villain, ['metadata' => ['sponsorship_id' => '999999']]))
        ->assertOk();

    $this->assertDatabaseCount('sponsorship_villain', 0);
});

test('users cannot see or record the checkout of another villain', function () {
    $this->signInWithVillain();
    $other = $this->createVillain(name: 'Other Villain');
    $this->sessions->shouldReceive('retrieve')->once()->andReturn(Session::constructFrom(checkoutSession($other)));

    $this->getJson('/api/dashboard/sponsorships/checkout/cs_test_1')->assertNotFound();

    $this->assertDatabaseCount('sponsorship_villain', 0);
});

test('an unknown checkout is not found', function () {
    $this->signInWithVillain();
    $this->sessions->shouldReceive('retrieve')->once()->with('cs_test_missing')
        ->andThrow(InvalidRequestException::factory('No such checkout.session', 404, stripeCode: 'resource_missing'));

    $this->getJson('/api/dashboard/sponsorships/checkout/cs_test_missing')->assertNotFound();

    // Not even asked to Stripe when it cannot be a session id
    $this->getJson('/api/dashboard/sponsorships/checkout/not-a-session')->assertNotFound();
});

test('the webhook refuses events without a valid signature', function () {
    $villain = $this->createVillain();

    sendStripeEvent('checkout.session.completed', checkoutSession($villain), secret: 'whsec_forged')
        ->assertBadRequest();
    $this->postJson('/api/stripe/webhook', ['type' => 'checkout.session.completed'])->assertBadRequest();

    $this->assertDatabaseCount('sponsorship_villain', 0);
});

test('the webhook acknowledges the events it does not handle', function () {
    $villain = $this->createVillain();

    sendStripeEvent('checkout.session.expired', checkoutSession($villain, ['status' => 'expired']))->assertOk();
    sendStripeEvent('payment_intent.succeeded', ['id' => 'pi_1', 'object' => 'payment_intent'])->assertOk();

    $this->assertDatabaseCount('sponsorship_villain', 0);
});

test('the webhook needs its secret', function () {
    config(['services.stripe.webhook_secret' => null]);

    sendStripeEvent('checkout.session.completed', checkoutSession($this->createVillain()))
        ->assertServiceUnavailable();

    $this->assertDatabaseCount('sponsorship_villain', 0);
});

test('calls to stripe are rate limited', function () {
    $this->signInWithVillain();
    $this->sessions->shouldReceive('create')->times(10)
        ->andReturn(Session::constructFrom(['id' => 'cs_test_1', 'client_secret' => 'secret']));

    for ($i = 0; $i < 10; $i++) {
        $this->postJson("/api/dashboard/sponsorships/{$this->gold->id}/checkout")->assertCreated();
    }

    $this->postJson("/api/dashboard/sponsorships/{$this->gold->id}/checkout")->assertTooManyRequests();
});

test('the sponsorship pages are guarded', function () {
    $this->sessions->shouldNotReceive('create', 'retrieve');

    $this->assertVillainPagesAreGuarded([
        ['GET', '/api/dashboard/sponsorships'],
        ['GET', '/api/dashboard/sponsorships/orders'],
        ['POST', "/api/dashboard/sponsorships/{$this->gold->id}/checkout"],
        ['GET', '/api/dashboard/sponsorships/checkout/cs_test_1'],
    ]);
});
