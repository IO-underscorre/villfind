<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Actions\FulfilSponsorshipCheckout;
use App\Actions\StartSponsorshipCheckout;
use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\SponsorshipOrderResource;
use App\Http\Resources\Dashboard\SponsorshipPlanResource;
use App\Models\Sponsorship;
use App\Models\Villain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Stripe\Exception\ApiErrorException;
use Stripe\Exception\InvalidRequestException;
use Stripe\Service\Checkout\SessionService;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sponsorships of the user's villain: the plans on sale, the purchases made
 * and the Stripe checkout. A plan is recorded only once Stripe says it is
 * paid, here or in the webhook (see FulfilSponsorshipCheckout).
 */
class SponsorshipController extends Controller
{
    /** Orders per page of the list. */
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
     * Opens a Stripe Checkout Session for the plan, to embed in the page with
     * the client secret and the publishable key. The plan comes from the URL
     * and its price from the database: a price in the request is ignored.
     */
    public function checkout(Request $request, Sponsorship $sponsorship, StartSponsorshipCheckout $checkout): JsonResponse
    {
        if (blank(config('services.stripe.key')) || blank(config('services.stripe.secret'))) {
            return response()->json([
                'message' => __('Payments are not set up on this server.'),
                'reason' => 'payments-not-configured',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        try {
            $session = $checkout->handle($request->user(), $sponsorship);
        } catch (ApiErrorException $exception) {
            report($exception);

            return $this->paymentServiceUnavailable();
        }

        return response()->json([
            'data' => [
                'session_id' => $session->id,
                'client_secret' => $session->client_secret,
                'publishable_key' => config('services.stripe.key'),
            ],
        ], Response::HTTP_CREATED);
    }

    /**
     * Where a checkout stands, asked when the customer completes it or comes
     * back from their bank. A paid one is recorded here if the webhook has not
     * done it yet, so the sponsorship shows at once even when events are late.
     */
    public function checkoutStatus(
        Request $request,
        string $session,
        SessionService $sessions,
        FulfilSponsorshipCheckout $fulfil,
    ): JsonResponse {
        try {
            $checkout = $sessions->retrieve($session);
        } catch (InvalidRequestException) {
            abort(Response::HTTP_NOT_FOUND);
        } catch (ApiErrorException $exception) {
            report($exception);

            return $this->paymentServiceUnavailable();
        }

        $villain = $request->user()->villain;

        // Another villain's session is as good as missing
        abort_unless(($checkout->metadata['villain_id'] ?? null) === (string) $villain->id, Response::HTTP_NOT_FOUND);

        return response()->json([
            'data' => [
                'status' => $checkout->status,
                'paid' => $fulfil->handle($checkout),
                'active_until' => $this->activeUntil($villain),
            ],
        ]);
    }

    /**
     * The 502 answered when Stripe fails or cannot be reached; the error is
     * reported first, by the caller.
     */
    private function paymentServiceUnavailable(): JsonResponse
    {
        return response()->json([
            'message' => __('The payment service is not available right now. Please try again in a moment.'),
            'reason' => 'payment-service',
        ], Response::HTTP_BAD_GATEWAY);
    }

    /**
     * When the villain's sponsorships end, null when none is running.
     */
    private function activeUntil(Villain $villain): ?string
    {
        return $villain->sponsoredUntil()?->toIso8601String();
    }
}
