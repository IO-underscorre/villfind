<?php

namespace App\Actions;

use App\Functions\Helper;
use App\Models\User;
use App\Models\Villain;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Registers a new account together with its villain, from the validated fields
 * of a RegisterVillainRequest. The account takes the villain's name.
 */
class RegisterVillain
{
    /**
     * Creates the account and its villain together, or neither, then fires
     * Registered, which sends the verification link.
     *
     * @param  array{name: string, email: string, password: string, universe_id: int|string, skills: array<int|string>}  $data
     */
    public function handle(array $data): User
    {
        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
            ]);

            $villain = new Villain([
                'name' => $data['name'],
                'slug' => Helper::generateSlug($data['name'], Villain::class),
                'universe_id' => $data['universe_id'],
            ]);
            $villain->user_id = $user->id;
            $villain->save();
            $villain->skills()->sync($data['skills']);

            return $user;
        });

        event(new Registered($user));

        return $user;
    }
}
