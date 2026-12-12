<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\ConfirmNewEmailAddress;
use App\Notifications\EmailAlreadyRegistered;
use Illuminate\Support\Facades\Notification;

/**
 * Starts moving an account to another address. Used by the Blade profile and
 * the SPA.
 *
 * The email does not change yet: the new address waits in pending_email until
 * the link sent there is opened (ConfirmEmailChange). Until then the user
 * keeps signing in with the old one, so a typo cannot lock them out and a
 * stolen session cannot move the account without the new inbox.
 *
 * Asking again replaces the pending address and makes the older link invalid.
 */
class RequestEmailChange
{
    public function handle(User $user, string $email): void
    {
        $user->forceFill(['pending_email' => $email])->save();

        // An address that already has an account (deleted ones included, as
        // the unique index counts them) gets a notice instead of a link, and
        // the user sees the same answer: who is registered stays private
        $taken = User::withTrashed()->where('email', $email)->exists();

        Notification::route('mail', $email)->notify(
            $taken ? new EmailAlreadyRegistered : new ConfirmNewEmailAddress($user, $email)
        );
    }
}
