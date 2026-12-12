<?php

namespace App\Actions;

use App\Functions\Helper;
use App\Models\User;
use App\Models\Villain;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Registers a new account: the user and their villain, created together from
 * the validated fields of a RegisterRequest. Used by the Blade registration
 * form and by the SPA registration endpoint.
 */
class RegisterVillain
{
    /**
     * @param  array{name: string, email: string, password: string, universe_id: int|string, skills: array<int|string>}  $data
     */
    public function handle(array $data): User
    {
        // User and villain are created together, or not at all
        $user = DB::transaction(function () use ($data) {
            $user = User::create([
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
