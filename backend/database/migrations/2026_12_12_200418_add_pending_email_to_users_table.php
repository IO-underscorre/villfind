<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The address a user asked to move their account to, until they confirm it
 * from that inbox. Not unique: it becomes the email, which is, only once
 * confirmed.
 */
return new class extends Migration
{
    /**
     * Adds the column, empty for every account.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('pending_email')->nullable()->after('email');
        });
    }

    /**
     * Drops the column: pending changes are forgotten.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('pending_email');
        });
    }
};
