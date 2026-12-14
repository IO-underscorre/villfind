<?php

namespace App\Http\Resources\Dashboard;

use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A message sent to the user's villain through the contact form, as the
 * dashboard shows it. Every field is listed on purpose (see UserResource).
 *
 * @mixin Message
 */
class MessageResource extends JsonResource
{
    /**
     * The sender's name and contacts, and the text.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'content' => $this->content,
            'sent_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
