<?php

namespace App\Http\Controllers;

use App\Models\Sponsorship;
use Braintree\Gateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentController extends Controller
{
    /** Session keys that hold an open checkout. */
    public const SESSION_KEYS = ['checkout_sponsorship_id', 'clientToken', 'price', 'hours', 'clicked'];

    public function __construct(private Gateway $gateway)
    {
    }

    /**
     * Open the checkout for a plan: remember which plan was chosen, so the
     * payment step never has to trust a plan or a price sent by the browser.
     */
    public function showCheckout(Request $request, Sponsorship $sponsorship): RedirectResponse
    {
        if (! $request->user()->villain) {
            return redirect()->route('admin.villains.index');
        }

        // A plain string: sessions are JSON-serialized, objects do not survive
        $clientToken = $this->gateway->clientToken()->generate();

        session([
            'checkout_sponsorship_id' => $sponsorship->id,
            'clientToken' => $clientToken,
            'price' => $sponsorship->price,
            'hours' => $sponsorship->hours,
            'clicked' => true,
        ]);

        return redirect()->route('admin.sponsorship.index');
    }

    /**
     * Charge the plan chosen in showCheckout() and record the sponsorship
     * only once Braintree has accepted the payment.
     */
    public function checkout(Request $request): RedirectResponse
    {
        $request->validate([
            'payment_method_nonce' => ['required', 'string', 'max:255'],
        ]);

        $villain = $request->user()->villain;
        $sponsorship = Sponsorship::find(session('checkout_sponsorship_id'));

        if (! $villain || ! $sponsorship) {
            session()->forget(self::SESSION_KEYS);

            return redirect()->route('admin.sponsorship.index')
                ->with('error', 'Your checkout has expired. Please choose a plan again.');
        }

        $result = $this->gateway->transaction()->sale([
            // The price always comes from the database, never from the request
            'amount' => number_format((float) $sponsorship->price, 2, '.', ''),
            'paymentMethodNonce' => $request->input('payment_method_nonce'),
            'options' => [
                'submitForSettlement' => true,
            ],
        ]);

        if (! $result->success) {
            return redirect()->route('admin.sponsorship.index')
                ->with('error', 'Transaction failed: ' . $result->message);
        }

        $transactionId = $result->transaction->id;

        try {
            $villain->addSponsorship($sponsorship, $transactionId);
        } catch (Throwable $exception) {
            // The customer paid but nothing was recorded: cancel the charge
            report($exception);
            $this->voidTransaction($transactionId);

            return redirect()->route('admin.sponsorship.index')
                ->with('error', 'We could not activate your sponsorship and your payment was cancelled. Please try again.');
        }

        session()->forget(self::SESSION_KEYS);

        return redirect()->route('admin.sponsorship.index')
            ->with('message', 'Sponsorship purchased successfully!');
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
