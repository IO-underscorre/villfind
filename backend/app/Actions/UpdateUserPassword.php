<?php

namespace App\Actions;

use App\Models\User;
use App\Notifications\PasswordChanged;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Sets a new password chosen by the logged-in user.
 *
 * Other sessions end on their next request (Sanctum's AuthenticateSession sees
 * that the password changed), and a new remember token ends the "remember me"
 * logins of other devices. The session that made the change stays open.
 */
class UpdateUserPassword
{
    /**
     * Saves the new password and emails the owner about it.
     */
    public function handle(User $user, #[\SensitiveParameter] string $password): void
    {
        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save();

        // The owner hears about it even when someone else made the change
        $user->notify(new PasswordChanged);
    }
}
