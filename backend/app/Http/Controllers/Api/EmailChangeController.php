<?php

namespace App\Http\Controllers\Api;

use App\Actions\ConfirmEmailChange;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * The link sent to a new address (see ConfirmNewEmailAddress).
 */
class EmailChangeController extends Controller
{
    /**
     * Move the account to its pending address.
     *
     * The route checks the signature and its expiry. No login is needed: the
     * signed link reaches only the new inbox, and proving access to it is the
     * point of the check.
     */
    public function confirm(string $id, string $hash, ConfirmEmailChange $confirmEmailChange): JsonResponse
    {
        $user = User::find($id);

        // The hash binds the link to the pending address: a link of an older
        // or cancelled request, or of a change already made, is not valid
        if (! $user?->pending_email || ! hash_equals(sha1($user->pending_email), $hash)) {
            return response()->json(['message' => __('This confirmation link is not valid.')], Response::HTTP_FORBIDDEN);
        }

        $confirmEmailChange->handle($user);

        return response()->json(['status' => 'email-changed']);
    }
}
