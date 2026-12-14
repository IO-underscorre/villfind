<?php

namespace App\Actions;

use App\Models\Sponsorship;
use App\Models\Villain;
use Illuminate\Support\Facades\Log;
use Stripe\Checkout\Session;

/**
 * Records the sponsorship a paid Checkout Session bought. Both the webhook and
 * the dashboard, when the customer comes back from paying, call it for the
 * same session, possibly at once: the payment is recorded only the first time
 * (see Villain::addSponsorship).
 */
class FulfilSponsorshipCheckout
{
    /**
     * Records the sponsorship of a paid session, at the price the customer
     * paid. A session that is not paid yet, or whose villain or plan is gone,
     * records nothing; the latter is logged as critical, to refund by hand.
     *
     * @return bool whether the session is paid and its sponsorship on record
     */
    public function handle(Session $session): bool
    {
        // "unpaid" until the money arrives: cards at once, bank debits days later
        if ($session->payment_status !== Session::PAYMENT_STATUS_PAID) {
            return false;
        }

        // A villain hidden after paying still gets the plan: its orders are kept
        $villain = Villain::withTrashed()->find($session->metadata['villain_id'] ?? null);
        $sponsorship = Sponsorship::find($session->metadata['sponsorship_id'] ?? null);

        if (! $villain || ! $sponsorship) {
            // Retrying cannot help: the payment needs a refund by hand
            Log::critical('Paid sponsorship checkout cannot be recorded', [
                'checkout_session' => $session->id,
                'metadata' => $session->metadata?->toArray(),
            ]);

            return false;
        }

        $villain->addSponsorship(
            $sponsorship,
            $this->paymentId($session),
            // What the customer paid, which is the plan's price when the session opened
            number_format($session->amount_total / 100, 2, '.', ''),
        );

        return true;
    }

    /**
     * The payment's id, the one Stripe's dashboard shows: refunds and disputes
     * start from it.
     */
    private function paymentId(Session $session): string
    {
        $paymentIntent = $session->payment_intent;

        return is_string($paymentIntent) ? $paymentIntent : ($paymentIntent->id ?? $session->id);
    }
}
