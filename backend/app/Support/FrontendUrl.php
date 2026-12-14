<?php

namespace App\Support;

/**
 * Absolute URLs of the pages of the front end (frontend/), for the links in
 * emails. The pages that answer them post back to the API.
 */
class FrontendUrl
{
    /**
     * The front end's address (app.frontend_url, from FRONTEND_URL) followed
     * by the path, with exactly one slash between them.
     */
    public static function to(string $path): string
    {
        return rtrim(config('app.frontend_url'), '/').'/'.ltrim($path, '/');
    }
}
