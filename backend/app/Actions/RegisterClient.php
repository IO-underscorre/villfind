<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Hash;

/**
 * Registers a client account, with no villain: once verified, it writes to
 * villains and reviews them, and it can create its own villain later from the
 * dashboard.
 */
class RegisterClient
{
    /**
     * Creates the account and fires Registered, which sends the verification
     * link.
     *
     * @param  array{name: string, email: string, password: string}  $data  validated by RegisterRequest
     */
    public function handle(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        event(new Registered($user));

        return $user;
    }
}
