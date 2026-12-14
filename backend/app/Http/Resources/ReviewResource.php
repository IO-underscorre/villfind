<?php

namespace App\Http\Resources;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A review as the showcase and the dashboard show it. Every field is listed
 * on purpose (see UserResource): no account ids or emails.
 *
 * @mixin Review
 */
class ReviewResource extends JsonResource
{
    /**
     * The author's name, the stars and the text, and when it was posted and
     * last edited (null if never).
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            // Null when the account was deleted
            'author' => $this->authorName(),
            // Written without an account, before reviews needed one
            'anonymous' => $this->isAnonymous(),
            'stars' => $this->rating->value,
            'content' => $this->content,
            'posted_at' => $this->created_at?->toIso8601String(),
            'edited_at' => $this->updated_at && $this->created_at && $this->updated_at->gt($this->created_at)
                ? $this->updated_at->toIso8601String()
                : null,
        ];
    }
}
