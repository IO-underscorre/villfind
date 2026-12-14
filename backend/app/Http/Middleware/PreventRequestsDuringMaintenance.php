<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance as Middleware;

/**
 * Answers 503 to every request while "php artisan down" is in effect.
 */
class PreventRequestsDuringMaintenance extends Middleware
{
    /**
     * Paths still served during maintenance: none.
     *
     * @var array<int, string>
     */
    protected $except = [
    ];
}
