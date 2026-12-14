<?php

namespace App\Http\Middleware;

use Illuminate\Cookie\Middleware\EncryptCookies as Middleware;

/**
 * Encrypts the cookies of the web group, and of the SPA's session routes
 * through Sanctum (config/sanctum.php).
 */
class EncryptCookies extends Middleware
{
    /**
     * Cookies left in clear: none.
     *
     * @var array<int, string>
     */
    protected $except = [
    ];
}
