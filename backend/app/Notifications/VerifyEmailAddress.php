<?php

namespace App\Notifications;

use App\Support\FrontendUrl;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

/**
 * The email with the link that verifies an address. The link opens a page of
 * the front end, which posts its id, hash and signature to the API.
 *
 * Sent in the background; the queued job is encrypted because it holds the
 * user's address.
 */
class VerifyEmailAddress extends VerifyEmail implements ShouldBeEncrypted, ShouldQueue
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
     * The email around the link, in the account's language.
     */
    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject(__('Confirm your email address'))
            ->greeting(__('Welcome to the dark side!'))
            ->line(__('Your account is almost ready. Confirm that this address is yours to write to villains, review them and open your dashboard.'))
            ->action(__('Confirm email address'), $url)
            ->line(__('The link expires in :minutes minutes.', ['minutes' => Config::get('auth.verification.expire', 60)]))
            ->line(__('If you did not create an account on Villfind, ignore this email: nothing happens without the confirmation.'))
            ->salutation(__('The Villfind crew'));
    }

    /**
     * The front end's verification page, with the API route's signature in
     * its query. The hash of the address binds the link to it.
     */
    protected function verificationUrl($notifiable): string
    {
        $id = $notifiable->getKey();
        $hash = sha1($notifiable->getEmailForVerification());

        // Relative signature: it covers the path and the query, not the host,
        // so it stays valid behind the Vite proxy or a reverse proxy
        $signedPath = URL::temporarySignedRoute(
            'api.verification.verify',
            Carbon::now()->addMinutes(Config::get('auth.verification.expire', 60)),
            ['id' => $id, 'hash' => $hash],
            absolute: false,
        );

        return FrontendUrl::to("account/verify-email/{$id}/{$hash}?".parse_url($signedPath, PHP_URL_QUERY));
    }
}
