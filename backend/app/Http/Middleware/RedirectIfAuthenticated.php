<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps signed-in accounts out of the guest routes ("guest"): login,
 * registration and the password reset.
 */
class RedirectIfAuthenticated
{
    /**
     * Answers 409 to a signed-in account, a status the front end can act on,
     * instead of Laravel's redirect to a page.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                return response()->json(['message' => __('Already authenticated.')], Response::HTTP_CONFLICT);
            }
        }

        return $next($request);
    }
}
