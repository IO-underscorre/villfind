<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * When an administrator hid the villain. A hidden villain is soft deleted
     * either way; this tells a moderation, which an administrator may undo,
     * from a villain its owner deleted, which stays deleted.
     */
    public function up(): void
    {
        Schema::table('villains', function (Blueprint $table) {
            $table->timestamp('hidden_by_admin_at')->nullable()->after('deleted_at');
        });
    }

    /**
     * Drops the column: hidden villains count as deleted by their owners.
     */
    public function down(): void
    {
        Schema::table('villains', function (Blueprint $table) {
            $table->dropColumn('hidden_by_admin_at');
        });
    }
};
