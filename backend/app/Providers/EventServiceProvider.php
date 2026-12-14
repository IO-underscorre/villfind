<?php

namespace App\Providers;

use App\Listeners\LogLoginLockout;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

/**
 * The listeners of the events the application reacts to.
 */
class EventServiceProvider extends ServiceProvider
{
    /**
     * A new account gets its verification link; a login lockout is logged.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
        ],
        Lockout::class => [
            LogLoginLockout::class,
        ],
    ];

    /**
     * Nothing to set up besides $listen.
     */
    public function boot(): void {}

    /**
     * Listeners are listed in $listen only, never discovered from the code.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
