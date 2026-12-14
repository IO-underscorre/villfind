<?php

namespace App\Http\Middleware;

use App\Support\FrontendUrl;
use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

/**
 * Lets only signed-in accounts through ("auth:sanctum" in the routes).
 */
class Authenticate extends Middleware
{
    /**
     * The login page of the front end, for a browser that opens a protected
     * route directly. The API answers 401 instead (see Exceptions\Handler).
     */
    protected function redirectTo(Request $request): ?string
    {
        return $request->expectsJson() ? null : FrontendUrl::to('account/login');
    }
}
