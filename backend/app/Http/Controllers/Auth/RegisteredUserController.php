<?php

namespace App\Http\Controllers\Auth;

use App\Functions\Helper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Skill;
use App\Models\Universe;
use App\Models\User;
use App\Models\Villain;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        $universes = Universe::orderBy('name')->get();
        $skills = Skill::orderBy('name')->get();

        return view('auth.register', compact('universes', 'skills'));
    }

    /**
     * Register the user and their villain from the registration form.
     */
    public function processForm(RegisterRequest $request)
    {
        // User and villain are created together, or not at all
        $user = DB::transaction(function () use ($request) {
            $user = User::create([
                'email' => $request->validated('email'),
                'password' => Hash::make($request->validated('password')),
            ]);

            $villain = new Villain([
                'name' => $request->validated('name'),
                'slug' => Helper::generateSlug($request->validated('name'), Villain::class),
                'universe_id' => $request->validated('universe_id'),
            ]);
            $villain->user_id = $user->id;
            $villain->save();
            $villain->skills()->sync($request->validated('skills'));

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect(RouteServiceProvider::HOME);
    }
}
