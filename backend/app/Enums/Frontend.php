<?php

namespace App\Enums;

/**
 * The two front ends of Villfind while the back office moves to Vue: the SPA
 * (frontend/) and the Blade pages served by Laravel. Links in emails lead back
 * to the front end the request came from.
 */
enum Frontend: string
{
    case Spa = 'spa';
    case Blade = 'blade';

    /**
     * The front end of the current request: the SPA talks to the API, Blade
     * forms post to web routes. Console commands count as Blade.
     */
    public static function current(): self
    {
        return request()->is('api/*') ? self::Spa : self::Blade;
    }

    /**
     * An absolute URL of a page of this front end. Blade pages are built from
     * route names, so only the SPA needs this.
     */
    public static function spaUrl(string $path): string
    {
        return rtrim(config('app.frontend_url'), '/').'/'.ltrim($path, '/');
    }
}
