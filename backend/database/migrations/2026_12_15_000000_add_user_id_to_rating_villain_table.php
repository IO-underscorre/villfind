<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Reviews now belong to the account that wrote them, which shows its own
     * name: full_name stays only on the anonymous reviews written before.
     * An account reviews a villain once (MySQL lets the anonymous rows, whose
     * user_id is null, share a villain).
     */
    public function up(): void
    {
        Schema::table('rating_villain', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('villain_id')->constrained('users')->nullOnDelete();
            $table->string('full_name')->nullable()->change();
            $table->unique(['villain_id', 'user_id']);
        });

        // Anonymous reviews could never be changed: an updated_at past
        // created_at (from the seeders) would show them as edited
        DB::table('rating_villain')->whereNull('user_id')->update(['updated_at' => DB::raw('created_at')]);
    }

    /**
     * full_name stays nullable: the reviews written by accounts have none.
     */
    public function down(): void
    {
        // The unique index serves the foreign key on villain_id, so MySQL dropped
        // the key's own index: the key needs one back before the unique goes
        $needsIndex = ! Schema::hasIndex('rating_villain', ['villain_id']);

        Schema::table('rating_villain', function (Blueprint $table) use ($needsIndex) {
            if ($needsIndex) {
                $table->index('villain_id');
            }
            $table->dropUnique(['villain_id', 'user_id']);
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
