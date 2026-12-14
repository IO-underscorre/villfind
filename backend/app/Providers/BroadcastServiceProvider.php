<?php

namespace App\Providers;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\ServiceProvider;

/**
 * Laravel's broadcasting routes and channels. Not registered in
 * config/app.php: the application broadcasts nothing.
 */
class BroadcastServiceProvider extends ServiceProvider
{
    /**
     * Registers the channel authorization route and routes/channels.php.
     */
    public function boot(): void
    {
        Broadcast::routes();

        require base_path('routes/channels.php');
    }
}
