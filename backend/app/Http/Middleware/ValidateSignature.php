<?php

namespace App\Http\Middleware;

use Illuminate\Routing\Middleware\ValidateSignature as Middleware;

/**
 * Checks the signature of the links in the verification and email change
 * emails ("signed" in the routes): an altered or expired link answers 403.
 */
class ValidateSignature extends Middleware
{
    /**
     * Query parameters left out of the signature: none, so nothing can be
     * added to a signed link.
     *
     * @var array<int, string>
     */
    protected $except = [
    ];
}
