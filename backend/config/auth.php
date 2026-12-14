<?php

use App\Models\User;

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Defaults
    |--------------------------------------------------------------------------
    |
    | The guard of Auth:: calls that name none, and the password reset settings
    | below.
    |
    */

    'defaults' => [
        'guard' => 'web',
        'passwords' => 'users',
    ],

    /*
    |--------------------------------------------------------------------------
    | Authentication Guards
    |--------------------------------------------------------------------------
    |
    | The only guard: the account is kept in the session. The SPA signs in with
    | it, and Sanctum's "auth:sanctum" checks it on the API (see
    | config/sanctum.php).
    |
    */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Providers
    |--------------------------------------------------------------------------
    |
    | Accounts are User models, so deleted (soft deleted) ones cannot sign in.
    |
    */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => User::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Resetting Passwords
    |--------------------------------------------------------------------------
    |
    | A reset link works for 60 minutes, and a new one can be asked for an
    | address once a minute. The tokens are stored hashed.
    |
    */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => 'password_reset_tokens',
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Password Confirmation Timeout
    |--------------------------------------------------------------------------
    |
    | How long a password confirmation lasts, in seconds. Unused: the actions
    | that need the password (email, password, account deletion) ask for it
    | every time.
    |
    */

    'password_timeout' => 10800,

];
