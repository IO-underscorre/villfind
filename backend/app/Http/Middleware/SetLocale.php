<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers in the language the SPA asks for with Accept-Language, among the
 * supported ones (config('app.supported_locales')): validation messages and
 * the API's own messages. Without a supported one, the first is used.
 */
class SetLocale
{
    /**
     * Sets the application's language for the request, and names it in the
     * answer's Content-Language header.
     */
    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale($request->getPreferredLanguage(config('app.supported_locales')));

        $response = $next($request);
        $response->headers->set('Content-Language', App::getLocale());

        return $response;
    }
}
