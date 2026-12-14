<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\ReviewResource as PublicReviewResource;
use App\Models\Review;
use Illuminate\Http\Request;

/**
 * A review as the admin area lists it: as the showcase shows it, with the
 * villain it is about.
 *
 * @mixin Review
 */
class ReviewResource extends PublicReviewResource
{
    /**
     * The public review, with the villain's id, name, slug and whether it is
     * hidden; null if the villain no longer exists.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'villain' => $this->villain ? [
                'id' => $this->villain->id,
                'name' => $this->villain->name,
                'slug' => $this->villain->slug,
                'hidden' => $this->villain->trashed(),
            ] : null,
        ];
    }
}
