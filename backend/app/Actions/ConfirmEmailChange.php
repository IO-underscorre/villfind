<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\EmailAddressChanged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Moves an account to its pending address, once the link sent there has been
 * opened. The new address is verified by the same token, and the old one is
 * told about the change.
 */
class ConfirmEmailChange
{
    /**
     * Makes the pending address the account's own, already verified, and
     * tells the old address. The check and the change run under a lock, so
     * two accounts cannot end up with the same address.
     *
     * @throws ValidationException when another account took the address after
     *                             the request; the pending address is dropped
     */
    public function handle(User $user): void
    {
        $oldEmail = $user->email;
        $newEmail = $user->pending_email;

        $taken = DB::transaction(function () use ($user, $newEmail) {
            if (User::withTrashed()->where('email', $newEmail)->lockForUpdate()->exists()) {
                $user->forceFill(['pending_email' => null])->save();

                return true;
            }

            $user->forceFill([
                'email' => $newEmail,
                'pending_email' => null,
                // Opening the link proved access to the new inbox
                'email_verified_at' => now(),
            ])->save();

            return false;
        });

        if ($taken) {
            throw ValidationException::withMessages([
                'email' => __('This address now belongs to another account. Choose another one.'),
            ]);
        }

        // Sent to the old address: if someone else moved the account, its
        // owner still hears about it
        Notification::route('mail', $oldEmail)->notify((new EmailAddressChanged($newEmail))->locale($user->preferredLocale()));
    }
}
