<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Log;

/**
 * Writes a warning when an address and IP are locked out after too many failed
 * logins (Blade or SPA), so attacks on an account leave a trace in the logs.
 */
class LogLoginLockout
{
    public function handle(Lockout $event): void
    {
        Log::warning('Login locked out after too many failed attempts.', [
            'email' => (string) $event->request->input('email'),
            'ip' => $event->request->ip(),
            'user_agent' => (string) $event->request->userAgent(),
            'path' => $event->request->path(),
        ]);
    }
}
