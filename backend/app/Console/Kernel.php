<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

/**
 * The Artisan commands of the application.
 */
class Kernel extends ConsoleKernel
{
    /**
     * Nothing runs on a schedule: the queue worker sends the emails, and
     * Stripe's webhook records the payments.
     */
    protected function schedule(Schedule $schedule): void {}

    /**
     * Loads the commands in app/Console/Commands and the closures of
     * routes/console.php.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
