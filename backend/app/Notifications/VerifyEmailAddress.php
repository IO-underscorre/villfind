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

    // A provider that is down for a moment does not lose the email
    public $tries = 3;

    public $backoff = [10, 60];

    protected function buildMailMessage($url): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirm your email address')
            ->greeting('Welcome to the dark side!')
            ->line('Your villain is almost ready to be hired. Confirm that this address is yours to open your dashboard.')
            ->action('Confirm email address', $url)
            ->line('The link expires in '.Config::get('auth.verification.expire', 60).' minutes.')
            ->line('If you did not create an account on Villfind, ignore this email: nothing happens without the confirmation.')
            ->salutation('The Villfind crew');
    }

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
