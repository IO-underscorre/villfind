<?php

namespace App\Actions;

use Illuminate\Support\Facades\Password;

/**
 * Sends a password reset link, if the address belongs to an account.
 *
 * The answer is the same whether the account exists or not, so the form
 * cannot be used to find out who is registered. Used by the Blade form and
 * the SPA.
 */
class SendPasswordResetLink
{
    public const MESSAGE = 'If an account exists for this address, we have emailed a link to reset its password.';

    public function handle(string $email): string
    {
        // Unknown addresses and links asked again too soon (auth.passwords.users.throttle)
        // are not reported: either would tell an account exists
        Password::sendResetLink(['email' => $email]);

        return self::MESSAGE;
    }
}
