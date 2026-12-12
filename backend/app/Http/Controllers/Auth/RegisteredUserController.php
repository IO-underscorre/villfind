<?php

namespace App\Http\Controllers\Auth;

use App\Actions\RegisterVillain;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Skill;
use App\Models\Universe;
use App\Providers\RouteServiceProvider;
use Illuminate\Support\Facades\Auth;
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
    public function processForm(RegisterRequest $request, RegisterVillain $registerVillain)
    {
        $user = $registerVillain->handle($request->validated());

        Auth::login($user);

        return redirect(RouteServiceProvider::HOME);
    }
}
