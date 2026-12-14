<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers the session API only for the first-party front end.
 *
 * Sanctum starts a session only for requests whose Origin or Referer is one of
 * the stateful domains (config/sanctum.php). Any other client gets a clear 403
 * here instead of a 500 from code that needs the session.
 */
class RequireFrontendSession
{
    /**
     * Answers 403 to a request without a session, or lets it through.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->hasSession()) {
            return response()->json([
                'message' => __('This endpoint only accepts requests from the Villfind front end.'),
            ], Response::HTTP_FORBIDDEN);
        }

        return $next($request);
    }
}
