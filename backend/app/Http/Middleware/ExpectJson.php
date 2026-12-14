<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Makes every API request expect JSON, even when a client forgets the Accept
 * header. Middleware such as "verified" would otherwise redirect to a web
 * page, and the backend has none.
 */
class ExpectJson
{
    /**
     * Sets the Accept header to JSON, then lets the request through.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
