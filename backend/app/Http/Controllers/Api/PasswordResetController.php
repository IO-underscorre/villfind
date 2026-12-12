<?php

namespace App\Http\Controllers\Api;

use App\Actions\ResetUserPassword;
use App\Actions\SendPasswordResetLink;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

/**
 * Password reset for the SPA: ask for a link, then choose a new password.
 */
class PasswordResetController extends Controller
{
    /**
     * Email a reset link. The answer never says whether the account exists.
     */
    public function sendLink(Request $request, SendPasswordResetLink $sendPasswordResetLink): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        return response()->json(['message' => $sendPasswordResetLink->handle($validated['email'])]);
    }

    /**
     * Set the new password. The user logs in afterwards with it.
     *
     * @throws ValidationException
     */
    public function reset(ResetPasswordRequest $request, ResetUserPassword $resetUserPassword): JsonResponse
    {
        $status = $resetUserPassword->handle(
            $request->only('email', 'password', 'password_confirmation', 'token')
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __($status)]);
        }

        return response()->json(['message' => __($status)]);
    }
}
