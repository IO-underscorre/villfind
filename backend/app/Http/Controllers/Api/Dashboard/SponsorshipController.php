<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Actions\PurchaseSponsorship;
use App\Exceptions\Payments\PaymentDeclined;
use App\Exceptions\Payments\SponsorshipNotRecorded;
use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\SponsorshipOrderResource;
use App\Http\Resources\Dashboard\SponsorshipPlanResource;
use App\Models\Sponsorship;
use App\Models\Villain;
use Braintree\Gateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sponsorships of the user's villain: the plans on sale, the purchases made
 * and the Braintree checkout. A plan is recorded only after Braintree accepts
 * its payment (see PurchaseSponsorship).
 */
class SponsorshipController extends Controller
{
    private const PER_PAGE = 20;

    /**
     * The plans on sale, cheapest first, and when the current sponsorship
     * ends ("active_until", null when the villain is not sponsored).
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => [
                'plans' => SponsorshipPlanResource::collection(Sponsorship::orderBy('price')->orderBy('id')->get()),
                'active_until' => $this->activeUntil($request->user()->villain),
            ],
        ]);
    }

    /**
     * The purchases, newest first.
     */
    public function orders(Request $request): AnonymousResourceCollection
    {
        $orders = $request->user()->villain->sponsorships()
            ->orderByPivot('created_at', 'desc')
            ->orderByPivot('id', 'desc')
            ->paginate(self::PER_PAGE);

        return SponsorshipOrderResource::collection($orders);
    }

    /**
     * A client token for Braintree's drop-in, which turns the card details
     * into a payment method nonce without them reaching this server.
     */
    public function clientToken(Gateway $gateway): JsonResponse
    {
        return response()->json(['data' => ['client_token' => $gateway->clientToken()->generate()]]);
    }

    /**
     * Charges the plan and records it. The plan comes from the URL and its
     * price from the database: a price in the request is ignored.
     */
    public function purchase(Request $request, Sponsorship $sponsorship, PurchaseSponsorship $purchase): JsonResponse
    {
        $request->validate([
            'payment_method_nonce' => ['required', 'string', 'max:255'],
        ]);

        $villain = $request->user()->villain;

        try {
            $purchase->handle($villain, $sponsorship, $request->input('payment_method_nonce'));
        } catch (PaymentDeclined $declined) {
            return response()->json([
                'message' => 'The payment was declined: '.$declined->getMessage(),
                'reason' => 'payment-declined',
            ], Response::HTTP_PAYMENT_REQUIRED);
        } catch (SponsorshipNotRecorded) {
            return response()->json([
                'message' => 'We could not activate your sponsorship and your payment was cancelled. Please try again.',
                'reason' => 'not-recorded',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->json([
            'data' => ['active_until' => $this->activeUntil($villain)],
        ], Response::HTTP_CREATED);
    }

    private function activeUntil(Villain $villain): ?string
    {
        return $villain->sponsoredUntil()?->toIso8601String();
    }
}
