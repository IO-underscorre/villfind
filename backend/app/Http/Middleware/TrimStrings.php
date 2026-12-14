<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TrimStrings as Middleware;

/**
 * Trims the spaces around every input string.
 */
class TrimStrings extends Middleware
{
    /**
     * Passwords are kept exactly as typed: a space is part of a password.
     *
     * @var array<int, string>
     */
    protected $except = [
        'current_password',
        'password',
        'password_confirmation',
    ];
}
