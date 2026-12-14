<?php

namespace App\Http\Resources\Dashboard;

use App\Models\Sponsorship;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A sponsorship plan on sale. The price is a string with two decimals, as
 * money is never a float.
 *
 * @mixin Sponsorship
 */
class SponsorshipPlanResource extends JsonResource
{
    /**
     * The plan, its price and how many hours it lasts.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'price' => number_format((float) $this->price, 2, '.', ''),
            'currency' => Sponsorship::currency(),
            'hours' => $this->hours,
            'description' => $this->description,
        ];
    }
}
