<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustHosts as Middleware;

/**
 * Accepts only requests for the application's host and its subdomains. Not
 * in the global stack of Http\Kernel, so not in use.
 */
class TrustHosts extends Middleware
{
    /**
     * The host of APP_URL and its subdomains.
     *
     * @return array<int, string|null>
     */
    public function hosts(): array
    {
        return [
            $this->allSubdomainsOfApplicationUrl(),
        ];
    }
}
