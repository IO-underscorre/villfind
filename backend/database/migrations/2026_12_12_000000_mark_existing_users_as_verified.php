<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Email verification becomes mandatory for the admin area. Accounts created
 * before it count as verified, so nobody is locked out by the deploy.
 */
return new class extends Migration
{
    /**
     * Marks every unverified account as verified when it was created.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)')]);
    }

    /**
     * Nothing to undo: which accounts were verified by this migration and
     * which by their owners is not recorded.
     */
    public function down(): void {}
};
