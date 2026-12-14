<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A message in a conversation, from the villain's side or the client's
 * (from_villain). read_at is set when the other side opens the conversation.
 */
class ConversationMessage extends Model
{
    /**
     * Filled by Conversation::addMessage(), never from a request directly.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'from_villain',
        'body',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'from_villain' => 'boolean',
        'read_at' => 'datetime',
    ];

    /**
     * The conversation the message belongs to.
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
