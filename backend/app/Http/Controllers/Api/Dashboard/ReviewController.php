<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Villain;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The reviews of the user's villain. They are read-only: a review is the
 * client's opinion, so the villain cannot delete it. Every query starts from
 * the villain, so another villain's review is a 404 (see EnsureUserHasVillain).
 */
class ReviewController extends Controller
{
    /** Reviews per page of the list. */
    private const PER_PAGE = 20;

    /**
     * Newest first, with a summary of all the reviews (not only the page's)
     * under "summary".
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $villain = $request->user()->villain;

        $reviews = $villain->reviews()
            ->with('rating', 'user')
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE);

        return ReviewResource::collection($reviews)->additional([
            'summary' => $this->summary($villain),
        ]);
    }

    /**
     * One review of the villain.
     */
    public function show(Request $request, int $review): ReviewResource
    {
        return new ReviewResource($request->user()->villain->reviews()->with('rating', 'user')->findOrFail($review));
    }

    /**
     * How many reviews there are, their average, and how many gave each number
     * of stars: always the five keys 1 to 5, zero when none did.
     *
     * @return array{count: int, average: float|null, stars: array<int, int>}
     */
    private function summary(Villain $villain): array
    {
        $counts = $villain->reviews()
            ->join('ratings', 'ratings.id', '=', 'rating_villain.rating_id')
            ->groupBy('ratings.value')
            ->selectRaw('ratings.value as stars, count(*) as total')
            ->pluck('total', 'stars');

        $stars = [];
        foreach (range(1, 5) as $value) {
            $stars[$value] = (int) ($counts[$value] ?? 0);
        }

        $count = array_sum($stars);
        $total = array_sum(array_map(fn (int $value, int $times) => $value * $times, array_keys($stars), $stars));

        return [
            'count' => $count,
            'average' => $count ? round($total / $count, 2) : null,
            'stars' => $stars,
        ];
    }
}
