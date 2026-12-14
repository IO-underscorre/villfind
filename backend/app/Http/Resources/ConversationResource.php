<?php

namespace App\Http\Resources;

use App\Models\Conversation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A conversation as both sides see it: the client's account pages and the
 * villain's dashboard. Every field is listed on purpose (see UserResource):
 * the client shows only its name, never its email.
 *
 * The lists load latestMessage and unread_count (Conversation::withUnreadFor),
 * the conversation's page loads its messages.
 *
 * @mixin Conversation
 */
class ConversationResource extends JsonResource
{
    /**
     * Both sides, whether it is still open, and whichever of the unread count,
     * last message and messages were loaded.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $villain = $this->villain;

        return [
            'id' => $this->id,
            // Null once the villain is hidden
            'villain' => $villain ? [
                'id' => $villain->id,
                'name' => $villain->name,
                'slug' => $villain->slug,
                'image_url' => $villain->image_url,
            ] : null,
            // Null once the account is deleted
            'client' => $this->user ? ['name' => $this->user->name] : null,
            // Whether a reply can still reach the other side
            'open' => $this->isOpen(),
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'unread' => $this->whenCounted('unread_count'),
            'last_message' => $this->whenLoaded('latestMessage', fn () => new ConversationMessageResource($this->latestMessage)),
            'messages' => ConversationMessageResource::collection($this->whenLoaded('messages')),
        ];
    }
}
