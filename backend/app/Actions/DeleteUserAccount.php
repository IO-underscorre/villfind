<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Deletes the account of the signed-in user.
 *
 * Users and villains are soft deleted: the villain disappears from the
 * showcase with its account (see User::booted()), while its orders, messages
 * and reviews are kept.
 */
class DeleteUserAccount
{
    /**
     * Soft deletes the account and its villain together, or neither. Signing
     * out is the caller's job, since it owns the session.
     */
    public function handle(User $user): void
    {
        DB::transaction(fn () => $user->delete());
    }
}
