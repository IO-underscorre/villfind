<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\ConfirmNewEmailAddress;
use App\Notifications\EmailAlreadyRegistered;
use Illuminate\Support\Facades\Notification;

/**
 * Starts moving an account to another address.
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
        // The locale column is never null, so a value means the address is taken
        $ownerLocale = User::withTrashed()->where('email', $email)->value('locale');

        // Written in the language of whoever reads it: the account that owns
        // the address, or the user who asked for the link
        $notification = $ownerLocale !== null
            ? (new EmailAlreadyRegistered)->locale($ownerLocale)
            : (new ConfirmNewEmailAddress($user, $email))->locale($user->preferredLocale());

        Notification::route('mail', $email)->notify($notification);
    }
}
