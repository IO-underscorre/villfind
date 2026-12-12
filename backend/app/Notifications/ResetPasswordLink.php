<?php

namespace App\Notifications;

use App\Enums\Frontend;
use Illuminate\Auth\Notifications\ResetPassword;

/**
 * The email with the link that resets a password. Like VerifyEmailAddress, the
 * link leads to the front end the request came from.
 */
class ResetPasswordLink extends ResetPassword
{
    public function __construct(#[\SensitiveParameter] $token, public Frontend $frontend = Frontend::Blade)
    {
        parent::__construct($token);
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
