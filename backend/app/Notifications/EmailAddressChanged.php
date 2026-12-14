<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Config;

/**
 * Tells the old address that its account moved to another one (see
 * ConfirmEmailChange), so a change its owner did not make does not go
 * unnoticed. The new address is shown masked: this inbox may no longer
 * belong to the account's owner.
 *
 * Sent in the background; the queued job is encrypted because it holds the
 * addresses.
 */
class EmailAddressChanged extends Notification implements ShouldBeEncrypted, ShouldQueue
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
     * @param  string  $newEmail  the address the account moved to, shown masked
     */
    public function __construct(public string $newEmail) {}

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
     * Written in the language of the account that moved.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Your email address was changed'))
            ->greeting(__('Your account has moved'))
            ->line(__('Your Villfind account now uses :email to sign in and receive emails. This address no longer does.', ['email' => self::mask($this->newEmail)]))
            ->line(__('If it was you, there is nothing else to do. If it was not, someone may have access to your account: write to us right away at :address.', ['address' => Config::get('mail.from.address')]))
            ->salutation(__('The Villfind crew'));
    }

    /**
     * Keeps the first letter and the domain: "doom@example.com" becomes
     * "d•••@example.com".
     */
    public static function mask(string $email): string
    {
        [$local, $domain] = explode('@', $email, 2) + [1 => ''];

        return mb_substr($local, 0, 1).'•••@'.$domain;
    }
}
