<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PaymentController;
use App\Models\Sponsorship;
use App\Models\Villain;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class SponsorshipController extends Controller
{
    /**
     * Display the plans and the villain's orders.
     *
     * Plans are bought through PaymentController: a sponsorship is recorded
     * only after Braintree accepts the payment.
     */
    public function index()
    {
        $villain = Villain::where('user_id', Auth::id())->first();
        $is_sponsored = false;
        if (! $villain) {
            return redirect()->route('admin.villains.index');
        }

        $sponsorships = Sponsorship::orderBy('id')->get();

        $orders = $villain->sponsorships()
            ->withPivot('expiration_date', 'purchase_price', 'created_at')
            ->orderBy('pivot_expiration_date', 'desc')
            ->paginate(25);

        foreach ($orders as $order) {
            $order->pivot->precise_expiration_date = Carbon::parse($order->pivot->expiration_date)->format('d/m/Y - H:i');
            $order->pivot->formatted_expiration_date = Carbon::parse($order->pivot->expiration_date)->format('d/m/Y');
            $order->pivot->mobile_formatted_expiration_date = Carbon::parse($order->pivot->expiration_date)->format('d/m/y');
            $order->pivot->formatted_created_at = Carbon::parse($order->pivot->created_at)->format('d/m/Y');
            $order->pivot->mobile_formatted_created_at = Carbon::parse($order->pivot->created_at)->format('d/m/y');
        }

        $columns = [
            ['label' => 'Plan', 'field' => 'name'],
            ['label' => 'Expiration Date', 'field' => 'pivot->formatted_expiration_date'],
            ['label' => 'Purchase Date', 'field' => 'pivot->formatted_created_at'],
            ['label' => 'Total', 'field' => 'pivot->purchase_price'],
        ];

        if ($orders->count()) {
            $is_sponsored = Carbon::parse($orders->first()->pivot->expiration_date) > Carbon::now();
        }

        return view('admin.sponsorship.index', compact('sponsorships', 'villain', 'orders', 'columns', 'is_sponsored'));
    }

    /**
     * Close an open checkout without paying.
     */
    public function resetSession()
    {
        session()->forget(PaymentController::SESSION_KEYS);

        return redirect()->route('admin.sponsorship.index');
    }
}
