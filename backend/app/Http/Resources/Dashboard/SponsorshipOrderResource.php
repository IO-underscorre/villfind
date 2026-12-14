<?php

namespace App\Http\Resources\Dashboard;

use App\Models\Sponsorship;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * A sponsorship the villain bought: a plan reached through
 * Villain::sponsorships(), whose pivot holds the purchase. The price is the
 * one paid, which stays even if the plan's price changes later.
 *
 * @mixin Sponsorship
 */
class SponsorshipOrderResource extends JsonResource
{
    /**
     * The purchase, from the pivot row, with the plan's name.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->pivot->id,
            'plan' => $this->name,
            'price' => number_format((float) $this->pivot->purchase_price, 2, '.', ''),
            'currency' => Sponsorship::currency(),
            'transaction_id' => $this->pivot->transaction_id,
            'purchased_at' => Carbon::parse($this->pivot->created_at)->toIso8601String(),
            'expires_at' => Carbon::parse($this->pivot->expiration_date)->toIso8601String(),
        ];
    }
}
