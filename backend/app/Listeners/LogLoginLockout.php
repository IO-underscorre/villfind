<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Log;

/**
 * Writes a warning when an address and IP are locked out after too many failed
 * logins, so attacks on an account leave a trace in the logs.
 */
class LogLoginLockout
{
    /**
     * Logs the address tried, the IP, the user agent and the path; never the
     * password.
     */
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
