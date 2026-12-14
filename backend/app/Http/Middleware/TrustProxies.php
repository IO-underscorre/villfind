<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustProxies as Middleware;
use Illuminate\Http\Request;

/**
 * Believes the X-Forwarded-* headers of the reverse proxies listed in
 * TRUSTED_PROXIES only, so the client's IP (for the rate limits and the
 * profile views) and the HTTPS scheme come through them and cannot be forged
 * by anyone else.
 */
class TrustProxies extends Middleware
{
    /**
     * Unused: proxies() reads the setting instead.
     *
     * @var array<int, string>|string|null
     */
    protected $proxies;

    /**
     * The proxies of app.trusted_proxies (TRUSTED_PROXIES): a comma separated
     * list of addresses, "*" for any, or none.
     *
     * @return array<int, string>|string|null
     */
    protected function proxies()
    {
        $proxies = config('app.trusted_proxies');

        if (! $proxies) {
            return null;
        }

        return $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies));
    }

    /**
     * The forwarded headers believed from a trusted proxy.
     *
     * @var int
     */
    protected $headers =
        Request::HEADER_X_FORWARDED_FOR |
        Request::HEADER_X_FORWARDED_HOST |
        Request::HEADER_X_FORWARDED_PORT |
        Request::HEADER_X_FORWARDED_PROTO |
        Request::HEADER_X_FORWARDED_AWS_ELB;
}
