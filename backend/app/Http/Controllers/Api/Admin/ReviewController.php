<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\ReviewResource;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * Moderating reviews: every review, newest first, which an administrator
 * removes for good when it breaks the rules.
 */
class ReviewController extends Controller
{
    /** Reviews per page of the list. */
    private const PER_PAGE = 20;

    /**
     * "search" matches the comment, the villain's name or the author's name.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $search = $request->validate([
            'search' => 'nullable|string|max:100',
        ])['search'] ?? null;

        $reviews = Review::query()
            ->with(['rating', 'user', 'villain' => fn ($query) => $query->withTrashed()])
            ->when($search, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('content', 'like', "%{$search}%")
                ->orWhere('full_name', 'like', "%{$search}%")
                ->orWhereHas('villain', fn (Builder $villain) => $villain->withTrashed()->where('name', 'like', "%{$search}%"))
                ->orWhereHas('user', fn (Builder $author) => $author->where('name', 'like', "%{$search}%"))))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE);

        return ReviewResource::collection($reviews);
    }

    /**
     * Delete the review for good: reviews have no soft delete.
     */
    public function destroy(int $review): Response
    {
        Review::findOrFail($review)->delete();

        return response()->noContent();
    }
}
