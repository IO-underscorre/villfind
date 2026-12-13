<?php

use App\Http\Controllers\Guest\PageController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| The pages of Villfind are the front end's (frontend/): the backend serves
| only the API (routes/api.php). Its root leads visitors there.
|
*/

Route::get('/', [PageController::class, 'index'])->name('home');
