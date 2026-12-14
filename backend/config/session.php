<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Session Driver
    |--------------------------------------------------------------------------
    |
    | Where sessions are kept: files in storage/framework/sessions ("file" in
    | .env.example), arrays in the tests. With more than one server, use a
    | shared store ("database", "redis").
    |
    */

    'driver' => env('SESSION_DRIVER', 'file'),

    /*
    |--------------------------------------------------------------------------
    | Session Lifetime
    |--------------------------------------------------------------------------
    |
    | A session ends after SESSION_LIFETIME minutes without requests (120 by
    | default), not when the browser closes.
    |
    */

    'lifetime' => env('SESSION_LIFETIME', 120),

    'expire_on_close' => false,

    /*
    |--------------------------------------------------------------------------
    | Session Encryption
    |--------------------------------------------------------------------------
    |
    | The session's data is stored unencrypted on the server: it holds the
    | account's id, the CSRF token and little else, nothing secret.
    |
    */

    'encrypt' => false,

    /*
    |--------------------------------------------------------------------------
    | Session File Location
    |--------------------------------------------------------------------------
    |
    | The folder of the "file" driver.
    |
    */

    'files' => storage_path('framework/sessions'),

    /*
    |--------------------------------------------------------------------------
    | Session Database Connection
    |--------------------------------------------------------------------------
    |
    | The connection of the "database" and "redis" drivers; null for the default.
    |
    */

    'connection' => env('SESSION_CONNECTION'),

    /*
    |--------------------------------------------------------------------------
    | Session Database Table
    |--------------------------------------------------------------------------
    |
    | The table of the "database" driver, which no migration creates yet.
    |
    */

    'table' => 'sessions',

    /*
    |--------------------------------------------------------------------------
    | Session Cache Store
    |--------------------------------------------------------------------------
    |
    | The cache store of the cache-backed drivers.
    |
    */

    'store' => env('SESSION_STORE'),

    /*
    |--------------------------------------------------------------------------
    | Session Sweeping Lottery
    |--------------------------------------------------------------------------
    |
    | Two requests in a hundred remove the expired session files.
    |
    */

    'lottery' => [2, 100],

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Name
    |--------------------------------------------------------------------------
    |
    | "villfind_session", from APP_NAME.
    |
    */

    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug(env('APP_NAME', 'laravel'), '_').'_session'
    ),

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Path
    |--------------------------------------------------------------------------
    |
    | The cookie is sent to every path of the backend.
    |
    */

    'path' => '/',

    /*
    |--------------------------------------------------------------------------
    | Session Cookie Domain
    |--------------------------------------------------------------------------
    |
    | Empty for the same-domain deployment. With the SPA and the API on
    | subdomains, the parent domain with a leading dot (".example.com"), so both
    | share the cookie (docs/DEPLOYMENT.md).
    |
    */

    'domain' => env('SESSION_DOMAIN'),

    /*
    |--------------------------------------------------------------------------
    | HTTPS Only Cookies
    |--------------------------------------------------------------------------
    |
    | SESSION_SECURE_COOKIE=true on an HTTPS server: the browser then never
    | sends the cookie over plain HTTP.
    |
    */

    'secure' => env('SESSION_SECURE_COOKIE'),

    /*
    |--------------------------------------------------------------------------
    | HTTP Access Only
    |--------------------------------------------------------------------------
    |
    | The site's JavaScript cannot read the session cookie, so a script injected
    | into a page cannot steal the session.
    |
    */

    'http_only' => true,

    /*
    |--------------------------------------------------------------------------
    | Same-Site Cookies
    |--------------------------------------------------------------------------
    |
    | "lax": the cookie is not sent with requests that other sites start, which
    | blocks cross-site request forgery along with the CSRF token. Subdomains of
    | one domain count as the same site, so both deployments work.
    |
    */

    'same_site' => 'lax',

    /*
    |--------------------------------------------------------------------------
    | Session Serialization
    |--------------------------------------------------------------------------
    |
    | The session's data is stored as JSON, not PHP serialization: even with a
    | leaked APP_KEY, a forged session cannot build PHP objects.
    |
    */

    'serialization' => 'json',

];
