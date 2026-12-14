<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery as Middleware;

/**
 * Checks the CSRF token (the X-XSRF-TOKEN header the SPA copies from its
 * cookie) on requests that change state, in the web group and, through
 * Sanctum (config/sanctum.php), on the SPA's session routes.
 */
class PreventRequestForgery extends Middleware
{
    /**
     * Paths exempt from the check: none. Stripe's webhook is in the stateless
     * api group, and proves itself with its signature instead.
     *
     * @var array<int, string>
     */
    protected $except = [
    ];
}
