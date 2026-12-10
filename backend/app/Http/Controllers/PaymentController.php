<?php

namespace App\Http\Controllers;

use App\Models\Sponsorship;
use Braintree\Gateway;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function checkout(Request $request)
    {
        $nonceFromTheClient = $request->input('payment_method_nonce');
        $sponsorship = Sponsorship::where('price', $request->price)->first();
        $clicked = false;
        $result = $this->gateway->transaction()->sale([
            'amount' => $request->price,
            'paymentMethodNonce' => $nonceFromTheClient,
            'options' => [
                'submitForSettlement' => true
            ]
        ]);

        if ($result->success) {
            session(['clicked' => $clicked]);
            return redirect()->route('admin.sponsorship.purchase', ['sponsorship' => $sponsorship]);
        } else {
            return redirect()->route('checkout.error')->with('message', 'Transaction failed: ' . $result->message);
        }
    }

    public function showCheckout(Sponsorship $sponsorship)
    {
        $price = $sponsorship->price;
        $hours = $sponsorship->hours;
        $clicked = true;
        // A plain string: sessions are JSON-serialized, objects do not survive
        $clientToken = $this->gateway->clientToken()->generate();
        session(['clientToken' => $clientToken, 'price' => $price, 'hours' => $hours, 'clicked' => $clicked]);
        return redirect()->route('admin.sponsorship.index');
    }
}
