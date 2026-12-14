<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/**
 * A conversation between a client account and a villain: one per pair, with
 * messages from both sides. The contact form for visitors still sends the
 * one-off messages of Message.
 *
 * villain_id and user_id are set explicitly, never from request data.
 */
class Conversation extends Model
{
    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    /**
     * The villain; null once it is hidden (deleted, or its account deleted).
     */
    public function villain(): BelongsTo
    {
        return $this->belongsTo(Villain::class);
    }

    /**
     * The client; null once its account is deleted.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Oldest first, as a conversation reads.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class)->oldest()->oldest('id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ConversationMessage::class)->latestOfMany();
    }

    /**
     * Both sides are still there to read a reply.
     */
    public function isOpen(): bool
    {
        return $this->villain !== null && $this->user !== null;
    }

    /**
     * Add a message from one side and move the conversation to the top of
     * the lists.
     */
    public function addMessage(bool $fromVillain, string $body): ConversationMessage
    {
        return DB::transaction(function () use ($fromVillain, $body) {
            $message = $this->messages()->create([
                'from_villain' => $fromVillain,
                'body' => $body,
            ]);

            $this->forceFill(['last_message_at' => $message->created_at])->save();

            return $message;
        });
    }

    /**
     * Mark as read what the other side wrote, when one side opens it.
     */
    public function markReadBy(bool $villainSide): void
    {
        $this->messages()
            ->where('from_villain', ! $villainSide)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /**
     * Count, as unread_count, the messages one side has not read yet.
     */
    public function scopeWithUnreadFor(Builder $query, bool $villainSide): void
    {
        $query->withCount(['messages as unread_count' => fn (Builder $messages) => $messages
            ->where('from_villain', ! $villainSide)
            ->whereNull('read_at')]);
    }
}
