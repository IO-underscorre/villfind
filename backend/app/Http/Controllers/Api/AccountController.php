<?php

namespace App\Http\Controllers\Api;

use App\Actions\DeleteUserAccount;
use App\Actions\RequestEmailChange;
use App\Actions\UpdateUserPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\DeleteAccountRequest;
use App\Http\Requests\Auth\UpdateEmailRequest;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/**
 * The logged-in user's own account settings in the SPA. Every action works on
 * the user of the session, never on an id taken from the request.
 */
class AccountController extends Controller
{
    /**
     * Change the name the account shows on its reviews and conversations. A
     * villain's name is changed with the villain, in the dashboard.
     */
    public function updateName(Request $request): UserResource
    {
        $validated = $request->validate([
            'name' => 'required|string|min:2|max:100',
        ]);

        $request->user()->update(['name' => $validated['name']]);

        return new UserResource($request->user()->load('villain'));
    }

    /**
     * Change the language of the account's emails, which the site sets when
     * the user picks a language.
     */
    public function updateLocale(Request $request): UserResource
    {
        $validated = $request->validate([
            'locale' => ['required', Rule::in(config('app.supported_locales'))],
        ]);

        $request->user()->forceFill(['locale' => $validated['locale']])->save();

        return new UserResource($request->user()->load('villain'));
    }

    /**
     * Ask to move the account to another address. The email changes only when
     * the link sent there is opened; until then the user carries the address
     * as pending_email.
     */
    public function updateEmail(UpdateEmailRequest $request, RequestEmailChange $requestEmailChange): JsonResponse
    {
        $requestEmailChange->handle($request->user(), $request->validated('email'));

        return (new UserResource($request->user()->load('villain')))
            ->response()
            ->setStatusCode(Response::HTTP_ACCEPTED);
    }

    /**
     * Drop the pending address: its link stops working.
     */
    public function cancelEmailChange(Request $request): UserResource
    {
        $request->user()->forceFill(['pending_email' => null])->save();

        return new UserResource($request->user()->load('villain'));
    }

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
