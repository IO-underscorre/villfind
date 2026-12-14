<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

/**
 * Boots the application for a test, as bootstrap/app.php builds it.
 */
trait CreatesApplication
{
    /**
     * A new application with its console kernel bootstrapped, so config,
     * providers and facades are ready.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        return $app;
    }
}
