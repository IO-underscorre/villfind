<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\FrontendUrl;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;

/**
 * The email, sent to the new address, with the link that moves an account
 * there (see RequestEmailChange).
 *
 * The link always opens the SPA, whichever front end the change came from: the
 * page posts the signed id and hash to the API, and needs no login, so it can
 * be opened on any device. The hash binds the link to the address it was sent
 * to: a newer request, or a cancelled one, makes it invalid.
 *
 * Sent in the background; the queued job is encrypted because it holds the
 * addresses.
 */
class ConfirmNewEmailAddress extends Notification implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    // A provider that is down for a moment does not lose the email
    public $tries = 3;

    public $backoff = [10, 60];

    public int $userId;

    public function __construct(User $user, public string $email)
    {
        $this->userId = $user->getKey();
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = Config::get('auth.verification.expire', 60);

        return (new MailMessage)
            ->subject(__('Confirm your new email address'))
            ->greeting(__('A new address for your lair'))
            ->line(__('You asked to move your Villfind account to this address. Confirm it, and from then on you sign in with it.'))
            ->action(__('Confirm new address'), $this->confirmationUrl($minutes))
            ->line(__('The link expires in :minutes minutes. Until you open it, nothing changes: you keep signing in with your current address.', ['minutes' => $minutes]))
            ->line(__('If you did not ask for this, ignore this email.'))
            ->salutation(__('The Villfind crew'));
    }

    private function confirmationUrl(int $minutes): string
    {
        $hash = sha1($this->email);

        // Relative signature: it covers the path and the query, not the host,
        // so it stays valid behind the Vite proxy or a reverse proxy
        $signedPath = URL::temporarySignedRoute(
            'api.email.change.confirm',
            now()->addMinutes($minutes),
            ['id' => $this->userId, 'hash' => $hash],
            absolute: false,
        );

        return FrontendUrl::to("account/confirm-email/{$this->userId}/{$hash}?".parse_url($signedPath, PHP_URL_QUERY));
    }
}
