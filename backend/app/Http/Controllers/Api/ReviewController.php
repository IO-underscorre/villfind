<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Rating;
use App\Models\Review;
use App\Models\Villain;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * The logged-in account's review of a villain: one per account and villain,
 * which its author writes, changes and deletes. Every query starts from the
 * account, so nobody reaches another account's review.
 *
 * {villain} resolves only to a villain on the showcase: a hidden one is a 404.
 */
class ReviewController extends Controller
{
    /**
     * The account's review of the villain, or null in "data" when it has none.
     */
    public function show(Request $request, Villain $villain): JsonResponse
    {
        $review = $this->ownReview($request, $villain);

        return response()->json(['data' => $review ? new ReviewResource($review) : null]);
    }

    /**
     * Write the review, or change it when the account already wrote one.
     */
    public function save(Request $request, Villain $villain): JsonResponse
    {
        Gate::authorize('create', [Review::class, $villain]);

        $validated = $request->validate([
            'stars' => 'required|integer|between:1,5',
            'content' => 'nullable|string|max:1000',
        ]);

        $review = $this->ownReview($request, $villain) ?? new Review(['villain_id' => $villain->id]);
        $review->user_id = $request->user()->id;
        $review->rating_id = Rating::where('value', $validated['stars'])->firstOrFail()->id;
        $review->content = $validated['content'] ?? null;
        $review->save();

        return (new ReviewResource($review->load('rating', 'user')))
            ->response()
            ->setStatusCode($review->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK);
    }

    /**
     * Delete the account's review of the villain, or answer 404 if there is
     * none.
     */
    public function destroy(Request $request, Villain $villain): Response
    {
        $review = $this->ownReview($request, $villain);
        abort_unless($review, Response::HTTP_NOT_FOUND, __('You have not reviewed this villain.'));

        $review->delete();

        return response()->noContent();
    }

    /**
     * The account's review of the villain, with what ReviewResource shows.
     */
    private function ownReview(Request $request, Villain $villain): ?Review
    {
        return $request->user()->reviews()
            ->where('villain_id', $villain->id)
            ->with('rating', 'user')
            ->first();
    }
}
