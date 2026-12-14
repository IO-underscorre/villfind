<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The keys of sponsorship_villain were meant to empty themselves when their
 * villain or plan is deleted for good, but onCascade() did nothing (see
 * 2024_10_14_130711), so such a deletion failed. An order is a record of a
 * payment: it stays, without its villain or plan.
 */
return new class extends Migration
{
    /**
     * Recreates both keys with ON DELETE SET NULL.
     */
    public function up(): void
    {
        Schema::table('sponsorship_villain', function (Blueprint $table) {
            $table->dropForeign(['villain_id']);
            $table->dropForeign(['sponsorship_id']);

            $table->foreign('villain_id')->references('id')->on('villains')->nullOnDelete();
            $table->foreign('sponsorship_id')->references('id')->on('sponsorships')->nullOnDelete();
        });
    }

    /**
     * Recreates both keys without an ON DELETE rule, as they were.
     */
    public function down(): void
    {
        Schema::table('sponsorship_villain', function (Blueprint $table) {
            $table->dropForeign(['villain_id']);
            $table->dropForeign(['sponsorship_id']);

            $table->foreign('villain_id')->references('id')->on('villains');
            $table->foreign('sponsorship_id')->references('id')->on('sponsorships');
        });
    }
};
