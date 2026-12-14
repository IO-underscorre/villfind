<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

/**
 * A conversation between a client account and a villain: one per pair (a
 * unique index), with messages from both sides. Visitors without an account
 * use the contact form instead, whose one-off messages are Message.
 *
 * Nothing is mass assignable: villain_id and user_id are set explicitly,
 * never from a request. last_message_at orders the lists, newest first.
 */
class Conversation extends Model
{
    /**
     * @var array<string, string>
     */
    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    /**
     * The villain; null once it is gone (deleted by its owner or hidden by an
     * administrator, or its account deleted), as soft deleted models are.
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
     * The messages oldest first, as a conversation reads; the id breaks ties
     * between messages of the same second.
     */
    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class)->oldest()->oldest('id');
    }

    /**
     * The newest message, for the excerpt in the lists.
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(ConversationMessage::class)->latestOfMany();
    }

    /**
     * Whether both sides are still there to read a reply. A closed
     * conversation stays readable, without a reply box.
     */
    public function isOpen(): bool
    {
        return $this->villain !== null && $this->user !== null;
    }

    /**
     * Adds a message from one side and moves the conversation to the top of
     * the lists, both or neither.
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
     * Marks as read what the other side wrote, when one side opens the
     * conversation.
     *
     * @param  bool  $villainSide  whether the villain's side is reading
     */
    public function markReadBy(bool $villainSide): void
    {
        $this->messages()
            ->where('from_villain', ! $villainSide)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    /**
     * Adds unread_count: the messages from the other side that one side has
     * not opened yet.
     *
     * @param  bool  $villainSide  whether to count for the villain's side
     */
    public function scopeWithUnreadFor(Builder $query, bool $villainSide): void
    {
        $query->withCount(['messages as unread_count' => fn (Builder $messages) => $messages
            ->where('from_villain', ! $villainSide)
            ->whereNull('read_at')]);
    }
}
