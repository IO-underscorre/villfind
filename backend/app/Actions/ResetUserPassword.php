<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Sets a new password from the token of a reset link. The token works once,
 * and only for the address it was sent to.
 */
class ResetUserPassword
{
    /**
     * @param  array{email: string, password: string, password_confirmation?: string, token: string}  $credentials
     * @return string the broker status: Password::PASSWORD_RESET on success
     */
    public function handle(array $credentials): string
    {
        $status = Password::reset($credentials, function (User $user, string $password) {
            // A new remember token ends the "remember me" logins of other devices
            $user->forceFill([
                'password' => Hash::make($password),
                'remember_token' => Str::random(60),
            ])->save();

            event(new PasswordReset($user));
        });

        // "No user with that address" would tell who is registered: an unknown
        // address gets the same answer as a wrong token
        return $status === Password::INVALID_USER ? Password::INVALID_TOKEN : $status;
    }
}
