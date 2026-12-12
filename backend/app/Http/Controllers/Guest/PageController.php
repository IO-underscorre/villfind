<?php

namespace App\Http\Controllers\Guest;

use App\Http\Controllers\Controller;

class PageController extends Controller
{
    public function index()
    {
        return redirect()->away(config('app.frontend_url'));
    }
}
