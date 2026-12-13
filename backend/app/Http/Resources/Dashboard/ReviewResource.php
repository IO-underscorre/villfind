<?php

namespace App\Http\Resources\Dashboard;

use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A review of the user's villain, as the dashboard shows it. Every field is
 * listed on purpose (see UserResource).
 *
 * @mixin Review
 */
class ReviewResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'stars' => $this->rating->value,
            'content' => $this->content,
            'posted_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
