<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\FrontendUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the owner that the password of their account changed, so a change
 * they did not make does not go unnoticed. The link leads to the "forgot
 * password" page: a reset ends every session of whoever changed it.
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
            ->subject(__('Your password was changed'))
            ->greeting(__('Your password was changed'))
            ->line(__('The password of your Villfind account was just changed. If it was you, there is nothing else to do.'))
            ->line(__('If it was not you, someone may know your password: reset it now. A reset signs everyone else out.'))
            ->action(__('Reset your password'), FrontendUrl::to('account/forgot-password'))
            ->salutation(__('The Villfind crew'));
    }
}
