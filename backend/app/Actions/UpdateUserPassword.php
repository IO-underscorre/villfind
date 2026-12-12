<?php

namespace App\Actions;

use App\Enums\Frontend;
use App\Models\User;
use App\Notifications\PasswordChanged;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Sets a new password chosen by the logged-in user. Used by the Blade profile
 * and the SPA.
 *
 * Other sessions end on their next request (the auth.session middleware sees
 * that the password changed), and a new remember token ends the "remember me"
 * logins of other devices. The session that made the change stays open.
 */
class UpdateUserPassword
{
    public function handle(User $user, #[\SensitiveParameter] string $password): void
    {
        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save();

        // The owner hears about it even when someone else made the change
        $user->notify(new PasswordChanged(Frontend::current()));
    }
}
