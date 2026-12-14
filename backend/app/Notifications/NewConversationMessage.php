<?php

namespace App\Notifications;

use App\Models\ConversationMessage;
use App\Models\User;
use App\Support\FrontendUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

/**
 * Tells one side of a conversation that the other wrote: the villain's owner
 * when a client writes, the client when the villain answers. The link opens
 * the conversation in the dashboard or in the account pages.
 *
 * Sent in the background; the queued job is encrypted because it holds the
 * recipient's address and the start of the message.
 */
class NewConversationMessage extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    /**
     * Attempts before the job fails: a mail provider down for a moment does
     * not lose the email.
     */
    public $tries = 3;

    /**
     * Seconds to wait before the second and the third attempt.
     *
     * @var array<int, int>
     */
    public $backoff = [10, 60];

    public function __construct(public ConversationMessage $message) {}

    /**
     * Sent by email only.
     *
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Names the sender and quotes the first 300 characters of the message.
     * The sender may be gone by the time the queued job runs (a deleted
     * account, a hidden villain): the email then names nobody.
     */
    public function toMail(User $notifiable): MailMessage
    {
        $conversation = $this->message->conversation;

        [$sender, $link] = $this->message->from_villain
            ? [$conversation->villain?->name, "account/conversations/{$conversation->id}"]
            : [$conversation->user?->name, "dashboard/conversations/{$conversation->id}"];

        return (new MailMessage)
            ->subject($sender === null ? __('New message on Villfind') : __('New message from :name', ['name' => $sender]))
            ->greeting($sender === null ? __('You have a new message') : __(':name wrote to you', ['name' => $sender]))
            ->line(Str::limit($this->message->body, 300))
            ->action(__('Read and reply'), FrontendUrl::to($link))
            ->salutation(__('The Villfind crew'));
    }
}
