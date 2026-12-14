<?php

namespace App\Actions;

use App\Models\Sponsorship;
use App\Models\User;
use App\Support\FrontendUrl;
use Illuminate\Support\Facades\App;
use Stripe\Checkout\Session;
use Stripe\Service\Checkout\SessionService;

/**
 * Opens a Stripe Checkout Session for one sponsorship plan, shown embedded in
 * the dashboard. Stripe collects the card (and runs 3D Secure when the bank
 * asks for it): no payment detail reaches this server. Nothing is recorded
 * here: FulfilSponsorshipCheckout does it once the session is paid.
 */
class StartSponsorshipCheckout
{
    // Stripe's minimum: a session left open longer holds the plan's old price
    private const EXPIRES_AFTER_MINUTES = 30;

    public function __construct(private SessionService $sessions) {}

    public function handle(User $user, Sponsorship $sponsorship): Session
    {
        // Stripe reads metadata back as strings
        $metadata = [
            'villain_id' => (string) $user->villain->id,
            'sponsorship_id' => (string) $sponsorship->id,
        ];

        return $this->sessions->create([
            'ui_mode' => 'embedded_page',
            'mode' => 'payment',
            // The payment form speaks the language of the page that opened it
            'locale' => App::getLocale(),
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => config('services.stripe.currency'),
                    // The price always comes from the database, never from the request
                    'unit_amount' => (int) round((float) $sponsorship->price * 100),
                    'product_data' => [
                        'name' => __(':plan sponsorship', ['plan' => $sponsorship->name]),
                        'description' => $sponsorship->description,
                    ],
                ],
            ]],
            'customer_email' => $user->email,
            'metadata' => $metadata,
            // Shown on the payment in Stripe's dashboard, for refunds and disputes
            'payment_intent_data' => ['metadata' => $metadata],
            // Cards complete in the page; only redirect-based methods (some
            // banks' own apps) leave it, and come back to this URL
            'redirect_on_completion' => 'if_required',
            'return_url' => FrontendUrl::to('dashboard/sponsorships?checkout={CHECKOUT_SESSION_ID}'),
            'expires_at' => now()->addMinutes(self::EXPIRES_AFTER_MINUTES)->timestamp,
        ]);
    }
}
