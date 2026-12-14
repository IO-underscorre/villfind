<?php

/*
|--------------------------------------------------------------------------
| Cross-Origin Resource Sharing (CORS)
|--------------------------------------------------------------------------
|
| Two deployments are supported (docs/DEPLOYMENT.md):
|
| - Same domain (default, and the Vite proxy in development): the SPA calls
|   the session API from its own origin, so CORS never carries cookies. Any
|   origin may read the public API, without credentials.
| - Subdomains (CORS_SUPPORTS_CREDENTIALS=true): the SPA on FRONTEND_URL calls
|   the API on another subdomain with its cookies. Only FRONTEND_URL is then
|   allowed: credentials with "*" would let any website act as a logged-in
|   user.
|
*/

$withCredentials = (bool) env('CORS_SUPPORTS_CREDENTIALS', false);

// An origin is scheme, host and port: no path, no trailing slash
$frontendOrigin = (function (string $url): string {
    $parts = parse_url($url);

    return ($parts['scheme'] ?? 'http').'://'.($parts['host'] ?? 'localhost')
        .(isset($parts['port']) ? ':'.$parts['port'] : '');
})((string) env('FRONTEND_URL', 'http://localhost:5174'));

return [

    // The API, the CSRF cookie route, and the media when Laravel serves them
    // (a web server that serves public/storage itself sends its own headers)
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'storage/*'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $withCredentials ? [$frontendOrigin] : ['*'],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    // Browsers ask again before every request that needs a preflight
    'max_age' => 0,

    'supports_credentials' => $withCredentials,

];
