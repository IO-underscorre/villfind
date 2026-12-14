<?php

namespace App\Http\Controllers\Api;

use App\Actions\FulfilSponsorshipCheckout;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;
use Stripe\Event;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Exception\UnexpectedValueException;
use Stripe\Webhook;
use Symfony\Component\HttpFoundation\Response as HttpStatus;

/**
 * Events from Stripe. Anyone can call this URL, so an event counts only when
 * its signature matches STRIPE_WEBHOOK_SECRET. It records the sponsorships
 * that were paid, also when the customer closed the page before coming back.
 *
 * An error answer makes Stripe send the event again, for up to three days:
 * a sponsorship that fails to record for a passing reason is retried.
 */
class StripeWebhookController extends Controller
{
    /**
     * The events that record a sponsorship. FulfilSponsorshipCheckout records
     * it only once the session is paid, and only once per payment.
     */
    private const FULFILLING_EVENTS = [
        // Paid at once (cards), or completed with the money still on its way
        'checkout.session.completed',
        // The money of a delayed method (bank debits) arrived
        'checkout.session.async_payment_succeeded',
    ];

    /**
     * Answers 503 while the secret is missing (Stripe retries), 400 to a
     * forged or malformed event, and 200 to every genuine one.
     */
    public function __invoke(Request $request, FulfilSponsorshipCheckout $fulfil): Response
    {
        $secret = config('services.stripe.webhook_secret');

        if (blank($secret)) {
            Log::error('A Stripe event arrived but STRIPE_WEBHOOK_SECRET is not set');
            abort(HttpStatus::HTTP_SERVICE_UNAVAILABLE);
        }

        try {
            // The signature covers the raw body: it must be read untouched
            $event = Webhook::constructEvent(
                $request->getContent(),
                (string) $request->header('Stripe-Signature'),
                $secret,
            );
        } catch (SignatureVerificationException|UnexpectedValueException) {
            abort(HttpStatus::HTTP_BAD_REQUEST);
        }

        if ($this->fulfils($event)) {
            $fulfil->handle($event->data->object);
        }

        // Every other event is acknowledged, so Stripe stops sending it
        return response()->noContent(HttpStatus::HTTP_OK);
    }

    /**
     * Whether the event is one of FULFILLING_EVENTS about a Checkout session.
     */
    private function fulfils(Event $event): bool
    {
        return in_array($event->type, self::FULFILLING_EVENTS, true)
            && $event->data->object instanceof Session;
    }
}
