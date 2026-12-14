<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

/**
 * Makes the first administrator, from the server: after that, administrators
 * grant and revoke the role from the admin area. --revoke takes it away, for
 * when no administrator is left to do it.
 */
class MakeAdministrator extends Command
{
    /**
     * @var string
     */
    protected $signature = 'villfind:admin
                            {email : The email address of the account}
                            {--revoke : Take the administrator role away instead}';

    /**
     * @var string
     */
    protected $description = 'Grant (or revoke) the administrator role of an account';

    /**
     * Grants or revokes the role of the account with this exact address,
     * and warns when its address is not verified yet, since the admin area
     * needs it.
     */
    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error('No account has this email address.');

            return self::FAILURE;
        }

        $grant = ! $this->option('revoke');
        $user->forceFill(['is_admin' => $grant])->save();

        $this->info($grant
            ? "{$user->email} is now an administrator."
            : "{$user->email} is no longer an administrator.");

        if ($grant && ! $user->hasVerifiedEmail()) {
            $this->warn('The address is not confirmed yet: the admin area opens once it is.');
        }

        return self::SUCCESS;
    }
}
