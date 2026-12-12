<?php

namespace App\Http\Controllers\Api;

use App\Actions\DeleteUserAccount;
use App\Actions\UpdateUserPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DeleteAccountRequest;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * The logged-in user's own account settings in the SPA. Every action works on
 * the user of the session, never on an id taken from the request.
 */
class AccountController extends Controller
{
    /**
     * Change the password. The session stays logged in, with a new id.
     */
    public function updatePassword(UpdatePasswordRequest $request, UpdateUserPassword $updateUserPassword): Response
    {
        $updateUserPassword->handle($request->user(), $request->validated('password'));

        $request->session()->regenerate();

        return response()->noContent();
    }

    /**
     * Delete the account, then end the session as a logout does.
     */
    public function destroy(DeleteAccountRequest $request, DeleteUserAccount $deleteUserAccount): Response
    {
        $user = $request->user();

        Auth::guard('web')->logout();

        $deleteUserAccount->handle($user);

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
