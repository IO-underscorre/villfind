<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * The authenticated user as the SPA sees it.
 *
 * Every field is listed on purpose: a new column on users or villains never
 * reaches the browser unless it is added here (no password, tokens, owner ids
 * or soft-delete dates).
 *
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * The account, its address and role, and its villain, if any.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $villain = $this->villain;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'locale' => $this->locale,
            'email' => $this->email,
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'is_admin' => $this->is_admin,
            // The address the user asked to move to, until confirmed
            'pending_email' => $this->pending_email,
            // The SPA explains why the dashboard is closed
            'villain_hidden' => ! $villain && $this->villainHiddenByAdmin(),
            'villain' => $villain ? [
                'id' => $villain->id,
                'name' => $villain->name,
                'slug' => $villain->slug,
                'image_url' => $villain->image_url,
            ] : null,
        ];
    }
}
