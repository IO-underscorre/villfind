<?php

use App\Http\Middleware\EncryptCookies;
use App\Http\Middleware\PreventRequestForgery;
use Laravel\Sanctum\Http\Middleware\AuthenticateSession;
use Laravel\Sanctum\Sanctum;

return [

    /*
    |--------------------------------------------------------------------------
    | Stateful Domains
    |--------------------------------------------------------------------------
    |
    | The hosts whose requests get the session cookie and CSRF protection of the
    | SPA's routes. A request whose Origin or Referer is on another host is
    | treated as stateless, so "auth:sanctum" answers 401 to it.
    | SANCTUM_STATEFUL_DOMAINS replaces the whole list; left empty, as in
    | .env.example, it changes nothing.
    |
    */

    // The SPA runs on FRONTEND_URL, so its host (with the port, if any) is
    // stateful too: in development localhost:5174, behind the Vite proxy.
    'stateful' => explode(',', env('SANCTUM_STATEFUL_DOMAINS') ?: sprintf(
        '%s%s%s',
        'localhost,localhost:3000,127.0.0.1,127.0.0.1:8000,::1',
        Sanctum::currentApplicationUrlWithPort(),
        (function (?string $url): string {
            $parts = parse_url((string) $url);

            return isset($parts['host'])
                ? ','.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '')
                : '';
        })(env('FRONTEND_URL', 'http://localhost:5174'))
    )),

    /*
    |--------------------------------------------------------------------------
    | Sanctum Guards
    |--------------------------------------------------------------------------
    |
    | "auth:sanctum" looks for the account in the session of the "web" guard
    | (config/auth.php).
    |
    */

    'guard' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Expiration Minutes
    |--------------------------------------------------------------------------
    |
    | For API tokens, which nothing issues. Sessions last as config/session.php
    | says.
    |
    */

    'expiration' => null,

    /*
    |--------------------------------------------------------------------------
    | Sanctum Middleware
    |--------------------------------------------------------------------------
    |
    | What Sanctum runs on the SPA's requests: the application's own cookie
    | encryption and CSRF check (see App\Http\Middleware), and Sanctum's check
    | that the session's password hash is still current, so changing the
    | password signs out other sessions.
    |
    */

    'middleware' => [
        'authenticate_session' => AuthenticateSession::class,
        'encrypt_cookies' => EncryptCookies::class,
        'validate_csrf_token' => PreventRequestForgery::class,
    ],

];
