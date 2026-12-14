<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Email verification for the SPA: the link of the verification email, and
 * a new link on request. Reviews, conversations, the dashboard and the admin
 * area need a verified address.
 */
class EmailVerificationController extends Controller
{
    /**
     * Verify the address from the link of the email.
     *
     * The route checks the signature and its expiry. No login is needed: the
     * signed link reaches only that inbox, and proving access to the inbox is
     * the point of the check. The link can then be opened on any device.
     */
    public function verify(string $id, string $hash): JsonResponse
    {
        $user = User::find($id);

        // The hash binds the link to the address: a link sent before an email
        // change cannot verify the new address
        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return response()->json(['message' => __('This verification link is not valid.')], Response::HTTP_FORBIDDEN);
        }

        if ($user->hasVerifiedEmail()) {
            return response()->json(['status' => 'already-verified']);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return response()->json(['status' => 'verified']);
    }

    /**
     * Send a new link to the logged-in user.
     */
    public function send(Request $request): JsonResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['status' => 'already-verified']);
        }

        $request->user()->sendEmailVerificationNotification();

        return response()->json(['status' => 'verification-link-sent'], Response::HTTP_ACCEPTED);
    }
}
