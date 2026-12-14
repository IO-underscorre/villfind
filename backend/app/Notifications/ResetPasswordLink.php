<?php

namespace App\Notifications;

use App\Support\FrontendUrl;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The email with the link that resets a password, on a page of the front end.
 *
 * Sent in the background; the queued job is encrypted because it holds the
 * reset token, which the database otherwise stores only hashed.
 */
class ResetPasswordLink extends ResetPassword implements ShouldBeEncrypted, ShouldQueue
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
     * @param  string  $token  the plain reset token, kept out of stack traces
     */
    public function __construct(#[\SensitiveParameter] $token)
    {
        parent::__construct($token);
    }

    /**
     * The email around the link, in the account's language; the expiry comes
     * from the password broker's settings.
     */
    protected function buildMailMessage($url): MailMessage
    {
        $expire = config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject(__('Reset your password'))
            ->greeting(__('Lost your secret code?'))
            ->line(__('Someone asked to reset the password of your Villfind account. If it was you, choose a new one:'))
            ->action(__('Choose a new password'), $url)
            ->line(__('The link expires in :minutes minutes and works only once.', ['minutes' => $expire]))
            ->line(__('If you did not ask for it, ignore this email: your password stays the same.'))
            ->salutation(__('The Villfind crew'));
    }

    /**
     * The front end's reset page, with the token in the path and the address
     * in the query, which the page sends back with the new password.
     */
    protected function resetUrl($notifiable): string
    {
        return FrontendUrl::to('account/reset-password/'.$this->token.'?'.http_build_query([
            'email' => $notifiable->getEmailForPasswordReset(),
        ]));
    }
}
