<?php

namespace App\Actions;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Notifications\NewConversationMessage;

/**
 * Adds a message to a conversation and emails the other side about it: the
 * villain's owner when the client writes, the client when the villain does.
 */
class SendConversationMessage
{
    /**
     * Adds the message, then emails the other side if it is still there: a
     * closed conversation takes no reply, so the controllers do not get here
     * for one.
     *
     * @param  bool  $fromVillain  whether the villain's side wrote it
     */
    public function handle(Conversation $conversation, bool $fromVillain, string $body): ConversationMessage
    {
        $message = $conversation->addMessage($fromVillain, $body);

        $recipient = $fromVillain ? $conversation->user : $conversation->villain?->user;
        $recipient?->notify(new NewConversationMessage($message));

        return $message;
    }
}
