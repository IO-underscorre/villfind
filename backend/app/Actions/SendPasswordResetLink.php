<?php

namespace App\Actions;

use Illuminate\Support\Facades\Password;

/**
 * Sends a password reset link, if the address belongs to an account.
 *
 * The answer is the same whether the account exists or not, so the form
 * cannot be used to find out who is registered.
 */
class SendPasswordResetLink
{
    /**
     * The only answer, in English; it is translated when returned.
     */
    public const MESSAGE = 'If an account exists for this address, we have emailed a link to reset its password.';

    /**
     * Sends the link if the address has an account. Unknown addresses and
     * links asked again too soon (auth.passwords.users.throttle) are not
     * reported: either would tell an account exists.
     *
     * @return string the message to show, in the request's language
     */
    public function handle(string $email): string
    {
        Password::sendResetLink(['email' => $email]);

        return __(self::MESSAGE);
    }
}
