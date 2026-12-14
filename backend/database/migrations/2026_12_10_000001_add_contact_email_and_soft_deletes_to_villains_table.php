<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - contact_email: the public address shown on the showcase, so the
     *   login email is never published. Optional: empty means no email shown.
     * - deleted_at: deleting a villain (or the user's account) hides it but
     *   keeps its orders, messages and reviews.
     */
    public function up(): void
    {
        Schema::table('villains', function (Blueprint $table) {
            $table->string('contact_email')->nullable()->after('phone');
            $table->softDeletes();
        });

        // Villains of accounts deleted before this change were still public
        DB::table('villains')
            ->whereIn('user_id', DB::table('users')->whereNotNull('deleted_at')->select('id'))
            ->update(['deleted_at' => now()]);
    }

    /**
     * Drops both columns. Hidden villains become visible again.
     */
    public function down(): void
    {
        Schema::table('villains', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn('contact_email');
        });
    }
};
