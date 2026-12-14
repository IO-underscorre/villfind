<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;
use App\Models\Villain;

/**
 * Who may start a conversation. Reading and replying need no check here: each
 * side reaches only its own conversations, through User::conversations() or
 * Villain::conversations().
 */
class ConversationPolicy
{
    /**
     * Any account may write to a villain, except its owner. The routes
     * already require a verified address.
     */
    public function create(User $user, Villain $villain): bool
    {
        return $villain->user_id !== $user->id;
    }
}
