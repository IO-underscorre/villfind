<?php

namespace App\Http\Resources\Admin;

use App\Models\Villain;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A villain as the admin area lists it, hidden or not, with its owner's
 * account so that an administrator can reach them. Every field is listed on
 * purpose (see UserResource).
 *
 * @mixin Villain
 */
class VillainResource extends JsonResource
{
    /**
     * The villain, its owner and whether and why it left the showcase.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'image_url' => $this->image_url,
            'owner' => $this->user ? [
                'name' => $this->user->name,
                'email' => $this->user->email,
                // A deleted account hides its villain with it
                'deleted' => $this->user->trashed(),
            ] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            // When it left the showcase, and whether an administrator hid it
            // (which can be undone) or its owner deleted it (which cannot)
            'hidden_at' => $this->deleted_at?->toIso8601String(),
            'hidden_by_admin' => $this->hidden_by_admin_at !== null,
        ];
    }
}
