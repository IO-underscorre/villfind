<?php

namespace App\Http\Controllers;

use App\Actions\DeleteUserAccount;
use App\Actions\RequestEmailChange;
use App\Http\Requests\Auth\DeleteAccountRequest;
use App\Http\Requests\Auth\UpdateEmailRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Ask to move the account to another address. The email changes only when
     * the link sent there is opened (see RequestEmailChange).
     */
    public function update(UpdateEmailRequest $request, RequestEmailChange $requestEmailChange): RedirectResponse
    {
        $requestEmailChange->handle($request->user(), $request->validated('email'));

        return Redirect::route('profile.edit')->with('status', 'email-change-requested');
    }

    /**
     * Drop the pending address: its link stops working.
     */
    public function cancelEmailChange(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['pending_email' => null])->save();

        return Redirect::route('profile.edit')->with('status', 'email-change-cancelled');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(DeleteAccountRequest $request, DeleteUserAccount $deleteUserAccount): RedirectResponse
    {
        $user = $request->user();

        Auth::logout();

        $deleteUserAccount->handle($user);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
