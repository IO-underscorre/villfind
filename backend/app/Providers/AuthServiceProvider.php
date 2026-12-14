<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

/**
 * The policies and the gate of the admin area.
 */
class AuthServiceProvider extends ServiceProvider
{
    /**
     * None by hand: Laravel finds App\Policies\ReviewPolicy and the others by
     * their model's name.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
    ];

    /**
     * Defines the "admin" gate, which the "can:admin" middleware of the admin
     * routes checks: only administrators pass.
     */
    public function boot(): void
    {
        $this->registerPolicies();

        Gate::define('admin', fn (User $user) => $user->is_admin);
    }
}
