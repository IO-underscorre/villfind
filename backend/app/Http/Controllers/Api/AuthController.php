<?php

namespace App\Http\Controllers\Api;

use App\Actions\RegisterClient;
use App\Actions\RegisterVillain;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\RegisterVillainRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Cookie-based session authentication for the SPA (Sanctum). The SPA first
 * calls GET /sanctum/csrf-cookie, then sends the XSRF-TOKEN cookie back in
 * the X-XSRF-TOKEN header of every request that changes state.
 */
class AuthController extends Controller
{
    /**
     * Log in, with the rate limit of LoginRequest.
     */
    public function login(LoginRequest $request): UserResource
    {
        $request->authenticate();

        // A new session id after login prevents session fixation
        $request->session()->regenerate();

        return new UserResource($request->user()->load('villain'));
    }

    /**
     * Register a client account, then log it in.
     */
    public function register(RegisterRequest $request, RegisterClient $registerClient): JsonResponse
    {
        return $this->logInNewUser($request, $registerClient->handle($request->validated()));
    }

    /**
     * Register an account together with its villain, then log it in.
     */
    public function registerVillain(RegisterVillainRequest $request, RegisterVillain $registerVillain): JsonResponse
    {
        return $this->logInNewUser($request, $registerVillain->handle($request->validated()));
    }

    /**
     * Starts the new account's session, with a fresh id, and answers 201 with
     * the account.
     */
    private function logInNewUser(Request $request, User $user): JsonResponse
    {
        Auth::login($user);

        $request->session()->regenerate();

        return (new UserResource($user->load('villain')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    /**
     * The logged-in user and their villain.
     */
    public function user(Request $request): UserResource
    {
        return new UserResource($request->user()->load('villain'));
    }

    /**
     * End the session and rotate the CSRF token.
     */
    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
