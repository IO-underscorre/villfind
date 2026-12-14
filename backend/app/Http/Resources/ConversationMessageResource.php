<?php

namespace App\Http\Resources;

use App\Models\ConversationMessage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A message of a conversation. Every field is listed on purpose (see
 * UserResource).
 *
 * @mixin ConversationMessage
 */
class ConversationMessageResource extends JsonResource
{
    /**
     * The text, which side wrote it, and when it was sent and read.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'from_villain' => $this->from_villain,
            'body' => $this->body,
            'sent_at' => $this->created_at?->toIso8601String(),
            'read_at' => $this->read_at?->toIso8601String(),
        ];
    }
}
