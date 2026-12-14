<?php

namespace App\Http\Resources\Admin;

use App\Models\Sponsorship;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * A sponsorship bought by a villain, as the admin area lists it: a row of
 * sponsorship_villain joined with its villain and plan (see
 * Admin\SponsorshipController). Every field is listed on purpose.
 *
 * @property object $resource
 */
class SponsorshipOrderResource extends JsonResource
{
    /**
     * The order, its villain, plan and price, and whether it is still running.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $expiresAt = Carbon::parse($this->resource->expiration_date);

        return [
            'id' => $this->resource->id,
            // Null for an order whose villain was deleted for good
            'villain' => $this->resource->villain_id === null ? null : [
                'id' => $this->resource->villain_id,
                'name' => $this->resource->villain_name,
                'slug' => $this->resource->villain_slug,
                'hidden' => $this->resource->villain_deleted_at !== null,
            ],
            // Null for an order without a plan
            'plan' => $this->resource->plan,
            // What was paid, which stays when the plan's price changes
            'price' => number_format((float) $this->resource->purchase_price, 2, '.', ''),
            'currency' => Sponsorship::currency(),
            'transaction_id' => $this->resource->transaction_id,
            'purchased_at' => Carbon::parse($this->resource->created_at)->toIso8601String(),
            'expires_at' => $expiresAt->toIso8601String(),
            'active' => $expiresAt->isFuture(),
        ];
    }
}
