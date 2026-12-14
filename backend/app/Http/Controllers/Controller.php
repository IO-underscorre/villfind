<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * The base of every controller: authorize() for the policies and validate()
 * for inline rules.
 */
class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;
}
