<?php

namespace App\Http\Controllers\Api;

use App\Actions\UpdateUserPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use Illuminate\Http\Response;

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
}
