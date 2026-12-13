<?php

namespace App\Actions;

use App\Exceptions\Payments\PaymentDeclined;
use App\Exceptions\Payments\SponsorshipNotRecorded;
use App\Models\Sponsorship;
use App\Models\Villain;
use Braintree\Gateway;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Charges a sponsorship plan through Braintree and records it for the
 * villain, only once the payment has been accepted. Used by the Blade
 * checkout and by the dashboard API.
 */
class PurchaseSponsorship
{
    public function __construct(private Gateway $gateway) {}

    /**
     * @param  string  $nonce  the payment method nonce from Braintree's drop-in
     * @return string the Braintree transaction id
     *
     * @throws PaymentDeclined
     * @throws SponsorshipNotRecorded
     */
    public function handle(Villain $villain, Sponsorship $sponsorship, string $nonce): string
    {
        $result = $this->gateway->transaction()->sale([
            // The price always comes from the database, never from the request
            'amount' => number_format((float) $sponsorship->price, 2, '.', ''),
            'paymentMethodNonce' => $nonce,
            'options' => [
                'submitForSettlement' => true,
            ],
        ]);

        if (! $result->success) {
            throw new PaymentDeclined($result->message);
        }

        $transactionId = $result->transaction->id;

        try {
            $villain->addSponsorship($sponsorship, $transactionId);
        } catch (Throwable $exception) {
            // The customer paid but nothing was recorded: cancel the charge
            report($exception);
            $this->voidTransaction($transactionId);

            throw new SponsorshipNotRecorded(previous: $exception);
        }

        return $transactionId;
    }

    private function voidTransaction(string $transactionId): void
    {
        try {
            $void = $this->gateway->transaction()->void($transactionId);

            if (! $void->success) {
                Log::critical('Paid sponsorship not recorded and the void failed', [
                    'transaction_id' => $transactionId,
                    'message' => $void->message,
                ]);
            }
        } catch (Throwable $exception) {
            Log::critical('Paid sponsorship not recorded and the void failed', [
                'transaction_id' => $transactionId,
            ]);
            report($exception);
        }
    }
}
