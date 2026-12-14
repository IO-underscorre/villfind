<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A message in a conversation, from the villain's side or the client's.
 */
class ConversationMessage extends Model
{
    protected $fillable = [
        'from_villain',
        'body',
    ];

    protected $casts = [
        'from_villain' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
