<?php

namespace App\Notifications;

use App\Support\FrontendUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent instead of the confirmation link when someone asks to move their
 * account to an address that already has one (see RequestEmailChange). The
 * person asking is not told, so nobody can find out who is registered; the
 * owner of the address is, and nothing changes.
 *
 * Sent in the background; the queued job is encrypted because it holds the
 * address.
 */
class EmailAlreadyRegistered extends Notification implements ShouldBeEncrypted, ShouldQueue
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

    /**
     * Sent by email only.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Written in the language of the account that owns the address.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('This address already has an account'))
            ->greeting(__('You are already one of us'))
            ->line(__('Someone asked to move a Villfind account to this address, but it already has an account of its own. Nothing changed.'))
            ->line(__('If it was you, sign in with this address instead. Forgot its password? Choose a new one.'))
            ->action(__('Reset your password'), FrontendUrl::to('account/forgot-password'))
            ->line(__('If you did not ask for this, ignore this email.'))
            ->salutation(__('The Villfind crew'));
    }
}
