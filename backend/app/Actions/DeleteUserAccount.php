<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Deletes the account of the logged-in user, who is then signed out.
 *
 * Users and villains are soft deleted: the villain disappears from the
 * showcase with its account (see User::booted()), while its orders, messages
 * and reviews are kept.
 */
class DeleteUserAccount
{
    public function handle(User $user): void
    {
        // The account and its villain go away together, or not at all
        DB::transaction(fn () => $user->delete());
    }
}
