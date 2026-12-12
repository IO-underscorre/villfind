<?php

namespace App\Http\Controllers\Api;

use App\Actions\RegisterVillain;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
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
     * Log in with the same rules and rate limit as the Blade login form.
     */
    public function login(LoginRequest $request): UserResource
    {
        $request->authenticate();

        // A new session id after login prevents session fixation
        $request->session()->regenerate();

        return new UserResource($request->user()->load('villain'));
    }

    /**
     * Register the user and their villain, then log them in.
     */
    public function register(RegisterRequest $request, RegisterVillain $registerVillain): JsonResponse
    {
        $user = $registerVillain->handle($request->validated());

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
