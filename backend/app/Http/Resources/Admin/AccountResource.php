<?php

namespace App\Http\Resources\Admin;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An account as the admin area lists it, to grant or revoke the
 * administrator role. Every field is listed on purpose (see UserResource).
 *
 * @mixin User
 */
class AccountResource extends JsonResource
{
    /**
     * The account, its address and role, and the villain it owns, if any.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'verified' => $this->email_verified_at !== null,
            'is_admin' => $this->is_admin,
            'villain' => $this->villain ? ['name' => $this->villain->name, 'slug' => $this->villain->slug] : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
