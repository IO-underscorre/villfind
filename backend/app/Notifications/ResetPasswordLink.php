<?php

namespace App\Notifications;

use App\Enums\Frontend;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The email with the link that resets a password. Like VerifyEmailAddress, the
 * link leads to the front end the request came from.
 *
 * Sent in the background; the queued job is encrypted because it holds the
 * reset token, which the database otherwise stores only hashed.
 */
class ResetPasswordLink extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    // A provider that is down for a moment does not lose the email
    public $tries = 3;

    public $backoff = [10, 60];

    public function __construct(#[\SensitiveParameter] $token, public Frontend $frontend = Frontend::Blade)
    {
        parent::__construct($token);
    }

    protected function buildMailMessage($url): MailMessage
    {
        $expire = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('Reset your password')
            ->greeting('Lost your secret code?')
            ->line('Someone asked to reset the password of your Villfind account. If it was you, choose a new one:')
            ->action('Choose a new password', $url)
            ->line("The link expires in {$expire} minutes and works only once.")
            ->line('If you did not ask for it, ignore this email: your password stays the same.')
            ->salutation('The Villfind crew');
    }

    protected function resetUrl($notifiable): string
    {
        if ($this->frontend === Frontend::Blade) {
            return parent::resetUrl($notifiable);
        }

        return Frontend::spaUrl('account/reset-password/'.$this->token.'?'.http_build_query([
            'email' => $notifiable->getEmailForPasswordReset(),
        ]));
    }
}
