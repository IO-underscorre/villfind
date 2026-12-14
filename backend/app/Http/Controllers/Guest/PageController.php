<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;

/**
 * The backend's only page, at its root.
 */
class PageController extends Controller
{
    /**
     * Sends whoever opens the backend's address to the site (FRONTEND_URL).
     */
    public function index()
    {
        return redirect()->away(config('app.frontend_url'));
    }
}
