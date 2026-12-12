<?php

namespace App\Notifications;

use App\Enums\Frontend;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the owner that the password of their account changed, so a change
 * they did not make does not go unnoticed. The link leads to the "forgot
 * password" page of the front end the change came from: a reset ends every
 * session of whoever changed it.
 *
 * Sent in the background; the queued job is encrypted because it holds the
 * user's address.
 */
class PasswordChanged extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    // A provider that is down for a moment does not lose the email
    public $tries = 3;

    public $backoff = [10, 60];

    public function __construct(public Frontend $frontend = Frontend::Blade) {}

    /**
     * @return array<int, string>
     */
    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Your password was changed')
            ->greeting('Your password was changed')
            ->line('The password of your Villfind account was just changed. If it was you, there is nothing else to do.')
            ->line('If it was not you, someone may know your password: reset it now. A reset signs everyone else out.')
            ->action('Reset your password', $this->resetUrl())
            ->salutation('The Villfind crew');
    }

    private function resetUrl(): string
    {
        return $this->frontend === Frontend::Spa
            ? Frontend::spaUrl('account/forgot-password')
            : route('password.request');
    }
}
