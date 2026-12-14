<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| Artisan commands written as closures, loaded by App\Console\Kernel. The
| application's own commands are classes in app/Console/Commands.
|
*/

// Laravel's sample command, left from the skeleton

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
