<?php

namespace App\Http\Controllers;

use App\Actions\PurchaseSponsorship;
use App\Exceptions\Payments\PaymentDeclined;
use App\Exceptions\Payments\SponsorshipNotRecorded;
use App\Models\Sponsorship;
use Braintree\Gateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /** Session keys that hold an open checkout. */
    public const SESSION_KEYS = ['checkout_sponsorship_id', 'clientToken', 'price', 'hours', 'clicked'];

    public function __construct(private Gateway $gateway) {}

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
    public function checkout(Request $request, PurchaseSponsorship $purchase): RedirectResponse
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

        try {
            $purchase->handle($villain, $sponsorship, $request->input('payment_method_nonce'));
        } catch (PaymentDeclined $declined) {
            return redirect()->route('admin.sponsorship.index')
                ->with('error', 'Transaction failed: '.$declined->getMessage());
        } catch (SponsorshipNotRecorded) {
            return redirect()->route('admin.sponsorship.index')
                ->with('error', 'We could not activate your sponsorship and your payment was cancelled. Please try again.');
        }

        session()->forget(self::SESSION_KEYS);

        return redirect()->route('admin.sponsorship.index')
            ->with('message', 'Sponsorship purchased successfully!');
    }
}
