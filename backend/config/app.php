<?php

use App\Providers\AppServiceProvider;
use App\Providers\EventServiceProvider;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\AuthServiceProvider;
use Illuminate\Auth\Passwords\PasswordResetServiceProvider;
use Illuminate\Broadcasting\BroadcastServiceProvider;
use Illuminate\Bus\BusServiceProvider;
use Illuminate\Cache\CacheServiceProvider;
use Illuminate\Cookie\CookieServiceProvider;
use Illuminate\Database\DatabaseServiceProvider;
use Illuminate\Encryption\EncryptionServiceProvider;
use Illuminate\Filesystem\FilesystemServiceProvider;
use Illuminate\Foundation\Providers\ConsoleSupportServiceProvider;
use Illuminate\Foundation\Providers\FoundationServiceProvider;
use Illuminate\Hashing\HashServiceProvider;
use Illuminate\Mail\MailServiceProvider;
use Illuminate\Notifications\NotificationServiceProvider;
use Illuminate\Pagination\PaginationServiceProvider;
use Illuminate\Pipeline\PipelineServiceProvider;
use Illuminate\Queue\QueueServiceProvider;
use Illuminate\Redis\RedisServiceProvider;
use Illuminate\Session\SessionServiceProvider;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\TranslationServiceProvider;
use Illuminate\Validation\ValidationServiceProvider;
use Illuminate\View\ViewServiceProvider;

return [

    /*
    |--------------------------------------------------------------------------
    | Application Name
    |--------------------------------------------------------------------------
    |
    | "Villfind": the sender's name and the signature of the emails.
    |
    */

    'name' => env('APP_NAME', 'Laravel'),

    /*
    |--------------------------------------------------------------------------
    | Application Environment
    |--------------------------------------------------------------------------
    |
    | "local" on a developer's machine, "testing" in the tests (phpunit.xml),
    | "production" on the server. Some checks run only in production, such as
    | the breached-password one of AppServiceProvider.
    |
    */

    'env' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Application Debug Mode
    |--------------------------------------------------------------------------
    |
    | Error answers carry the exception and its stack trace. Never on in
    | production: they show code and settings.
    |
    */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
    |--------------------------------------------------------------------------
    | Application URL
    |--------------------------------------------------------------------------
    |
    | The backend's own address: the public disk builds the media URLs from it,
    | and Artisan uses it for the URLs it generates.
    |
    */

    'url' => env('APP_URL', 'http://localhost'),

    // The site (frontend/): the root of the backend redirects there, and the
    // links in the emails lead there (see App\Support\FrontendUrl)
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5174'),

    // Reverse proxies in front of Laravel, whose X-Forwarded-* headers are trusted:
    // "*" when a proxy is the only way in, or a comma-separated list of IPs. Without
    // it, behind a proxy every visitor has the proxy's IP and shares its rate limits.
    // Empty when browsers reach Laravel directly (docs/DEPLOYMENT.md).
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    // The root of asset() URLs, such as the logo of the emails: APP_URL unless
    // set. Never a bare "/": an email needs absolute URLs, as its reader's mail
    // client knows no host to resolve a path against
    'asset_url' => env('ASSET_URL'),

    /*
    |--------------------------------------------------------------------------
    | Application Timezone
    |--------------------------------------------------------------------------
    |
    | Dates are stored and computed in UTC. The API sends them in ISO 8601, and
    | the site shows them in the visitor's time zone.
    |
    */

    'timezone' => 'UTC',

    /*
    |--------------------------------------------------------------------------
    | Application Locale Configuration
    |--------------------------------------------------------------------------
    |
    | The language used when a request or an account names none.
    |
    */

    'locale' => 'en',

    /*
    |--------------------------------------------------------------------------
    | Application Fallback Locale
    |--------------------------------------------------------------------------
    |
    | The language of a text missing from the current one's files.
    |
    */

    'fallback_locale' => 'en',

    /*
    |--------------------------------------------------------------------------
    | Supported Locales
    |--------------------------------------------------------------------------
    |
    | The languages of the site, the API's messages and the emails, the
    | default first. Each one other than English has its files in lang/.
    |
    */

    'supported_locales' => ['en', 'it'],

    /*
    |--------------------------------------------------------------------------
    | Faker Locale
    |--------------------------------------------------------------------------
    |
    | The locale of the made-up names, addresses and phones of the seeders.
    |
    */

    'faker_locale' => 'en_US',

    /*
    |--------------------------------------------------------------------------
    | Encryption Key
    |--------------------------------------------------------------------------
    |
    | Encrypts the cookies and signs the links of the emails: a random key made
    | by "php artisan key:generate". Changing it signs everyone out and breaks
    | the links already sent.
    |
    */

    'key' => env('APP_KEY'),

    'cipher' => 'AES-256-CBC',

    /*
    |--------------------------------------------------------------------------
    | Maintenance Mode Driver
    |--------------------------------------------------------------------------
    |
    | Where "php artisan down" keeps its flag: a file, as there is one server.
    |
    */

    'maintenance' => [
        'driver' => 'file',
    ],

    /*
    |--------------------------------------------------------------------------
    | Autoloaded Service Providers
    |--------------------------------------------------------------------------
    |
    | The service providers loaded on every request: Laravel's, then the
    | application's. App\Providers\BroadcastServiceProvider stays out, as
    | Villfind broadcasts nothing.
    |
    */

    'providers' => [

        // Laravel
        AuthServiceProvider::class,
        BroadcastServiceProvider::class,
        BusServiceProvider::class,
        CacheServiceProvider::class,
        ConsoleSupportServiceProvider::class,
        CookieServiceProvider::class,
        DatabaseServiceProvider::class,
        EncryptionServiceProvider::class,
        FilesystemServiceProvider::class,
        FoundationServiceProvider::class,
        HashServiceProvider::class,
        MailServiceProvider::class,
        NotificationServiceProvider::class,
        PaginationServiceProvider::class,
        PipelineServiceProvider::class,
        QueueServiceProvider::class,
        RedisServiceProvider::class,
        PasswordResetServiceProvider::class,
        SessionServiceProvider::class,
        TranslationServiceProvider::class,
        ValidationServiceProvider::class,
        ViewServiceProvider::class,

        // The application
        AppServiceProvider::class,
        App\Providers\AuthServiceProvider::class,
        EventServiceProvider::class,
        RouteServiceProvider::class,

    ],

    /*
    |--------------------------------------------------------------------------
    | Class Aliases
    |--------------------------------------------------------------------------
    |
    | The facades' short names (Route, DB, …): Laravel's own only.
    |
    */

    'aliases' => Facade::defaultAliases()->merge([
    ])->toArray(),

];
